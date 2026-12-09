<?php

declare(strict_types=1);

namespace App\Http\Requests\Assessment;

use App\Enums\AssessmentType;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER]);
    }

    public function rules(): array
    {
        return [
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(AssessmentType::values())],
            'max_score' => ['required', 'numeric', 'min:1', 'max:999.99'],
            'date' => ['required', 'date'],
        ];
    }
}
