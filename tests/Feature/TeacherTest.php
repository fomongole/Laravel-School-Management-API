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

    it('lists only teachers belonging to the admin\'s school', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);

        User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::TEACHER, 'name' => 'Mine']);
        User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::TEACHER, 'name' => 'Other']);

        $this->actingAs($adminA, 'sanctum')
            ->getJson('/api/teachers')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    });

    it('updates a teacher profile', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $teacher = User::factory()->create([
            'school_id' => $school->id,
            'role' => UserRole::TEACHER,
            'name' => 'Old Teacher',
        ]);
        $teacher->teacherProfile()->create([
            'school_id' => $school->id,
            'employee_no' => 'EMP-OLD',
            'qualification' => 'BSc',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/teachers/{$teacher->id}", [
                'name' => 'New Teacher',
                'employee_no' => 'EMP-NEW',
                'qualification' => 'MSc',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'New Teacher')
            ->assertJsonPath('data.employee_no', 'EMP-NEW')
            ->assertJsonPath('data.qualification', 'MSc');
    });

    it('hides another school\'s teacher behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreign = User::factory()->create(['school_id' => $otherSchool->id, 'role' => UserRole::TEACHER]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/teachers/{$foreign->id}")
            ->assertStatus(404);
    });

    it('deletes a teacher', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);
        $teacher->teacherProfile()->create(['school_id' => $school->id, 'employee_no' => 'EMP-DEL']);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/teachers/{$teacher->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $teacher->id]);
        $this->assertDatabaseMissing('teacher_profiles', ['user_id' => $teacher->id]);
    });
});
