<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        // Parents are always created inside a school. Super-admins must name it explicitly.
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
            'phone' => ['nullable', 'string', 'max:20'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'relationship' => ['nullable', 'string', 'max:50'],

            // Optional: attach the new parent to existing student(s) immediately.
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('school_id', $schoolId),
            ],
        ];
    }
}
