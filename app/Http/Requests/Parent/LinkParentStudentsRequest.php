<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class LinkParentStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN]);
    }

    public function rules(): array
    {
        return [
            'student_ids' => ['required', 'array', 'min:1'],
            // Existence only; same-school ownership and the student role are checked in the
            // service so cross-tenant ids return a 404 instead of leaking existence.
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ];
    }
}
