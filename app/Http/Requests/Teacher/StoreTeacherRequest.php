<?php

declare(strict_types=1);

namespace App\Http\Requests\Teacher;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        // Employee numbers are unique per school, so the uniqueness rule must be scoped.
        $schoolId = $this->user()->role === UserRole::SUPER_ADMIN
            ? $this->input('school_id')
            : $this->user()->school_id;

        return [
            'school_id' => [
                Rule::requiredIf($this->user()->role === UserRole::SUPER_ADMIN),
                'integer',
                'exists:schools,id',
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::defaults()],
            'employee_no' => [
                'required', 'string', 'max:50',
                Rule::unique('teacher_profiles', 'employee_no')->where('school_id', $schoolId),
            ],
            'hire_date' => ['nullable', 'date'],
            'qualification' => ['nullable', 'string', 'max:255'],
        ];
    }
}
