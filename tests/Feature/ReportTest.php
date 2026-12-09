<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Mark;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Reporting API', function () {

    it('calculates accurate student report card stats', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        // Seed 2 Attendance records: 1 present, 1 absent (50% rate)
        AttendanceRecord::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'student_id' => $student->id, 'date' => '2024-05-10 00:00:00', 'status' => 'present']);
        AttendanceRecord::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'student_id' => $student->id, 'date' => '2024-05-11 00:00:00', 'status' => 'absent']);

        // Seed 2 Marks: 80 and 90 (Average 85)
        $assessment1 = Assessment::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'name' => 'Test 1', 'type' => 'test', 'max_score' => 100, 'date' => '2024-05-01']);
        $assessment2 = Assessment::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'name' => 'Test 2', 'type' => 'test', 'max_score' => 100, 'date' => '2024-05-02']);

        Mark::create(['assessment_id' => $assessment1->id, 'student_id' => $student->id, 'score' => 80]);
        Mark::create(['assessment_id' => $assessment2->id, 'student_id' => $student->id, 'score' => 90]);

        // Act
        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/reports/students/{$student->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJsonPath('data.attendance.attendance_rate', '50%')
            ->assertJsonPath('data.academics.average_score', 85)
            ->assertJsonPath('data.academics.total_assessments', 2);
    });

    it('normalizes scores by max_score and counts late attendance as attended', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        // Present + late = both attended; nothing absent.
        AttendanceRecord::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'student_id' => $student->id, 'date' => '2024-05-10 00:00:00', 'status' => 'present']);
        AttendanceRecord::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'student_id' => $student->id, 'date' => '2024-05-11 00:00:00', 'status' => 'late']);

        // A 10/20 quiz (50%) and a 100/100 exam (100%) must average to 75%, not 55/100.
        $quiz = Assessment::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'name' => 'Quiz', 'type' => 'test', 'max_score' => 20, 'date' => '2024-05-01']);
        $exam = Assessment::create(['school_id' => $school->id, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'name' => 'Exam', 'type' => 'exam', 'max_score' => 100, 'date' => '2024-05-02']);

        Mark::create(['assessment_id' => $quiz->id, 'student_id' => $student->id, 'score' => 10]);
        Mark::create(['assessment_id' => $exam->id, 'student_id' => $student->id, 'score' => 100]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/reports/students/{$student->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.attendance.attendance_rate', '100%')
            ->assertJsonPath('data.academics.average_score', 75);
    });
});
