<?php

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Student Onboarding API', function () {

    it('allows an admin to create a student with a profile', function () {
        $this->travelTo('2026-03-01');

        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $parent = parentForSchool($school, ['name' => 'Mr. Student']);

        // The admission number is issued by the school's sequence, not supplied by the client.
        $payload = [
            'name' => 'John Student',
            'email' => 'john@student.com',
            'password' => 'Password123!',
            'date_of_birth' => '2010-05-15',
            'parent_id' => $parent->id,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/students', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'John Student')
            ->assertJsonPath('data.admission_no', 'ADM-2026-0001')
            ->assertJsonPath('data.parent.id', $parent->id)
            ->assertJsonPath('data.parent.phone', '0700000000')
            ->assertJsonPath('data.role', UserRole::STUDENT->value);

        // Prove both tables were updated and the parent link was created.
        $this->assertDatabaseHas('users', [
            'email' => 'john@student.com',
            'role' => UserRole::STUDENT->value,
        ]);
        $this->assertDatabaseHas('student_profiles', [
            'admission_no' => 'ADM-2026-0001',
        ]);
        $this->assertDatabaseHas('parent_student', [
            'parent_id' => $parent->id,
            'student_id' => User::where('email', 'john@student.com')->sole()->id,
        ]);
    });

    it('ignores an admission number supplied by the client', function () {
        $this->travelTo('2026-03-01');

        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $parent = parentForSchool($school);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/students', [
                'name' => 'Jane Student',
                'email' => 'jane@student.com',
                'password' => 'Password123!',
                'admission_no' => 'ADM-HAND-TYPED',
                'date_of_birth' => '2010-05-15',
                'parent_id' => $parent->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.admission_no', 'ADM-2026-0001');

        $this->assertDatabaseMissing('student_profiles', ['admission_no' => 'ADM-HAND-TYPED']);
    });

    it('requires a parent when onboarding a student', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/students', [
                'name' => 'No Parent',
                'email' => 'no-parent@student.com',
                'password' => 'Password123!',
                'date_of_birth' => '2010-05-15',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id' => 'The parent field is required.']);

        $this->assertDatabaseMissing('users', ['email' => 'no-parent@student.com']);
    });

    it('returns 422 for a parent from another school', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreignParent = parentForSchool($otherSchool);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/students', [
                'name' => 'Cross Tenant',
                'email' => 'cross-tenant@student.com',
                'password' => 'Password123!',
                'date_of_birth' => '2010-05-15',
                'parent_id' => $foreignParent->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id' => 'Select a parent from the same school as the student.']);

        $this->assertDatabaseMissing('users', ['email' => 'cross-tenant@student.com']);
        $this->assertDatabaseMissing('parent_student', ['parent_id' => $foreignParent->id]);
    });

    it('returns 422 when the linked user is not a parent', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/students', [
                'name' => 'Teacher Parent',
                'email' => 'teacher-parent@student.com',
                'password' => 'Password123!',
                'date_of_birth' => '2010-05-15',
                'parent_id' => $teacher->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id' => 'Select a parent from the same school as the student.']);
    });

    it('numbers students sequentially within a school and independently of other schools', function () {
        $this->travelTo('2026-03-01');

        $firstSchool = School::factory()->create();
        $secondSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $firstSchool->id, 'role' => UserRole::ADMIN]);
        $parent = parentForSchool($firstSchool);

        $admissionNumbers = collect(range(1, 3))->map(function (int $i) use ($admin, $parent) {
            return $this->actingAs($admin, 'sanctum')
                ->postJson('/api/students', [
                    'name' => "Student {$i}",
                    'email' => "student{$i}@example.com",
                    'password' => 'Password123!',
                    'date_of_birth' => '2010-01-01',
                    'parent_id' => $parent->id,
                ])
                ->assertStatus(201)
                ->json('data.admission_no');
        });

        expect($admissionNumbers->all())->toBe([
            'ADM-2026-0001',
            'ADM-2026-0002',
            'ADM-2026-0003',
        ]);

        // Student profiles belong to the first school only; the second school is untouched.
        $this->assertDatabaseMissing('student_profiles', ['school_id' => $secondSchool->id]);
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
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/students/{$student->id}", ['name' => 'New Name'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'old@student.com')
            ->assertJsonPath('data.admission_no', 'ADM-OLD');

        $this->assertDatabaseHas('users', ['id' => $student->id, 'name' => 'New Name', 'email' => 'old@student.com']);
    });

    it('relinks a student when a new parent is supplied', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $firstParent = parentForSchool($school);
        $secondParent = parentForSchool($school);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $student->parents()->attach($firstParent->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/students/{$student->id}", ['parent_id' => $secondParent->id])
            ->assertStatus(200)
            ->assertJsonPath('data.parent.id', $secondParent->id);

        $this->assertDatabaseMissing('parent_student', ['student_id' => $student->id, 'parent_id' => $firstParent->id]);
        $this->assertDatabaseHas('parent_student', ['student_id' => $student->id, 'parent_id' => $secondParent->id]);
    });

    it('keeps a second linked guardian when the form parent is re-sent', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $formParent = parentForSchool($school);
        $secondGuardian = parentForSchool($school);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $student->parents()->attach([$formParent->id, $secondGuardian->id]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/students/{$student->id}", [
                'parent_id' => $formParent->id,
                'name' => 'Same Parent',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Same Parent');

        $this->assertDatabaseHas('parent_student', ['student_id' => $student->id, 'parent_id' => $secondGuardian->id]);
    });

    it('keeps the system-generated admission number when a patch tries to change it', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $student->studentProfile()->create([
            'school_id' => $school->id,
            'admission_no' => 'ADM-2026-0007',
            'date_of_birth' => '2010-01-01',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/students/{$student->id}", ['admission_no' => 'ADM-REWRITTEN'])
            ->assertStatus(200)
            ->assertJsonPath('data.admission_no', 'ADM-2026-0007');

        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'admission_no' => 'ADM-2026-0007',
        ]);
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
