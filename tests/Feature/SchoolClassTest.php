<?php

use App\Enums\UserRole;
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

        // Assert: The Service blocks it
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['school_year_id']);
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
});