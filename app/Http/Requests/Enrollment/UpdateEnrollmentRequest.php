<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', 'string', Rule::in(['active', 'completed', 'withdrawn'])],
            'enrolled_at' => ['sometimes', 'required', 'date'],
        ];
    }
}
