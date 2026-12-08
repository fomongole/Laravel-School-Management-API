<?php
namespace App\Http\Requests\Finance;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool { return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]); }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'due_date' => ['required', 'date', 'after:today'],
        ];
    }
}