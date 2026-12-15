<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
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

describe('Student report card grades and positions', function () {
    beforeEach(function () {
        $this->school = School::factory()->create();
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'role' => UserRole::ADMIN]);
        $this->year = SchoolYear::factory()->create(['school_id' => $this->school->id]);
        $this->class = SchoolClass::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $this->year->id,
            'name' => 'Form 2A',
        ]);
        $this->subject = Subject::factory()->create([
            'school_id' => $this->school->id,
            'name' => 'Mathematics',
            'code' => 'MAT',
        ]);
        $this->students = collect(['Amina Otieno', 'Brian Kimani', 'Cyrus Mwangi'])
            ->map(fn (string $name) => User::factory()->create([
                'school_id' => $this->school->id,
                'role' => UserRole::STUDENT,
                'name' => $name,
            ]));
    });

    it('breaks results down by subject and assessment type, grades them, and ranks the class', function () {
        $exam = Assessment::create([
            'school_id' => $this->school->id,
            'school_class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'name' => 'Midterm Mathematics',
            'type' => 'exam',
            'max_score' => 100,
            'date' => '2026-11-01',
        ]);
        $quiz = Assessment::create([
            'school_id' => $this->school->id,
            'school_class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'name' => 'Quiz Mathematics',
            'type' => 'quiz',
            'max_score' => 20,
            'date' => '2026-11-08',
        ]);

        // Student A: 80% exam, 80% quiz. B: 90% exam, 50% quiz. C: 70% exam, 90% quiz.
        $scores = [[80, 16], [90, 10], [70, 18]];

        $this->students->each(function (User $student, int $index) use ($exam, $quiz, $scores) {
            Enrollment::create([
                'student_id' => $student->id,
                'school_class_id' => $this->class->id,
                'school_year_id' => $this->year->id,
                'enrolled_at' => '2026-09-01',
                'status' => 'active',
            ]);

            Mark::create(['assessment_id' => $exam->id, 'student_id' => $student->id, 'score' => $scores[$index][0]]);
            Mark::create(['assessment_id' => $quiz->id, 'student_id' => $student->id, 'score' => $scores[$index][1]]);
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/reports/students/{$this->students[0]->id}");

        $response->assertOk()
            ->assertJsonPath('data.class.name', 'Form 2A')
            ->assertJsonPath('data.class.school_year', $this->year->name)
            ->assertJsonPath('data.class.total_students', 3)
            ->assertJsonPath('data.subjects.0.name', 'Mathematics')
            ->assertJsonPath('data.subjects.0.code', 'MAT')
            ->assertJsonPath('data.subjects.0.assessment_count', 2)
            ->assertJsonPath('data.subjects.0.average_score', 80)
            ->assertJsonPath('data.subjects.0.grade', 'A')
            ->assertJsonPath('data.subjects.0.remark', 'Excellent')
            ->assertJsonPath('data.subjects.0.breakdown.0.type', 'exam')
            ->assertJsonPath('data.subjects.0.breakdown.0.average_score', 80)
            ->assertJsonPath('data.subjects.0.breakdown.1.type', 'quiz')
            ->assertJsonPath('data.subjects.0.breakdown.1.average_score', 80)
            ->assertJsonPath('data.academics.grade', 'A')
            ->assertJsonPath('data.academics.remark', 'Excellent')
            // Exam ranking: B 90, A 80, C 70.
            ->assertJsonPath('data.class_position.position', 2)
            ->assertJsonPath('data.class_position.of', 3)
            // Quiz ranking: C 90, A 80, B 50.
            ->assertJsonPath('data.positions.quiz.position', 2)
            // Overall averages: A and C tie at 80, B is third.
            ->assertJsonPath('data.positions.overall.position', 1)
            ->assertJsonPath('data.positions.overall.of', 3)
            ->assertJsonPath('data.grading_scale.0.letter', 'A')
            ->assertJsonPath('data.grading_scale.0.min', 80)
            ->assertJsonPath('data.grading_scale.0.max', 100);
    });

    it('uses the grading scale configured for the school', function () {
        $this->school->update(['grading_scale' => [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
        ]]);

        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'school_class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'name' => 'Midterm Mathematics',
            'type' => 'exam',
            'max_score' => 100,
            'date' => '2026-11-01',
        ]);

        Mark::create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->students[0]->id,
            'score' => 80,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/reports/students/{$this->students[0]->id}")
            ->assertOk()
            ->assertJsonPath('data.academics.grade', 'P')
            ->assertJsonPath('data.academics.remark', 'Pass')
            ->assertJsonPath('data.subjects.0.grade', 'P')
            ->assertJsonPath('data.grading_scale.0.min', 50)
            ->assertJsonPath('data.grading_scale.0.max', 100)
            ->assertJsonPath('data.grading_scale.1.max', 49);
    });
});
