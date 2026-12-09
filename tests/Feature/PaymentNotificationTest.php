<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Events\PaymentReceived;
use App\Events\StudentMarkedAbsent;
use App\Listeners\NotifyParentsOfAbsence;
use App\Listeners\SendPaymentReceipt;
use App\Models\AttendanceRecord;
use App\Models\Invoice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use App\Notifications\PaymentReceivedNotification;
use App\Notifications\StudentAbsentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

describe('Payment Notifications', function () {

    it('fires a PaymentReceived event when a payment is recorded', function () {
        // Fake the event — Finance code runs, but listeners don't execute
        Event::fake([PaymentReceived::class]);

        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $invoice = Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-TEST-001',
            'total_amount' => 100,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 100,
            'method' => 'cash',
        ])->assertStatus(201);

        // Prove the event was dispatched without touching the listener
        Event::assertDispatched(PaymentReceived::class, function ($event) use ($invoice) {
            return $event->payment->invoice_id === $invoice->id;
        });
    });

    it('sends the notification when the event is handled', function () {
        // Fake notifications so nothing actually goes out
        Notification::fake();

        $school = School::factory()->create();
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);

        $invoice = Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-TEST-002',
            'total_amount' => 100,
            'amount_paid' => 100,
            'status' => InvoiceStatus::PAID,
            'due_date' => now()->addMonth(),
        ]);
        $payment = $invoice->payments()->create([
            'amount' => 100, 'method' => 'cash', 'paid_at' => now(),
        ]);

        // Manually trigger the listener (simulating the queue worker)
        (new SendPaymentReceipt)->handle(new PaymentReceived($payment));

        Notification::assertSentTo(
            $student,
            PaymentReceivedNotification::class
        );
    });

    it('notifies every parent when a student is marked absent', function () {
        Notification::fake();

        $school = School::factory()->create();
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);
        $parent1 = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);
        $parent2 = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::PARENT]);

        // Link two parents to one student via our existing pivot
        $student->parents()->attach([$parent1->id, $parent2->id]);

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

        // Both parents received it — proves our pivot relationship works end-to-end
        Notification::assertSentTo($parent1, StudentAbsentNotification::class);
        Notification::assertSentTo($parent2, StudentAbsentNotification::class);
        Notification::assertNotSentTo($student, StudentAbsentNotification::class);
    });
});
