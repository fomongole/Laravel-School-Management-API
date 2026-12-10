<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'invoice_no' => $this->invoice_no,
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'admission_no' => $this->student->studentProfile?->admission_no,
            ]),
            'school_year_id' => $this->school_year_id,
            'total_amount' => $this->total_amount,
            'amount_paid' => $this->amount_paid,
            // Computed with bcmath so decimal cents never drift through float arithmetic.
            'balance' => bcsub((string) $this->total_amount, (string) $this->amount_paid, 2),
            'status' => $this->status->value,
            'due_date' => $this->due_date->format('Y-m-d'),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
