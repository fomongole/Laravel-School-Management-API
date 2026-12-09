<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            // Upper bound mirrors the invoice column to prevent overflow attempts.
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'method' => ['required', 'string', 'in:cash,bank_transfer,mpesa,cheque'],
            'reference' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
        ];
    }
}
