<?php

declare(strict_types=1);

namespace App\Http\Requests\Subject;

use App\Enums\UserRole;
use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        /** @var Subject|null $subject */
        $subject = $this->route('subject');

        return [
            'name' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('subjects')
                    ->where('school_id', $subject?->school_id)
                    ->ignore($subject?->id),
            ],
            'code' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];
    }
}
