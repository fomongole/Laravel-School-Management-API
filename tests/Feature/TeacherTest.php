<?php

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Teacher Onboarding API', function () {

    it('allows an admin to create a teacher with a profile', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        $payload = [
            'name' => 'Jane Teacher',
            'email' => 'jane@school.com',
            'password' => 'Password123!',
            'employee_no' => 'EMP-001',
            'qualification' => 'BSc Education',
        ];

        $response = $this->actingAs($admin, 'sanctum')
                         ->postJson('/api/teachers', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'Jane Teacher')
                 ->assertJsonPath('data.employee_no', 'EMP-001')
                 ->assertJsonPath('data.role', UserRole::TEACHER->value);

        // Prove both tables were updated
        $this->assertDatabaseHas('users', [
            'email' => 'jane@school.com',
            'role' => UserRole::TEACHER->value,
        ]);
        $this->assertDatabaseHas('teacher_profiles', [
            'employee_no' => 'EMP-001',
            'qualification' => 'BSc Education',
        ]);
    });
});