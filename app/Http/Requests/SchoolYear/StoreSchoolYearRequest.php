<?php

declare(strict_types=1);

namespace App\Http\Requests\SchoolYear;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only Admins and Super Admins can create a school year
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            // Super Admins MUST provide a school_id. School Admins do not.
            'school_id' => [
                Rule::requiredIf($this->user()->role === UserRole::SUPER_ADMIN),
                'integer',
                'exists:schools,id',
            ],
            'name' => [
                'required', 'string', 'max:255',
                // Ensure the name is unique per school
                Rule::unique('school_years')->where(function ($query) {
                    $schoolId = $this->user()->role === UserRole::SUPER_ADMIN
                        ? $this->input('school_id')
                        : $this->user()->school_id;

                    return $query->where('school_id', $schoolId);
                }),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
        ];
    }
}
