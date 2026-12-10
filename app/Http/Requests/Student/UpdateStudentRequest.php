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

    public function rules(): array
    {
        /** @var User|null $student */
        $student = $this->route('student');

        // Uniqueness is scoped to the student's own school, not the actor's payload.
        $schoolId = $student?->school_id;
        $profileId = $student?->studentProfile?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($student?->id),
            ],
            'password' => ['sometimes', 'nullable', Password::defaults()],

            // Student Profile Data
            'admission_no' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('student_profiles', 'admission_no')
                    ->where('school_id', $schoolId)
                    ->ignore($profileId),
            ],
            'date_of_birth' => ['sometimes', 'required', 'date', 'before:today'],
            'guardian_name' => ['sometimes', 'required', 'string', 'max:255'],
            'guardian_phone' => ['sometimes', 'required', 'string', 'max:20'],
        ];
    }
}
