<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Events\PaymentReceived;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    use EnsuresTenantAccess;

    public function generateInvoice(array $data, User $authUser): Invoice
    {
        $student = User::findOrFail($data['student_id']);
        $schoolYear = SchoolYear::findOrFail($data['school_year_id']);

        // Tenant guard: a student from another school is a 404, not a "forbidden" hint.
        $this->ensureSameTenant($student, $authUser);

        // Tenant/domain guard: only actual students can be invoiced, and the school year
        // must belong to the same school as the student.
        if ($student->role !== UserRole::STUDENT) {
            throw ValidationException::withMessages([
                'student_id' => ['Invoices can only be generated for students.'],
            ]);
        }
        if ($schoolYear->school_id !== $student->school_id) {
            throw ValidationException::withMessages([
                'school_year_id' => ['The selected school year does not belong to the student\'s school.'],
            ]);
        }

        // Invoice number is generated per-school inside a transaction to reduce collisions.
        // NOTE: for very high concurrency use a DB sequence/lock table; this is a safe baseline.
        return DB::transaction(function () use ($data, $student, $schoolYear) {
            $year = now()->format('Y');

            // The school id is part of the number because `invoice_no` has a global unique
            // index: per-school sequences alone would collide across tenants.
            $prefix = "INV-S{$student->school_id}-{$year}-";
            $last = Invoice::where('school_id', $student->school_id)
                ->where('invoice_no', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('invoice_no');

            $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
            $invoiceNo = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            return Invoice::create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'school_year_id' => $schoolYear->id,
                'invoice_no' => $invoiceNo,
                'total_amount' => $data['total_amount'],
                'amount_paid' => 0,
                'status' => InvoiceStatus::UNPAID,
                'due_date' => $data['due_date'],
            ]);
        });
    }

    public function recordPayment(Invoice $invoice, array $data, User $authUser): Payment
    {
        $this->ensureSameTenant($invoice, $authUser);

        $payment = DB::transaction(function () use ($invoice, $data) {
            // Lock the row so concurrent payments can't both pass the balance check.
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if (in_array($invoice->status, [InvoiceStatus::PAID, InvoiceStatus::CANCELLED], true)) {
                throw ValidationException::withMessages(['invoice' => ['This invoice cannot accept payments in its current status.']]);
            }

            $amount = (string) $data['amount'];
            $newTotalPaid = bcadd((string) $invoice->amount_paid, $amount, 2);
            $total = (string) $invoice->total_amount;

            if (bccomp($newTotalPaid, $total, 2) === 1) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment exceeds the remaining balance of the invoice.'],
                ]);
            }

            $payment = $invoice->payments()->create([
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            $newStatus = bccomp($newTotalPaid, $total, 2) === 0
                ? InvoiceStatus::PAID
                : InvoiceStatus::PARTIAL;

            $invoice->update([
                'amount_paid' => $newTotalPaid,
                'status' => $newStatus,
            ]);

            return $payment;
        });

        // Fire after a successful commit so listeners never see a rolled-back payment.
        PaymentReceived::dispatch($payment);

        return $payment;
    }

    /**
     * Fetch paginated invoices for the authenticated user's school.
     */
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        // Eager load the student (and profile) to prevent N+1 queries in the table.
        $query = Invoice::with('student.studentProfile')->latest();

        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

    /**
     * Resolve an invoice the acting user may see, or hide it behind a 404.
     */
    public function find(Invoice $invoice, User $authUser): Invoice
    {
        $this->ensureSameTenant($invoice, $authUser);

        return $invoice->load(['student.studentProfile', 'payments']);
    }

    /**
     * Cancel an invoice that has no recorded payments.
     *
     * Payments are money-in records, so an invoice with any payment cannot simply be
     * cancelled; the payment would need to be reversed first (not implemented yet).
     */
    public function cancel(Invoice $invoice, User $authUser): Invoice
    {
        $this->ensureSameTenant($invoice, $authUser);

        return DB::transaction(function () use ($invoice) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === InvoiceStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'invoice' => ['This invoice is already cancelled.'],
                ]);
            }

            if (bccomp((string) $invoice->amount_paid, '0', 2) === 1) {
                throw ValidationException::withMessages([
                    'invoice' => ['An invoice with recorded payments cannot be cancelled.'],
                ]);
            }

            $invoice->update(['status' => InvoiceStatus::CANCELLED]);

            return $invoice->refresh()->load('student');
        });
    }

    /**
     * Paginate the payments recorded against an invoice.
     */
    public function payments(Invoice $invoice, User $authUser): LengthAwarePaginator
    {
        $this->ensureSameTenant($invoice, $authUser);

        return $invoice->payments()->latest()->paginate(15);
    }
}
