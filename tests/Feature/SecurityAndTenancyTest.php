<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Invoice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\StudentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Registration hardening', function () {
    it('does not allow public registration as super_admin or admin', function () {
        foreach (['super_admin', 'admin'] as $role) {
            $this->postJson('/api/register', [
                'name' => 'Attacker',
                'email' => "attacker-{$role}@example.com",
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => $role,
            ])->assertStatus(422)->assertJsonValidationErrors(['role']);
        }

        $this->assertDatabaseMissing('users', ['role' => UserRole::SUPER_ADMIN->value]);
    });

    it('still allows a student to self-register', function () {
        $this->postJson('/api/register', [
            'name' => 'Student',
            'email' => 'student@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'student',
        ])->assertStatus(201);
    });
});

describe('Tenant isolation on writes', function () {
    it('rejects attendance for a student from another school', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::TEACHER]);
        $year = SchoolYear::factory()->create(['school_id' => $schoolA->id]);
        $class = SchoolClass::factory()->create(['school_id' => $schoolA->id, 'school_year_id' => $year->id]);
        $foreignStudent = User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($teacher, 'sanctum')->postJson('/api/attendance/bulk', [
            'school_class_id' => $class->id,
            'date' => '2024-05-10',
            'records' => [['student_id' => $foreignStudent->id, 'status' => 'present']],
        ])->assertStatus(404);

        $this->assertDatabaseCount('attendance_records', 0);
    });

    it('rejects attendance for a student who is not enrolled in the class', function () {
        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($teacher, 'sanctum')->postJson('/api/attendance/bulk', [
            'school_class_id' => $class->id,
            'date' => '2024-05-10',
            'records' => [['student_id' => $student->id, 'status' => 'present']],
        ])->assertStatus(422);
    });

    it('rejects marks for a student from another school', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::TEACHER]);
        $year = SchoolYear::factory()->create(['school_id' => $schoolA->id]);
        $class = SchoolClass::factory()->create(['school_id' => $schoolA->id, 'school_year_id' => $year->id]);
        $subject = Subject::factory()->create(['school_id' => $schoolA->id]);
        $foreignStudent = User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::STUDENT]);

        $assessment = Assessment::create([
            'school_id' => $schoolA->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Test',
            'type' => 'test',
            'max_score' => 100,
            'date' => '2024-05-01',
        ]);

        $this->actingAs($teacher, 'sanctum')->postJson('/api/marks/bulk', [
            'assessment_id' => $assessment->id,
            'marks' => [['student_id' => $foreignStudent->id, 'score' => 50]],
        ])->assertStatus(404);

        $this->assertDatabaseCount('marks', 0);
    });
});

describe('Student update and delete', function () {
    it('updates a student and only changes the password when supplied', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $student->studentProfile()->create([
            'school_id' => $school->id, 'admission_no' => 'ADM-1',
            'date_of_birth' => '2010-01-01',
        ]);
        $firstParent = parentForSchool($school);
        $secondParent = parentForSchool($school);
        $student->parents()->attach($firstParent->id);
        $originalPassword = $student->password;

        app(StudentService::class)->update($student, [
            'name' => 'Renamed',
            'email' => $student->email,
            'admission_no' => 'ADM-1',
            'date_of_birth' => '2010-01-01',
            'parent_id' => $secondParent->id,
        ], $admin);

        $student->refresh();
        expect($student->name)->toBe('Renamed')
            ->and($student->password)->toBe($originalPassword)
            ->and($student->parents()->pluck('users.id')->all())->toBe([$secondParent->id]);
    });

    it('hides a cross-tenant update behind a 404 (not a fatal)', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $otherAdmin = User::factory()->create(['school_id' => $otherSchool->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        expect(fn () => app(StudentService::class)->update($student, [
            'name' => 'X', 'email' => $student->email, 'admission_no' => 'A',
            'date_of_birth' => '2010-01-01',
        ], $otherAdmin))->toThrow(ModelNotFoundException::class);
    });

    it('deletes a student', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        app(StudentService::class)->delete($student, $admin);

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    });
});

describe('Finance hardening', function () {
    it('generates unique invoice numbers even after a delete', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $payload = ['student_id' => $student->id, 'school_year_id' => $year->id, 'total_amount' => 10, 'due_date' => now()->addMonth()->format('Y-m-d')];

        $first = $this->actingAs($admin, 'sanctum')->postJson('/api/invoices', $payload)->assertStatus(201);
        $this->actingAs($admin, 'sanctum')->postJson('/api/invoices', $payload)->assertStatus(201);

        Invoice::whereKey($first->json('data.id'))->delete();

        $this->actingAs($admin, 'sanctum')->postJson('/api/invoices', $payload)->assertStatus(201);
    });

    it('gives each school an independent invoice sequence', function () {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::ADMIN]);
        $adminB = User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::ADMIN]);
        $yearA = SchoolYear::factory()->create(['school_id' => $schoolA->id]);
        $yearB = SchoolYear::factory()->create(['school_id' => $schoolB->id]);
        $studentA = User::factory()->create(['school_id' => $schoolA->id, 'role' => UserRole::STUDENT]);
        $studentB = User::factory()->create(['school_id' => $schoolB->id, 'role' => UserRole::STUDENT]);

        $make = fn ($admin, $year, $student) => $this->actingAs($admin, 'sanctum')->postJson('/api/invoices', [
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'total_amount' => 10,
            'due_date' => now()->addMonth()->format('Y-m-d'),
        ])->assertStatus(201);

        $invoiceA = $make($adminA, $yearA, $studentA);
        $invoiceB = $make($adminB, $yearB, $studentB);

        expect($invoiceA->json('data.invoice_no'))->toContain("-S{$schoolA->id}-")
            ->and($invoiceB->json('data.invoice_no'))->toContain("-S{$schoolB->id}-");
    });

    it('rejects a school year from another school', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $foreignYear = SchoolYear::factory()->create(['school_id' => School::factory()->create()->id]);

        $this->actingAs($admin, 'sanctum')->postJson('/api/invoices', [
            'student_id' => $student->id,
            'school_year_id' => $foreignYear->id,
            'total_amount' => 10,
            'due_date' => now()->addMonth()->format('Y-m-d'),
        ])->assertStatus(422)->assertJsonValidationErrors(['school_year_id']);
    });

    it('rejects payments on a cancelled invoice', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $invoice = Invoice::create([
            'school_id' => $school->id, 'student_id' => $student->id, 'school_year_id' => $year->id,
            'invoice_no' => 'INV-CANCELLED', 'total_amount' => 100, 'amount_paid' => 0,
            'status' => InvoiceStatus::CANCELLED, 'due_date' => now()->addMonth(),
        ]);

        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 10, 'method' => 'cash',
        ])->assertStatus(422);
    });

    it('issues each school its own admission number sequence', function () {
        $this->travelTo('2026-03-01');

        $superAdmin = User::factory()->create(['school_id' => null, 'role' => UserRole::SUPER_ADMIN]);

        // Both schools are fresh, so both start their own sequence at 0001.
        foreach ([School::factory()->create(), School::factory()->create()] as $i => $school) {
            $this->actingAs($superAdmin, 'sanctum')->postJson('/api/students', [
                'school_id' => $school->id,
                'name' => "Student {$i}",
                'email' => "student{$i}@example.com",
                'password' => 'Password123!',
                'date_of_birth' => '2010-01-01',
                'parent_id' => parentForSchool($school)->id,
            ])->assertStatus(201);
        }

        // The same number is valid in two schools because uniqueness is scoped per tenant.
        expect(StudentProfile::where('admission_no', 'ADM-2026-0001')->count())->toBe(2);
    });
});

describe('Report authorization', function () {
    it('lets staff read a student report but blocks unrelated students', function () {
        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::TEACHER]);
        $studentA = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $studentB = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $this->actingAs($teacher, 'sanctum')
            ->getJson("/api/reports/students/{$studentA->id}")
            ->assertStatus(200);

        $this->actingAs($studentB, 'sanctum')
            ->getJson("/api/reports/students/{$studentA->id}")
            ->assertStatus(403);

        $this->actingAs($studentA, 'sanctum')
            ->getJson("/api/reports/students/{$studentA->id}")
            ->assertStatus(200);
    });

    it('lets a parent read a child report but not another student', function () {
        $school = School::factory()->create();
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);
        $child = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $other = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $child->parents()->attach($parent->id);

        $this->actingAs($parent, 'sanctum')
            ->getJson("/api/reports/students/{$child->id}")
            ->assertStatus(200);

        $this->actingAs($parent, 'sanctum')
            ->getJson("/api/reports/students/{$other->id}")
            ->assertStatus(403);
    });
});

describe('Session logout', function () {
    it('logs the user out of the web session', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    });
});
