<?php
namespace App\Http\Requests\Finance;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool { return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]); }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'string', 'in:cash,bank_transfer,mpesa,cheque'],
            'reference' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
        ];
    }
}