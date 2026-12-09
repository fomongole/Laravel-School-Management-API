<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Finance API', function () {

    it('generates an invoice and correctly processes partial payments into a full payment', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        // 1. Generate Invoice ($500)
        $invResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/invoices', [
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'total_amount' => 500.00,
            'due_date' => now()->addMonth()->format('Y-m-d'),
        ]);

        $invResponse->assertStatus(201);
        $invoiceId = $invResponse->json('data.id');

        // 2. Pay $200 (Should become PARTIAL)
        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoiceId}/payments", [
            'amount' => 200.00,
            'method' => 'mpesa',
        ])->assertStatus(201);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'amount_paid' => 200.00,
            'status' => InvoiceStatus::PARTIAL->value,
        ]);

        // 3. Pay remaining $300 (Should become PAID)
        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoiceId}/payments", [
            'amount' => 300.00,
            'method' => 'cash',
        ])->assertStatus(201);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'amount_paid' => 500.00,
            'status' => InvoiceStatus::PAID->value,
        ]);
    });

    it('prevents overpaying an invoice', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $invoice = Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-TEST',
            'total_amount' => 100,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        // Try to pay $150 on a $100 invoice
        $response = $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 150.00,
            'method' => 'cash',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    });

    it('handles decimal cents exactly and rejects further payments once paid', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        $student = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::STUDENT]);

        $invoice = Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-CENTS',
            'total_amount' => 0.30,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        // 0.10 + 0.20 must land exactly on 0.30 (no float drift).
        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 0.10, 'method' => 'cash',
        ])->assertStatus(201);

        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 0.20, 'method' => 'cash',
        ])->assertStatus(201);

        $invoice->refresh();
        expect($invoice->status)->toBe(InvoiceStatus::PAID)
            ->and((string) $invoice->amount_paid)->toBe('0.30');

        $this->actingAs($admin, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 0.01, 'method' => 'cash',
        ])->assertStatus(422);
    });
});
