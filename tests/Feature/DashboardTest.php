<?php

use App\Enums\AttendanceStatus;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

describe('Dashboard', function () {
    beforeEach(function () {
        $this->withoutVite();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::ADMIN,
        ]);
    });

    it('summarises attendance, fee collection and enrollment for the admin school', function () {
        $year = SchoolYear::factory()->create(['school_id' => $this->school->id]);
        $class = SchoolClass::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $year->id,
            'name' => 'Form 1A',
        ]);

        $students = User::factory()->count(2)->create([
            'school_id' => $this->school->id,
            'role' => UserRole::STUDENT,
        ]);

        Enrollment::create([
            'student_id' => $students[0]->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        foreach ([[$students[0], 0, AttendanceStatus::PRESENT], [$students[0], 1, AttendanceStatus::LATE], [$students[1], 0, AttendanceStatus::PRESENT], [$students[1], 1, AttendanceStatus::ABSENT]] as [$student, $daysAgo, $status]) {
            AttendanceRecord::create([
                'school_id' => $this->school->id,
                'school_class_id' => $class->id,
                'student_id' => $student->id,
                'date' => now()->subDays($daysAgo)->format('Y-m-d'),
                'status' => $status,
            ]);
        }

        $invoice = Invoice::create([
            'school_id' => $this->school->id,
            'student_id' => $students[0]->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-DASH-1',
            'total_amount' => 100,
            'amount_paid' => 40,
            'status' => InvoiceStatus::PARTIAL,
            'due_date' => now()->addMonth(),
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => 40,
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        // Another tenant's data must never leak into the summary.
        $otherSchool = School::factory()->create();
        $otherStudent = User::factory()->create([
            'school_id' => $otherSchool->id,
            'role' => UserRole::STUDENT,
        ]);
        $otherYear = SchoolYear::factory()->create(['school_id' => $otherSchool->id]);
        Invoice::create([
            'school_id' => $otherSchool->id,
            'student_id' => $otherStudent->id,
            'school_year_id' => $otherYear->id,
            'invoice_no' => 'INV-DASH-2',
            'total_amount' => 500,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        $this->actingAs($this->admin);

        Livewire::test('pages::⚡dashboard')
            ->assertViewHas('totalStudents', 2)
            ->assertViewHas('attendanceSummary', fn (array $summary) => $summary['total'] === 4 && $summary['rate'] === 75)
            ->assertViewHas('feeCollection', fn (array $fees) => $fees['invoiced'] === 100.0
                && $fees['collected'] === 40.0
                && $fees['outstanding'] === 60.0
                && $fees['hasData'] === true)
            ->assertViewHas('studentGrowth', fn (array $growth) => $growth['added'] === 2)
            ->assertViewHas('studentDistribution', fn (array $distribution) => $distribution['title'] === 'Students by class'
                && $distribution['items'] === [['label' => 'Form 1A', 'value' => 1]]);
    });

    it('shows platform-wide figures to super admins', function () {
        $superAdmin = User::factory()->create([
            'school_id' => null,
            'role' => UserRole::SUPER_ADMIN,
        ]);

        $secondSchool = School::factory()->create();
        User::factory()->count(2)->create([
            'school_id' => $this->school->id,
            'role' => UserRole::STUDENT,
        ]);
        User::factory()->create([
            'school_id' => $secondSchool->id,
            'role' => UserRole::STUDENT,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test('pages::⚡dashboard')
            ->assertViewHas('totalStudents', 3)
            ->assertViewHas('studentDistribution', function (array $distribution) {
                return $distribution['title'] === 'Students by school'
                    && $distribution['items'][0] === ['label' => $this->school->name, 'value' => 2];
            });
    });

    it('renders friendly empty states when nothing has been recorded yet', function () {
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('No students have been added in the last 6 months.')
            ->assertSee('No attendance recorded in the last 30 days.')
            ->assertSee('No invoices or payments have been recorded yet.')
            ->assertSee('No enrollments have been recorded yet.');
    });
});
