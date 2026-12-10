<?php

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('School Class API', function () {

    it('allows an admin to create a class for their own school', function () {
        $school = School::factory()->create();
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/classes', [
            'school_year_id' => $year->id,
            'name' => 'Form 1A',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Form 1A')
            ->assertJsonPath('data.school_id', $school->id);
    });

    it('prevents an admin from creating a class using another school\'s academic year', function () {
        // Arrange: School A has an admin, School B has a year
        $schoolA = School::factory()->create();
        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);

        $schoolB = School::factory()->create();
        $yearB = SchoolYear::factory()->create(['school_id' => $schoolB->id]);

        // Act: Admin A tries to use Year B
        $response = $this->actingAs($adminA, 'sanctum')->postJson('/api/classes', [
            'school_year_id' => $yearB->id,
            'name' => 'Form 1A',
        ]);

        // Assert: blocked and hidden behind a 404 (no cross-tenant existence leak).
        $response->assertStatus(404);
    });

    it('allows an admin to see classes belonging to their school only', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);

        $yearA = SchoolYear::factory()->create(['school_id' => $schoolA->id]);
        $yearB = SchoolYear::factory()->create(['school_id' => $schoolB->id]);

        SchoolClass::factory()->create(['school_id' => $schoolA->id, 'school_year_id' => $yearA->id, 'name' => 'Form 1']);
        SchoolClass::factory()->create(['school_id' => $schoolB->id, 'school_year_id' => $yearB->id, 'name' => 'Form 2']);

        $response = $this->actingAs($adminA, 'sanctum')->getJson('/api/classes');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Form 1');
    });

    it('updates a class name', function () {
        $school = School::factory()->create();
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id, 'name' => 'Old']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/classes/{$class->id}", ['name' => 'New'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'New');
    });

    it('refuses to move a class with enrollments to another year', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $yearA = SchoolYear::factory()->create(['school_id' => $school->id, 'name' => '2023/2024']);
        $yearB = SchoolYear::factory()->create(['school_id' => $school->id, 'name' => '2024/2025']);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $yearA->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $yearA->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/classes/{$class->id}", ['school_year_id' => $yearB->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['school_year_id']);
    });

    it('refuses to delete a class with enrollments', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/classes/{$class->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['school_class']);
    });

    it('deletes an empty class', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/classes/{$class->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('school_classes', ['id' => $class->id]);
    });

    it('hides another school\'s class behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreignYear = SchoolYear::factory()->create(['school_id' => $otherSchool->id]);
        $foreignClass = SchoolClass::factory()->create(['school_id' => $otherSchool->id, 'school_year_id' => $foreignYear->id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/classes/{$foreignClass->id}")
            ->assertStatus(404);
    });
});
