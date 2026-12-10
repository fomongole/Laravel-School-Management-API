<?php

declare(strict_types=1);

namespace App\Http\Requests\SchoolClass;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        /** @var SchoolClass|null $schoolClass */
        $schoolClass = $this->route('school_class');
        $schoolYearId = $this->input('school_year_id', $schoolClass?->school_year_id);

        return [
            'school_year_id' => ['sometimes', 'required', 'integer', 'exists:school_years,id'],
            'name' => [
                'sometimes', 'required', 'string', 'max:255',
                // A class name is unique within its school year.
                Rule::unique('school_classes')
                    ->where('school_year_id', $schoolYearId)
                    ->ignore($schoolClass?->id),
            ],
        ];
    }
}
