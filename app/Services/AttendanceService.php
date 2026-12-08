<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Events\StudentMarkedAbsent;
use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function markBulk(array $data, User $authUser): int
    {
        $schoolClass = SchoolClass::findOrFail($data['school_class_id']);

        // 1. Multi-Tenancy Security Check
        if ($authUser->role !== UserRole::SUPER_ADMIN && $schoolClass->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages([
                'school_class_id' => ['This class does not belong to your school.']
            ]);
        }

        /**
         * 2. Date Formatting
         * MySQL stores 'date' casts as Y-m-d H:i:s. If we query with '2024-05-10',
         * updateOrCreate might miss the existing row and create a duplicate.
         */
        $date = Carbon::parse($data['date'])->format('Y-m-d H:i:s');

        $count = 0;

        DB::transaction(function () use ($data, $schoolClass, $authUser, $date, &$count) {
            foreach ($data['records'] as $record) {
                // CRITICAL: assign the returned model to $attendanceRecord
                $attendanceRecord = AttendanceRecord::updateOrCreate(
                    [
                        'student_id' => $record['student_id'],
                        'date' => $date,
                    ],
                    [
                        'school_id' => $schoolClass->school_id,
                        'school_class_id' => $schoolClass->id,
                        'status' => $record['status'],
                        'marked_by' => $authUser->id,
                    ]
                );

                /**
                 * Fire the event AFTER the record exists.
                 * Why here (inside the transaction)? So that if the transaction rolls back,
                 * the event never fires. But the listener is queued (`ShouldQueue`),
                 * so this is fast and does not slow down the API response.
                 */
                if ($attendanceRecord->status === AttendanceStatus::ABSENT) {
                    StudentMarkedAbsent::dispatch($attendanceRecord);
                }

                $count++;
            }
        });

        return $count;
    }
}