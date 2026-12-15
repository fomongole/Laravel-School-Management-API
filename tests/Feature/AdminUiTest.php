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
use Livewire\Livewire;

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
        '/grading-scale',
    ]);

    it('asks for confirmation before signing out', function () {
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Sign out of SOMA SMS?')
            ->assertSee('x-trap.noscroll', false)
            ->assertSee('$refs.logoutForm.submit()', false);
    });

    it('disables native browser validation on every form page', function (string $path, string $action) {
        if ($path !== '/') {
            $this->actingAs($this->admin);
        }

        $this->get($path)
            ->assertOk()
            ->assertSee('wire:submit="'.$action.'" novalidate', false);
    })->with([
        'login' => ['/', 'login'],
        'school years' => ['/school-years', 'save'],
        'subjects' => ['/subjects', 'save'],
        'students' => ['/students', 'save'],
        'teachers' => ['/teachers', 'save'],
        'parents' => ['/parents', 'save'],
        'classes' => ['/classes', 'save'],
        'enrollments' => ['/enrollments', 'save'],
        'attendance' => ['/attendance', 'save'],
        'assessments' => ['/assessments', 'saveAssessment'],
        'invoices' => ['/invoices', 'createInvoice'],
        'grading scale' => ['/grading-scale', 'save'],
    ]);

    it('shows accessible inline messages when login fields are empty or malformed', function () {
        Livewire::test('pages::⚡login')
            ->call('login')
            ->assertHasErrors([
                'email' => 'required',
                'password' => 'required',
            ])
            ->assertSee('Enter your email address.')
            ->assertSee('Enter your password.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('aria-describedby="password-error"', false);

        Livewire::test('pages::⚡login')
            ->set('email', 'not-an-email')
            ->set('password', 'valid-password')
            ->call('login')
            ->assertHasErrors(['email' => 'email'])
            ->assertSee('Enter a valid email address.');
    });

    it('validates required values across admin create forms', function (string $component, string $action, array $fields) {
        $this->actingAs($this->admin);

        Livewire::test($component)
            ->call($action)
            ->assertHasErrors($fields);
    })->with([
        'school years' => ['pages::⚡manage-school-years', 'save', ['name' => 'required', 'start_date' => 'required', 'end_date' => 'required']],
        'students' => ['pages::⚡manage-students', 'save', ['name' => 'required', 'email' => 'required', 'password' => 'required', 'admission_no' => 'required']],
        'teachers' => ['pages::⚡manage-teachers', 'save', ['name' => 'required', 'email' => 'required', 'password' => 'required', 'employee_no' => 'required']],
        'parents' => ['pages::⚡manage-parents', 'save', ['name' => 'required', 'email' => 'required', 'password' => 'required']],
        'classes' => ['pages::⚡manage-classes', 'save', ['school_year_id' => 'required', 'name' => 'required']],
        'subjects' => ['pages::⚡manage-subjects', 'save', ['name' => 'required']],
        'enrollments' => ['pages::⚡manage-enrollments', 'save', ['student_id' => 'required', 'school_year_id' => 'required', 'school_class_id' => 'required']],
        'assessments' => ['pages::⚡manage-assessments', 'saveAssessment', ['school_class_id' => 'required', 'subject_id' => 'required', 'name' => 'required']],
        'attendance' => ['pages::⚡manage-attendance', 'save', ['school_class_id' => 'required']],
        'invoices' => ['pages::⚡manage-invoices', 'createInvoice', ['student_id' => 'required', 'school_year_id' => 'required', 'total_amount' => 'required']],
    ]);

    it('rejects values that exceed the field length limits', function () {
        $this->actingAs($this->admin);

        Livewire::test('pages::⚡manage-subjects')
            ->set('name', str_repeat('a', 256))
            ->call('save')
            ->assertHasErrors(['name' => 'max'])
            ->assertSee('The subject name must not exceed 255.');
    });

    it('shows inline required errors for searchable enrollment fields', function () {
        $this->actingAs($this->admin);

        Livewire::test('pages::⚡manage-enrollments')
            ->call('save')
            ->assertHasErrors([
                'student_id' => 'required',
                'school_class_id' => 'required',
                'school_year_id' => 'required',
            ])
            ->assertSee('Please complete the student field.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="enrollment-student-error"', false);
    });

    it('shows accessible inline errors in the invoice payment form', function () {
        $this->actingAs($this->admin);
        $year = SchoolYear::factory()->create(['school_id' => $this->school->id]);
        $student = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::STUDENT,
        ]);
        $invoice = Invoice::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-FORM-1',
            'total_amount' => 100,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        Livewire::test('pages::⚡manage-invoices')
            ->call('startPayment', $invoice->id)
            ->set('payment_amount', '')
            ->call('recordPayment')
            ->assertHasErrors(['payment_amount' => 'required'])
            ->assertSee('Please complete the payment amount field.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="payment-amount-error"', false);
    });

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
