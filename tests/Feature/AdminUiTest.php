<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Admin UI pages', function () {
    beforeEach(function () {
        // The test environment does not build front-end assets.
        $this->withoutVite();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::ADMIN,
        ]);
    });

    it('renders every admin page without errors', function (string $path) {
        $this->actingAs($this->admin)
            ->get($path)
            ->assertOk();
    })->with([
        '/dashboard',
        '/school-years',
        '/subjects',
        '/students',
        '/teachers',
        '/parents',
        '/classes',
        '/enrollments',
        '/attendance',
        '/assessments',
        '/invoices',
        '/reports',
    ]);

    it('renders list pages that contain records', function () {
        $year = SchoolYear::factory()->create(['school_id' => $this->school->id]);
        $class = SchoolClass::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $year->id,
        ]);
        $subject = Subject::factory()->create(['school_id' => $this->school->id]);

        Assessment::create([
            'school_id' => $this->school->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'name' => 'Midterm',
            'type' => 'exam',
            'max_score' => 100,
            'date' => now()->format('Y-m-d'),
        ]);

        $student = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::STUDENT,
        ]);
        $student->studentProfile()->create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-UI-1',
            'date_of_birth' => '2010-01-01',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '0700',
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        $teacher = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::TEACHER,
        ]);
        $teacher->teacherProfile()->create([
            'school_id' => $this->school->id,
            'employee_no' => 'EMP-UI-1',
        ]);

        $parent = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::PARENT,
        ]);
        $parent->parentProfile()->create(['school_id' => $this->school->id, 'phone' => '0701']);
        $parent->children()->attach($student->id);

        Invoice::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-UI-1',
            'total_amount' => 100,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        foreach (['/school-years', '/subjects', '/students', '/teachers', '/parents', '/classes', '/enrollments', '/assessments', '/invoices'] as $path) {
            $this->actingAs($this->admin)->get($path)->assertOk();
        }
    });
});
