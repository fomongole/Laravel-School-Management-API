<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Subject API', function () {

    it('only returns subjects belonging to the authenticated admin\'s school', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->create([
            'school_id' => $schoolA->id,
            'role' => UserRole::ADMIN,
        ]);

        Subject::factory()->create(['school_id' => $schoolA->id, 'name' => 'Math']);
        Subject::factory()->create(['school_id' => $schoolB->id, 'name' => 'Science']);

        $response = $this->actingAs($adminA, 'sanctum')->getJson('/api/subjects');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Math');
    });

    it('allows an admin to create a subject for their own school', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create([
            'school_id' => $school->id,
            'role' => UserRole::ADMIN,
        ]);

        $payload = [
            'name' => 'History',
            'code' => 'HIS101',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/subjects', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'History')
            ->assertJsonPath('data.school_id', $school->id);

        $this->assertDatabaseHas('subjects', [
            'school_id' => $school->id,
            'name' => 'History',
            'code' => 'HIS101',
        ]);
    });

    it('allows a super admin to create a subject for any school', function () {
        $school = School::factory()->create();
        $superAdmin = User::factory()->create([
            'school_id' => null,
            'role' => UserRole::SUPER_ADMIN,
        ]);

        $payload = [
            'school_id' => $school->id,
            'name' => 'Geography',
        ];

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/subjects', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.school_id', $school->id);
    });

    it('prevents duplicate subject names within the same school', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        // Create the first subject
        Subject::factory()->create(['school_id' => $school->id, 'name' => 'Mathematics']);

        // Try to create a duplicate
        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/subjects', ['name' => 'Mathematics']);

        // Assert validation fails
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    });

    it('updates a subject', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $subject = Subject::factory()->create(['school_id' => $school->id, 'name' => 'Old', 'code' => 'OLD']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/subjects/{$subject->id}", ['name' => 'New', 'code' => 'NEW'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'New')
            ->assertJsonPath('data.code', 'NEW');
    });

    it('deletes an unused subject', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/subjects/{$subject->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);
    });

    it('refuses to delete a subject used by an assessment', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $school->id]);

        Assessment::create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Test',
            'type' => 'exam',
            'max_score' => 100,
            'date' => now()->format('Y-m-d'),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/subjects/{$subject->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['subject']);
    });

    it('hides another school\'s subject behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreign = Subject::factory()->create(['school_id' => $otherSchool->id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/subjects/{$foreign->id}")
            ->assertStatus(404);
    });
});
