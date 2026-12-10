<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        /** @var User|null $parent */
        $parent = $this->route('parent');
        $schoolId = $parent?->school_id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($parent?->id),
            ],
            'password' => ['sometimes', 'nullable', Password::defaults()],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'occupation' => ['sometimes', 'nullable', 'string', 'max:255'],
            'relationship' => ['sometimes', 'nullable', 'string', 'max:50'],

            // When present, replaces the parent's linked children.
            'student_ids' => ['sometimes', 'nullable', 'array'],
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('school_id', $schoolId),
            ],
        ];
    }
}
