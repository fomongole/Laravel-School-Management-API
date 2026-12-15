<?php

declare(strict_types=1);

namespace App\Http\Requests\Student;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    /**
     * The admission number is issued by the school's own sequence when the student is
     * created, so it is deliberately not accepted from the request.
     */
    public function rules(): array
    {
        return [
            'school_id' => [
                Rule::requiredIf($this->user()->role === UserRole::SUPER_ADMIN),
                'integer',
                'exists:schools,id',
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::defaults()],

            // Student Profile Data
            'date_of_birth' => ['required', 'date', 'before:today'],

            // A student is always onboarded with a parent of the same school. The service
            // checks that the id belongs to a parent of that school, so a cross-tenant id
            // gets the same message as any other invalid parent.
            'parent_id' => ['required', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['parent_id' => 'parent'];
    }
}
