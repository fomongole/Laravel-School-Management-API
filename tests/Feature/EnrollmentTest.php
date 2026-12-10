<?php

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Enrollment API', function () {

    it('allows an admin to enroll a student into a class', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);

        $student = User::factory()->create([
            'school_id' => $school->id,
            'role' => UserRole::STUDENT,
        ]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.student.name', $student->name)
            ->assertJsonPath('data.class.name', $class->name);

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $class->id,
        ]);
    });

    it('prevents an admin from enrolling a student into a class from another school', function () {
        // Arrange: Two schools
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);

        // School B's data
        $yearB = SchoolYear::factory()->create(['school_id' => $schoolB->id]);
        $classB = SchoolClass::factory()->create(['school_id' => $schoolB->id, 'school_year_id' => $yearB->id]);
        $studentB = User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::STUDENT]);

        // Act: Admin A tries to enroll Student B into Class B
        $response = $this->actingAs($adminA, 'sanctum')->postJson('/api/enrollments', [
            'student_id' => $studentB->id,
            'school_class_id' => $classB->id,
            'school_year_id' => $yearB->id,
        ]);

        // Assert: blocked and hidden behind a 404 (no cross-tenant existence leak).
        $response->assertStatus(404);
    });

    it('prevents enrolling the same student twice in the same year', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        // First enrollment
        $this->actingAs($admin, 'sanctum')->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
        ]);

        // Second enrollment attempt (should fail due to unique constraint)
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
        ]);

        // Duplicate enrollment is a client error, not a server error.
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['student_id']);
    });

    it('shows, updates and deletes an enrollment', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $id = $this->actingAs($admin, 'sanctum')->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
        ])->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/enrollments/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/enrollments/{$id}", ['status' => 'withdrawn'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'withdrawn');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/enrollments/{$id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('enrollments', ['id' => $id]);
    });

    it('hides another school\'s enrollment behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $otherSchool->id]);
        $class = SchoolClass::factory()->create(['school_id' => $otherSchool->id, 'school_year_id' => $year->id]);
        $student = User::factory()->create(['school_id' => $otherSchool->id, 'role' => UserRole::STUDENT]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
            'enrolled_at' => now(),
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/enrollments/{$enrollment->id}")
            ->assertStatus(404);
    });
});
