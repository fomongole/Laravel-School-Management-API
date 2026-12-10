<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class UnlinkParentStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ];
    }
}
