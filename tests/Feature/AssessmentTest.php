<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Assessment & Marking API', function () {

    it('allows a teacher to create an assessment and bulk grade students', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);

        $student1 = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $student2 = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        // Marks are class-scoped: students must be enrolled in the assessment's class.
        Enrollment::create(['student_id' => $student1->id, 'school_class_id' => $class->id, 'school_year_id' => $year->id, 'enrolled_at' => now(), 'status' => 'active']);
        Enrollment::create(['student_id' => $student2->id, 'school_class_id' => $class->id, 'school_year_id' => $year->id, 'enrolled_at' => now(), 'status' => 'active']);

        // 1. Create Assessment
        $assessmentResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/assessments', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Midterm Math',
            'type' => 'exam',
            'max_score' => 100,
            'date' => '2024-06-15',
        ]);

        $assessmentResponse->assertStatus(201);
        $assessmentId = $assessmentResponse->json('data.id');

        // 2. Bulk Grade Students
        $marksResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/marks/bulk', [
            'assessment_id' => $assessmentId,
            'marks' => [
                ['student_id' => $student1->id, 'score' => 85.5],
                ['student_id' => $student2->id, 'score' => 92.0],
            ],
        ]);

        $marksResponse->assertStatus(200);

        $this->assertDatabaseHas('marks', [
            'assessment_id' => $assessmentId,
            'student_id' => $student1->id,
            'score' => 85.50,
        ]);
    });

    it('prevents a teacher from giving a score higher than the max score', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        Enrollment::create(['student_id' => $student->id, 'school_class_id' => $class->id, 'school_year_id' => $year->id, 'enrolled_at' => now(), 'status' => 'active']);

        $assessmentResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/assessments', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Pop Quiz',
            'type' => 'quiz',
            'max_score' => 20,
            'date' => '2024-06-15',
        ]);

        $assessmentId = $assessmentResponse->json('data.id');

        // Try to give 25 out of 20
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/marks/bulk', [
            'assessment_id' => $assessmentId,
            'marks' => [
                ['student_id' => $student->id, 'score' => 25],
            ],
        ]);

        // Assert our Service caught it
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['marks']);
    });

    it('lists, shows, updates and deletes assessments', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);

        $id = $this->actingAs($admin, 'sanctum')->postJson('/api/assessments', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Original',
            'type' => 'exam',
            'max_score' => 100,
            'date' => '2024-06-15',
        ])->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/assessments')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/assessments/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Original');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/assessments/{$id}", ['name' => 'Renamed', 'max_score' => 50])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonPath('data.max_score', '50.00');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/assessments/{$id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('assessments', ['id' => $id]);
    });

    it('hides another school\'s assessment behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $otherSchool->id]);
        $class = SchoolClass::factory()->create(['school_id' => $otherSchool->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $otherSchool->id]);
        $assessment = Assessment::create([
            'school_id' => $otherSchool->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Foreign',
            'type' => 'exam',
            'max_score' => 100,
            'date' => now()->format('Y-m-d'),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/assessments/{$assessment->id}")
            ->assertStatus(404);
    });
});
