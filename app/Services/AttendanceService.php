<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Events\StudentMarkedAbsent;
use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    use EnsuresTenantAccess;

    public function markBulk(array $data, User $authUser): int
    {
        $schoolClass = SchoolClass::findOrFail($data['school_class_id']);

        // 1. Multi-Tenancy Security Check (class ownership). Cross-tenant access is a 404.
        $this->ensureSameTenant($schoolClass, $authUser);

        /**
         * 2. Date Formatting
         * MySQL stores 'date' casts as Y-m-d H:i:s. If we query with '2024-05-10',
         * updateOrCreate might miss the existing row and create a duplicate.
         */
        $date = Carbon::parse($data['date'])->format('Y-m-d H:i:s');

        // Preload the class roster once to avoid per-row queries and to enforce that
        // every submitted student actually belongs to this class/school.
        $enrolledStudentIds = $schoolClass->enrollments()->pluck('student_id')->all();
        $enrolledLookup = array_flip($enrolledStudentIds);

        $count = 0;
        /** @var array<int, AttendanceRecord> $absentRecords */
        $absentRecords = [];

        DB::transaction(function () use ($data, $schoolClass, $authUser, $date, &$count, &$absentRecords, $enrolledLookup) {
            foreach ($data['records'] as $record) {
                $student = User::findOrFail($record['student_id']);

                // A student from another school is hidden behind a 404, exactly like a missing id.
                $this->ensureBelongsToSchool($student, $schoolClass->school_id);

                // Domain guard: only students enrolled in this class may be marked.
                if ($student->role !== UserRole::STUDENT || ! isset($enrolledLookup[$student->id])) {
                    throw ValidationException::withMessages([
                        'records' => ["Student {$student->id} is not an enrolled student in this class."],
                    ]);
                }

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

                if ($attendanceRecord->status === AttendanceStatus::ABSENT) {
                    $absentRecords[] = $attendanceRecord;
                }

                $count++;
            }
        });

        // Dispatch only after the transaction commits. Otherwise a queued listener could be
        // processed before the rows are durable (or even after a rollback).
        foreach ($absentRecords as $attendanceRecord) {
            StudentMarkedAbsent::dispatch($attendanceRecord);
        }

        return $count;
    }
}
