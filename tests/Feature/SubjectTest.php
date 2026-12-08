<?php

use App\Enums\UserRole;
use App\Models\School;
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
});