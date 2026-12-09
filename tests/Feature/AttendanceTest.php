<?php

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Attendance API', function () {

    it('allows a teacher to mark bulk attendance for a class', function () {
        $school = School::factory()->create();
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);

        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);

        $student1 = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $student2 = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        // Attendance is class-scoped: students must be enrolled in the class.
        Enrollment::create(['student_id' => $student1->id, 'school_class_id' => $class->id, 'school_year_id' => $year->id, 'enrolled_at' => now(), 'status' => 'active']);
        Enrollment::create(['student_id' => $student2->id, 'school_class_id' => $class->id, 'school_year_id' => $year->id, 'enrolled_at' => now(), 'status' => 'active']);

        $payload = [
            'school_class_id' => $class->id,
            'date' => '2024-05-10',
            'records' => [
                ['student_id' => $student1->id, 'status' => 'present'],
                ['student_id' => $student2->id, 'status' => 'absent'],
            ],
        ];

        $response = $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/attendance/bulk', $payload);

        $response->assertStatus(200);

        /**
         * THE FIX: Test Assertions
         * assertDatabaseHas bypasses Eloquent and checks the raw MySQL database.
         * Because the model casts 'date', MySQL stores it with the time suffix (00:00:00).
         * We must assert against the full string to get a successful match.
         */
        $this->assertDatabaseHas('attendance_records', [
            'student_id' => $student1->id,
            'date' => '2024-05-10 00:00:00',
            'status' => AttendanceStatus::PRESENT->value,
        ]);
        $this->assertDatabaseHas('attendance_records', [
            'student_id' => $student2->id,
            'date' => '2024-05-10 00:00:00',
            'status' => AttendanceStatus::ABSENT->value,
        ]);
    });

    it('updates existing attendance records instead of duplicating them', function () {
        $school = School::factory()->create();
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        Enrollment::create(['student_id' => $student->id, 'school_class_id' => $class->id, 'school_year_id' => $year->id, 'enrolled_at' => now(), 'status' => 'active']);

        /**
         * Pre-create an "absent" record.
         * Note: We use the exact datetime string here as well to ensure
         * the subsequent updateOrCreate finds it.
         */
        AttendanceRecord::create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'student_id' => $student->id,
            'date' => '2024-05-10 00:00:00',
            'status' => 'absent',
        ]);

        // Teacher submits "present" for the same day
        $payload = [
            'school_class_id' => $class->id,
            'date' => '2024-05-10',
            'records' => [
                ['student_id' => $student->id, 'status' => 'present'],
            ],
        ];

        $this->actingAs($teacher, 'sanctum')->postJson('/api/attendance/bulk', $payload);

        // Assert the record was updated, not duplicated
        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseHas('attendance_records', [
            'student_id' => $student->id,
            'status' => AttendanceStatus::PRESENT->value,
        ]);
    });
});
