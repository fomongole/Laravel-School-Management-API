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

    public function rules(): array
    {
        /** @var SchoolYear|null $schoolYear */
        $schoolYear = $this->route('school_year');

        return [
            'name' => [
                'sometimes', 'required', 'string', 'max:255',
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
