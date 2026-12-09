<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            // Bound to the decimal(10,2) column to avoid DB overflow.
            'total_amount' => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'due_date' => ['required', 'date', 'after:today'],
        ];
    }
}
