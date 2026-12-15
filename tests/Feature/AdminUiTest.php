<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Livewire\SearchableSelect;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use App\Services\SchoolClassService;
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
        'students' => ['pages::⚡manage-students', 'save', ['name' => 'required', 'email' => 'required', 'password' => 'required', 'parent_id' => 'required']],
        'teachers' => ['pages::⚡manage-teachers', 'save', ['name' => 'required', 'email' => 'required', 'password' => 'required']],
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

describe('Super admin creation forms', function () {
    beforeEach(function () {
        $this->withoutVite();

        $this->school = School::factory()->create(['name' => 'Sunrise Academy']);
        $this->superAdmin = User::factory()->create([
            'school_id' => null,
            'role' => UserRole::SUPER_ADMIN,
        ]);
    });

    it('creates a school year in the school picked on the page', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-school-years')
            ->set('school_id', (string) $this->school->id)
            ->set('name', '2025/2026')
            ->set('start_date', '2025-09-01')
            ->set('end_date', '2026-06-30')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('school_years', [
            'school_id' => $this->school->id,
            'name' => '2025/2026',
        ]);
    });

    it('adds the slash to a school year label typed without one', function () {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('pages::⚡manage-school-years')
            ->set('school_id', (string) $this->school->id)
            ->set('name', '20252026');

        // The component formats the label as the user types, so the slash never has to be typed.
        expect($component->get('name'))->toBe('2025/2026');

        $component->set('start_date', '2025-09-01')
            ->set('end_date', '2026-06-30')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('school_years', ['name' => '2025/2026']);
    });

    it('asks for a school year as two consecutive years', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-school-years')
            ->assertSee('----/----')
            ->set('school_id', (string) $this->school->id)
            ->set('name', 'Academic Year')
            ->set('start_date', '2025-09-01')
            ->set('end_date', '2026-06-30')
            ->call('save')
            ->assertHasErrors(['name' => 'regex'])
            ->assertSee('Write the school year as two consecutive years, e.g. 2025/2026.');
    });

    it('keeps the year template visible until both years are typed', function () {
        $this->actingAs($this->superAdmin);

        // The input shows "2025/----" while typing; it must not be rewritten or accepted.
        Livewire::test('pages::⚡manage-school-years')
            ->set('school_id', (string) $this->school->id)
            ->set('name', '2025/----')
            ->set('start_date', '2025-09-01')
            ->set('end_date', '2026-06-30')
            ->call('save')
            ->assertSet('name', '2025/----')
            ->assertHasErrors(['name' => 'regex']);
    });

    it('creates a student in the school picked on the page', function () {
        $this->travelTo('2026-03-01');

        $this->actingAs($this->superAdmin);

        $parent = parentForSchool($this->school);

        Livewire::test('pages::⚡manage-students')
            ->set('school_id', (string) $this->school->id)
            ->set('name', 'Jane Student')
            ->set('email', 'jane@example.com')
            ->set('password', 'Password123!')
            ->set('date_of_birth', '2010-05-15')
            ->set('parent_id', (string) $parent->id)
            ->call('save')
            ->assertHasNoErrors();

        $student = User::where('email', 'jane@example.com')->sole();

        expect($student->school_id)->toBe($this->school->id);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-2026-0001',
        ]);
        $this->assertDatabaseHas('parent_student', [
            'parent_id' => $parent->id,
            'student_id' => $student->id,
        ]);
    });

    it('creates a teacher in the school picked on the page', function () {
        $this->travelTo('2026-03-01');

        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-teachers')
            ->set('school_id', (string) $this->school->id)
            ->set('name', 'John Teacher')
            ->set('email', 'john.teacher@example.com')
            ->set('password', 'Password123!')
            ->call('save')
            ->assertHasNoErrors();

        $teacher = User::where('email', 'john.teacher@example.com')->sole();

        expect($teacher->school_id)->toBe($this->school->id);
        $this->assertDatabaseHas('teacher_profiles', [
            'user_id' => $teacher->id,
            'school_id' => $this->school->id,
            'employee_no' => 'EMP-2026-0001',
        ]);
    });

    it('creates a subject in the school picked on the page', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-subjects')
            ->set('school_id', (string) $this->school->id)
            ->set('name', 'Biology')
            ->set('code', 'BIO')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('subjects', [
            'school_id' => $this->school->id,
            'name' => 'Biology',
        ]);
    });

    it('creates a class in the school picked on the page', function () {
        $this->actingAs($this->superAdmin);
        $year = SchoolYear::factory()->create(['school_id' => $this->school->id]);

        Livewire::test('pages::⚡manage-classes')
            ->set('school_id', (string) $this->school->id)
            ->set('school_year_id', (string) $year->id)
            ->set('name', 'Form 1A')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('school_classes', [
            'school_id' => $this->school->id,
            'school_year_id' => $year->id,
            'name' => 'Form 1A',
        ]);
    });

    it('creates a parent in the school picked on the page', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-parents')
            ->set('school_id', (string) $this->school->id)
            ->set('name', 'Mary Parent')
            ->set('email', 'mary.parent@example.com')
            ->set('password', 'Password123!')
            ->call('save')
            ->assertHasNoErrors();

        $parent = User::where('email', 'mary.parent@example.com')->sole();

        expect($parent->school_id)->toBe($this->school->id);
        $this->assertDatabaseHas('parent_profiles', [
            'user_id' => $parent->id,
            'school_id' => $this->school->id,
        ]);
    });

    it('requires a school before a super admin can create a student', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-students')
            ->set('name', 'Jane Student')
            ->set('email', 'jane@example.com')
            ->set('password', 'Password123!')
            ->set('date_of_birth', '2010-05-15')
            ->call('save')
            ->assertHasErrors(['school_id' => 'required'])
            ->assertSee('Please complete the school field.');

        $this->assertDatabaseMissing('users', ['email' => 'jane@example.com']);
    });

    it('files a tenant admin\'s new student under their own school', function () {
        $admin = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::ADMIN,
        ]);
        $this->actingAs($admin);

        $parent = parentForSchool($this->school);

        Livewire::test('pages::⚡manage-students')
            ->set('name', 'Tenant Student')
            ->set('email', 'tenant@example.com')
            ->set('password', 'Password123!')
            ->set('date_of_birth', '2010-05-15')
            ->set('parent_id', (string) $parent->id)
            ->call('save')
            ->assertHasNoErrors();

        expect(User::where('email', 'tenant@example.com')->sole()->school_id)->toBe($this->school->id);
    });
});

describe('Picker options', function () {
    beforeEach(function () {
        $this->withoutVite();

        $this->superAdmin = User::factory()->create([
            'school_id' => null,
            'role' => UserRole::SUPER_ADMIN,
        ]);

        $this->firstSchool = School::factory()->create();
        $this->secondSchool = School::factory()->create();

        $this->firstYear = SchoolYear::factory()->create([
            'school_id' => $this->firstSchool->id,
            'name' => 'First School Year',
        ]);
        $this->secondYear = SchoolYear::factory()->create([
            'school_id' => $this->secondSchool->id,
            'name' => 'Second School Year',
        ]);
    });

    it('fills a searchable select from a paginated list', function () {
        SchoolClass::factory()->create([
            'school_id' => $this->firstSchool->id,
            'school_year_id' => $this->firstYear->id,
            'name' => 'Paginated Class',
        ]);

        $admin = User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::ADMIN,
        ]);

        $component = Livewire::test(SearchableSelect::class, [
            'options' => app(SchoolClassService::class)->getForUser($admin),
            'inputId' => 'paginated-classes',
        ]);

        expect($component->get('options'))->toHaveCount(1);
    });

    it('offers only the picked school\'s years when creating a class', function () {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('pages::⚡manage-classes')
            ->set('school_id', (string) $this->firstSchool->id);

        $component->assertSee('First School Year')
            ->assertDontSee('Second School Year');

        $component->set('school_id', (string) $this->secondSchool->id)
            ->assertSee('Second School Year')
            ->assertDontSee('First School Year');
    });

    it('limits linked students to the picked school when creating a parent', function () {
        User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::STUDENT,
            'name' => 'First School Student',
        ]);
        User::factory()->create([
            'school_id' => $this->secondSchool->id,
            'role' => UserRole::STUDENT,
            'name' => 'Second School Student',
        ]);

        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-parents')
            ->set('school_id', (string) $this->firstSchool->id)
            ->assertSee('First School Student')
            ->assertDontSee('Second School Student');
    });

    it('offers only the picked school\'s parents when onboarding a student', function () {
        parentForSchool($this->firstSchool, ['name' => 'First School Parent']);
        parentForSchool($this->secondSchool, ['name' => 'Second School Parent']);

        $this->actingAs($this->superAdmin);

        $component = Livewire::test('pages::⚡manage-students')
            ->set('school_id', (string) $this->firstSchool->id);

        $component->assertSee('First School Parent')
            ->assertDontSee('Second School Parent');

        $component->set('school_id', (string) $this->secondSchool->id)
            ->assertSee('Second School Parent')
            ->assertDontSee('First School Parent');
    });

    it('offers no parents to a super admin before a school is picked', function () {
        parentForSchool($this->firstSchool, ['name' => 'First School Parent']);

        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-students')
            ->assertDontSee('First School Parent')
            ->assertSee('Select a school first');
    });

    it('loads the linked parent when editing a student', function () {
        $admin = User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::ADMIN,
        ]);
        $parent = parentForSchool($this->firstSchool);
        $student = User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::STUDENT,
        ]);
        $student->studentProfile()->create([
            'school_id' => $this->firstSchool->id,
            'admission_no' => 'ADM-EDIT-1',
            'date_of_birth' => '2010-01-01',
        ]);
        $student->parents()->attach($parent->id);

        $this->actingAs($admin);

        Livewire::test('pages::⚡manage-students')
            ->call('edit', $student->id)
            ->assertSet('parent_id', (string) $parent->id)
            ->assertSee($parent->name);
    });

    it('scopes enrollment years and classes to the selected student\'s school', function () {
        $firstStudent = User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::STUDENT,
        ]);
        $secondStudent = User::factory()->create([
            'school_id' => $this->secondSchool->id,
            'role' => UserRole::STUDENT,
        ]);

        SchoolClass::factory()->create([
            'school_id' => $this->firstSchool->id,
            'school_year_id' => $this->firstYear->id,
            'name' => 'First School Class',
        ]);
        SchoolClass::factory()->create([
            'school_id' => $this->secondSchool->id,
            'school_year_id' => $this->secondYear->id,
            'name' => 'Second School Class',
        ]);

        $this->actingAs($this->superAdmin);

        $component = Livewire::test('pages::⚡manage-enrollments')
            ->set('student_id', (string) $firstStudent->id)
            ->assertSee('First School Class')
            ->assertDontSee('Second School Class')
            ->set('school_year_id', (string) $this->firstYear->id);

        // Switching student clears the year that belonged to the previous student's school.
        $component->set('student_id', (string) $secondStudent->id)
            ->assertSet('school_year_id', '')
            ->assertSee('Second School Class')
            ->assertDontSee('First School Class');
    });

    it('scopes invoice years to the selected student\'s school', function () {
        $student = User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::STUDENT,
        ]);

        $this->actingAs($this->superAdmin);

        Livewire::test('pages::⚡manage-invoices')
            ->set('student_id', (string) $student->id)
            ->assertSee('First School Year')
            ->assertDontSee('Second School Year');
    });

    it('offers classes and subjects when recording attendance and assessments', function () {
        $admin = User::factory()->create([
            'school_id' => $this->firstSchool->id,
            'role' => UserRole::ADMIN,
        ]);

        SchoolClass::factory()->create([
            'school_id' => $this->firstSchool->id,
            'school_year_id' => $this->firstYear->id,
            'name' => 'Attendance Class',
        ]);
        Subject::factory()->create([
            'school_id' => $this->firstSchool->id,
            'name' => 'Assessment Subject',
        ]);

        $this->actingAs($admin);

        Livewire::test('pages::⚡manage-attendance')->assertSee('Attendance Class');
        Livewire::test('pages::⚡manage-assessments')
            ->assertSee('Attendance Class')
            ->assertSee('Assessment Subject');
    });
});
