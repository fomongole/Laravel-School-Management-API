<?php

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

    public function rules(): array
    {
        return [
            'school_id' => [
                Rule::requiredIf($this->user()->role === UserRole::SUPER_ADMIN),
                'integer',
                'exists:schools,id'
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::defaults()],
            
            // Student Profile Data
            'admission_no' => ['required', 'string', 'max:50', 'unique:student_profiles,admission_no'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'guardian_name' => ['required', 'string', 'max:255'],
            'guardian_phone' => ['required', 'string', 'max:20'],
        ];
    }
}