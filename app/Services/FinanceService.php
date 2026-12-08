<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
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

        // Security: Ensure student belongs to admin's school
        if ($authUser->role !== UserRole::SUPER_ADMIN && $student->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages(['student_id' => ['Student does not belong to your school.']]);
        }

        // Generate a unique invoice number (e.g., INV-2024-1234)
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
        // Security: Ensure invoice belongs to admin's school
        if ($authUser->role !== UserRole::SUPER_ADMIN && $invoice->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages(['invoice' => ['Invoice does not belong to your school.']]);
        }

        if ($invoice->status === InvoiceStatus::PAID) {
            throw ValidationException::withMessages(['invoice' => ['This invoice is already fully paid.']]);
        }

        return DB::transaction(function () use ($invoice, $data) {
            // 1. Record the payment
            $payment = $invoice->payments()->create([
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            // 2. Update the Invoice totals
            $newTotalPaid = $invoice->amount_paid + $data['amount'];

            // 3. Prevent overpayment
            if ($newTotalPaid > $invoice->total_amount) {
                throw ValidationException::withMessages(['amount' => ['Payment exceeds the remaining balance of the invoice.']]);
            }

            // 4. Determine the new status
            $newStatus = InvoiceStatus::PARTIAL;
            if ($newTotalPaid == $invoice->total_amount) {
                $newStatus = InvoiceStatus::PAID;
            }

            // 5. Save the Invoice
            $invoice->update([
                'amount_paid' => $newTotalPaid,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }
}