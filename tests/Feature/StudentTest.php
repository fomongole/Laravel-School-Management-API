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

    it('lists only students belonging to the admin\'s school', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);

        User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::STUDENT, 'name' => 'Mine']);
        User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::STUDENT, 'name' => 'Other']);

        $this->actingAs($adminA, 'sanctum')
            ->getJson('/api/students')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    });

    it('shows a student in the same school', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/students/{$student->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $student->id);
    });

    it('hides another school\'s student behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreign = User::factory()->create(['school_id' => $otherSchool->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/students/{$foreign->id}")
            ->assertStatus(404);
    });

    it('updates only the supplied student fields', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create([
            'school_id' => $school->id,
            'role' => UserRole::STUDENT,
            'name' => 'Old Name',
            'email' => 'old@student.com',
        ]);
        $student->studentProfile()->create([
            'school_id' => $school->id,
            'admission_no' => 'ADM-OLD',
            'date_of_birth' => '2010-01-01',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '0700000000',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/students/{$student->id}", ['name' => 'New Name'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'old@student.com')
            ->assertJsonPath('data.admission_no', 'ADM-OLD');

        $this->assertDatabaseHas('users', ['id' => $student->id, 'name' => 'New Name', 'email' => 'old@student.com']);
    });

    it('deletes a student', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/students/{$student->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    });
});
