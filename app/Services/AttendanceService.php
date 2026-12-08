<?php

namespace App\Services;

use App\Enums\UserRole;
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
        // Why: Ensure a teacher from School A cannot manipulate attendance data for School B.
        if ($authUser->role !== UserRole::SUPER_ADMIN && $schoolClass->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages([
                'school_class_id' => ['This class does not belong to your school.']
            ]);
        }

        /**
         * 2. Date Formatting
         * Why: MySQL stores Eloquent 'date' casts as full Datetimes (Y-m-d H:i:s).
         * If we pass a raw string like '2024-05-10' into an updateOrCreate query, 
         * MySQL might fail to match the existing record (which is stored as '2024-05-10 00:00:00').
         * This strict formatting guarantees an exact match, preventing duplicate records.
         */
        $date = Carbon::parse($data['date'])->format('Y-m-d H:i:s');

        /**
         * 3. Bulk Upsert (Update or Create)
         * Why use a loop with updateOrCreate instead of raw SQL `upsert()` or `create()`?
         * 
         * A. Idempotency: Teachers often click "Submit" twice. `updateOrCreate` finds the 
         *    existing record for (student_id + date) and updates it. This prevents database crashes.
         * 
         * B. Avoids Race Conditions: Doing a manual `find()` then `update()` requires 2 queries 
         *    and risks two teachers creating duplicate records simultaneously. `updateOrCreate` 
         *    handles this atomically at the database level.
         * 
         * C. Why not `upsert()`? Raw `upsert()` bypasses the Eloquent Model entirely. It ignores 
         *    our Carbon Date cast, meaning the database gets confused by format mismatches. 
         *    `updateOrCreate` respects our model's casts, observers, and events.
         */
        DB::transaction(function () use ($data, $schoolClass, $authUser, $date) {
            foreach ($data['records'] as $record) {
                AttendanceRecord::updateOrCreate(
                    // The unique attributes used to FIND the record
                    [
                        'student_id' => $record['student_id'],
                        'date' => $date, 
                    ],
                    // The attributes to UPDATE if found, or CREATE if not found
                    [
                        'school_id' => $schoolClass->school_id,
                        'school_class_id' => $schoolClass->id,
                        'status' => $record['status'],
                        'marked_by' => $authUser->id,
                    ]
                );
            }
        });

        return count($data['records']);
    }
}