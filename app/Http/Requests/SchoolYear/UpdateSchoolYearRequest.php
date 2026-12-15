<?php

declare(strict_types=1);

namespace App\Http\Requests\SchoolYear;

use App\Enums\UserRole;
use App\Models\SchoolYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    /**
     * Accept "20252026", "2025-2026" or "2025 / 2026" and store the canonical label.
     * Values without any digits are left alone so validation can reject them clearly.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name) && preg_match('/\d/', $name) === 1) {
            $this->merge(['name' => SchoolYear::normalizeName($name)]);
        }
    }

    public function rules(): array
    {
        /** @var SchoolYear|null $schoolYear */
        $schoolYear = $this->route('school_year');

        return [
            'name' => [
                'sometimes', 'required', 'string', 'regex:'.SchoolYear::NAME_PATTERN,
                Rule::unique('school_years')
                    ->where('school_id', $schoolYear?->school_id)
                    ->ignore($schoolYear?->id),
            ],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
