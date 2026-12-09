<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Anyone can register
    }

    public function rules(): array
    {
        /**
         * Public registration is intentionally restricted.
         * Privileged roles (admin/super_admin) must never be self-assigned from a public
         * endpoint; they are provisioned by trusted operators/seeders.
         */
        $allowedRoles = [UserRole::STUDENT->value, UserRole::PARENT->value, UserRole::TEACHER->value];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', 'in:'.implode(',', $allowedRoles)],
            // Deliberately no `school_id`: self-registrations are not trusted to choose a
            // tenant. An admin later provisions/assigns the school.
        ];
    }
}
