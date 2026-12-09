<?php

declare(strict_types=1);

namespace App\Http\Requests\SchoolClass;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolClassRequest extends FormRequest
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
                'exists:schools,id',
            ],
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'name' => [
                'required', 'string', 'max:255',
                // Ensure the class name is unique within the school year
                Rule::unique('school_classes')->where(function ($query) {
                    return $query->where('school_year_id', $this->input('school_year_id'));
                }),
            ],
        ];
    }
}
