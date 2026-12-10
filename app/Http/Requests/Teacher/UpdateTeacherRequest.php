<?php

declare(strict_types=1);

namespace App\Http\Requests\Teacher;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        /** @var User|null $teacher */
        $teacher = $this->route('teacher');

        // Employee numbers are unique per school; use the teacher's school, not the payload.
        $schoolId = $teacher?->school_id;
        $profileId = $teacher?->teacherProfile?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($teacher?->id),
            ],
            'password' => ['sometimes', 'nullable', Password::defaults()],
            'employee_no' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('teacher_profiles', 'employee_no')
                    ->where('school_id', $schoolId)
                    ->ignore($profileId),
            ],
            'hire_date' => ['sometimes', 'nullable', 'date'],
            'qualification' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
