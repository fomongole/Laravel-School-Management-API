<?php

declare(strict_types=1);

namespace App\Http\Requests\Assessment;

use App\Enums\AssessmentType;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER]);
    }

    public function rules(): array
    {
        return [
            'school_class_id' => ['sometimes', 'required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['sometimes', 'required', 'integer', 'exists:subjects,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', Rule::in(AssessmentType::values())],
            'max_score' => ['sometimes', 'required', 'numeric', 'min:1', 'max:999.99'],
            'date' => ['sometimes', 'required', 'date'],
        ];
    }
}
