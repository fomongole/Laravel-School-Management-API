<?php

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Student Onboarding API', function () {

    it('allows an admin to create a student with a profile', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        $payload = [
            'name' => 'John Student',
            'email' => 'john@student.com',
            'password' => 'Password123!',
            'admission_no' => 'ADM-2024-001',
            'date_of_birth' => '2010-05-15',
            'guardian_name' => 'Mr. Student',
            'guardian_phone' => '+1234567890',
        ];

        $response = $this->actingAs($admin, 'sanctum')
                         ->postJson('/api/students', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'John Student')
                 ->assertJsonPath('data.admission_no', 'ADM-2024-001')
                 ->assertJsonPath('data.role', UserRole::STUDENT->value);

        // Prove both tables were updated
        $this->assertDatabaseHas('users', [
            'email' => 'john@student.com',
            'role' => UserRole::STUDENT->value,
        ]);
        $this->assertDatabaseHas('student_profiles', [
            'admission_no' => 'ADM-2024-001',
            'guardian_name' => 'Mr. Student',
        ]);
    });
});