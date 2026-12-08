<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Events\PaymentReceived;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    public function generateInvoice(array $data, User $authUser): Invoice
    {
        $student = User::findOrFail($data['student_id']);

        if ($authUser->role !== UserRole::SUPER_ADMIN && $student->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages([
                'student_id' => ['Student does not belong to your school.']
            ]);
        }

        $invoiceNo = 'INV-' . now()->format('Y') . '-' . str_pad(Invoice::count() + 1, 4, '0', STR_PAD_LEFT);

        return Invoice::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'school_year_id' => $data['school_year_id'],
            'invoice_no' => $invoiceNo,
            'total_amount' => $data['total_amount'],
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => $data['due_date'],
        ]);
    }

    public function recordPayment(Invoice $invoice, array $data, User $authUser): Payment
    {
        if ($authUser->role !== UserRole::SUPER_ADMIN && $invoice->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages(['invoice' => ['Invoice does not belong to your school.']]);
        }

        if ($invoice->status === InvoiceStatus::PAID) {
            throw ValidationException::withMessages(['invoice' => ['This invoice is already fully paid.']]);
        }

        $payment = DB::transaction(function () use ($invoice, $data) {
            $payment = $invoice->payments()->create([
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            $newTotalPaid = $invoice->amount_paid + $data['amount'];

            if ($newTotalPaid > $invoice->total_amount) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment exceeds the remaining balance of the invoice.']
                ]);
            }

            $newStatus = $newTotalPaid == $invoice->total_amount
                ? InvoiceStatus::PAID
                : InvoiceStatus::PARTIAL;

            $invoice->update([
                'amount_paid' => $newTotalPaid,
                'status' => $newStatus,
            ]);

            return $payment;
        });

        /**
         * Fire the event AFTER the transaction commits.
         * Why after? If the transaction fails (e.g., overpayment), we don't want
         * to announce a payment that never actually happened.
         *
         * The listener is queued, so the API response is still instant.
         */
        PaymentReceived::dispatch($payment);

        return $payment;
    }

    /**
     * Fetch paginated invoices for the authenticated user's school.
     */
    public function getForUser(User $authUser): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        // Eager load the student to prevent N+1 queries in the table
        $query = Invoice::with('student')->latest();

        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }
}