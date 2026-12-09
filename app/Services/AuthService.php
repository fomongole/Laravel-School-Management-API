<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Register a new user and issue a token.
     */
    public function register(array $data): array
    {
        // Defense in depth: even if validation is bypassed, never allow a privileged role
        // to be created through public registration.
        $role = UserRole::from($data['role']);
        if (in_array($role, [UserRole::ADMIN, UserRole::SUPER_ADMIN], true)) {
            throw ValidationException::withMessages([
                'role' => ['This role cannot be self-registered.'],
            ]);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // The Model automatically hashes this via the 'hashed' cast
            'role' => $role,
            // Assigned server-side (not from the request): a self-registered user is not
            // trusted to pick a tenant. An admin assigns the school afterwards.
            'school_id' => null,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Authenticate a user and issue a token.
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            // Throwing this exception automatically returns a 422 JSON response in Laravel
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Optional but good practice: Revoke previous tokens if you only want 1 active session
        // $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Revoke the current token.
     */
    public function logout(User $user): void
    {
        // Deletes the token used to make the current request
        $user->currentAccessToken()->delete();
    }
}
