<?php

declare(strict_types=1);

namespace App\Http\Requests\Enrollment;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'enrolled_at' => ['nullable', 'date'],
        ];
    }
}
