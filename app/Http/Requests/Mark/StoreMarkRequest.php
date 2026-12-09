<?php

declare(strict_types=1);

namespace App\Http\Requests\Mark;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreMarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER]);
    }

    public function rules(): array
    {
        return [
            'assessment_id' => ['required', 'integer', 'exists:assessments,id'],
            'marks' => ['required', 'array', 'min:1'],
            // Existence only here; ownership/enrollment is enforced in the service (tenant boundary).
            'marks.*.student_id' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'marks.*.score' => ['required', 'numeric', 'min:0'],
        ];
    }
}
