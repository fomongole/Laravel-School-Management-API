<?php

use App\Enums\UserRole;
use App\Events\StudentMarkedAbsent;
use App\Listeners\NotifyParentsOfAbsence;
use App\Models\AttendanceRecord;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use App\Notifications\StudentAbsentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

describe('Parent onboarding API', function () {
    it('creates a parent and links existing students in one request', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/parents', [
            'name' => 'Parent One',
            'email' => 'parent1@example.com',
            'password' => 'Password123!',
            'phone' => '0700000000',
            'relationship' => 'mother',
            'student_ids' => [$student->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.role', UserRole::PARENT->value)
            ->assertJsonPath('data.children.0.id', $student->id);

        $parent = User::where('email', 'parent1@example.com')->firstOrFail();
        $this->assertDatabaseHas('parent_profiles', ['user_id' => $parent->id, 'school_id' => $school->id]);
        $this->assertDatabaseHas('parent_student', ['parent_id' => $parent->id, 'student_id' => $student->id]);
    });

    it('links an existing parent to a student', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/parents/{$parent->id}/students", ['student_ids' => [$student->id]])
            ->assertStatus(200)
            ->assertJsonPath('data.children.0.id', $student->id);
    });

    it('hides a cross-tenant parent behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreignParent = User::factory()->create(['school_id' => $otherSchool->id, 'role' => UserRole::PARENT]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/parents/{$foreignParent->id}/students", ['student_ids' => [$student->id]])
            ->assertStatus(404);

        $this->assertDatabaseMissing('parent_student', ['parent_id' => $foreignParent->id]);
    });

    it('does not let a teacher create parents', function () {
        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);

        $this->actingAs($teacher, 'sanctum')->postJson('/api/parents', [
            'name' => 'Nope',
            'email' => 'nope@example.com',
            'password' => 'Password123!',
        ])->assertStatus(403);
    });

    it('makes absence notifications reachable through the onboarding path', function () {
        Notification::fake();

        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($admin, 'sanctum')->postJson('/api/parents', [
            'name' => 'Reachable Parent',
            'email' => 'reachable@example.com',
            'password' => 'Password123!',
            'student_ids' => [$student->id],
        ])->assertStatus(201);

        $parent = User::where('email', 'reachable@example.com')->firstOrFail();

        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $attendance = AttendanceRecord::create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'student_id' => $student->id,
            'date' => now()->format('Y-m-d').' 00:00:00',
            'status' => 'absent',
        ]);

        (new NotifyParentsOfAbsence)->handle(new StudentMarkedAbsent($attendance));

        Notification::assertSentTo(
            $parent,
            StudentAbsentNotification::class
        );
    });

    it('lists only parents in the admin\'s school', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);

        User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::PARENT, 'name' => 'Mine']);
        User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::PARENT, 'name' => 'Other']);

        $this->actingAs($adminA, 'sanctum')
            ->getJson('/api/parents')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    });

    it('updates a parent and replaces linked children', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);
        $parent->parentProfile()->create(['school_id' => $school->id, 'phone' => '0700']);
        $first = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $second = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $parent->children()->attach($first->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/parents/{$parent->id}", [
                'name' => 'Updated Parent',
                'phone' => '0711',
                'student_ids' => [$second->id],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Parent')
            ->assertJsonPath('data.phone', '0711')
            ->assertJsonPath('data.children.0.id', $second->id);

        $this->assertDatabaseMissing('parent_student', ['parent_id' => $parent->id, 'student_id' => $first->id]);
        $this->assertDatabaseHas('parent_student', ['parent_id' => $parent->id, 'student_id' => $second->id]);
    });

    it('unlinks a student without deleting either account', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $parent->children()->attach($student->id);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/parents/{$parent->id}/students", ['student_ids' => [$student->id]])
            ->assertStatus(200);

        $this->assertDatabaseMissing('parent_student', ['parent_id' => $parent->id, 'student_id' => $student->id]);
        $this->assertDatabaseHas('users', ['id' => $parent->id]);
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    });

    it('deletes a parent', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/parents/{$parent->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $parent->id]);
    });

    it('hides another school\'s parent behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreign = User::factory()->create(['school_id' => $otherSchool->id, 'role' => UserRole::PARENT]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/parents/{$foreign->id}")
            ->assertStatus(404);
    });
});
