<?php

declare(strict_types=1);

namespace App\Http\Requests\Student;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    /**
     * The admission number is system-generated and immutable, so it cannot be patched.
     */
    public function rules(): array
    {
        /** @var User|null $student */
        $student = $this->route('student');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($student?->id),
            ],
            'password' => ['sometimes', 'nullable', Password::defaults()],

            // Student Profile Data
            'date_of_birth' => ['sometimes', 'required', 'date', 'before:today'],

            // Supplying a parent re-links the student; omitting it leaves the link untouched.
            // The service checks the parent belongs to the student's school.
            'parent_id' => ['sometimes', 'required', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['parent_id' => 'parent'];
    }
}
