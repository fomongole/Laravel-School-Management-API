<?php

declare(strict_types=1);

namespace App\Http\Requests\Subject;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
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
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('subjects')->where(function ($query) {
                    $schoolId = $this->user()->role === UserRole::SUPER_ADMIN
                        ? $this->input('school_id')
                        : $this->user()->school_id;

                    return $query->where('school_id', $schoolId);
                }),
            ],
            'code' => ['nullable', 'string', 'max:20'],
        ];
    }
}
