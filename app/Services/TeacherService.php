<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TeacherService
{
    public function create(array $data, User $authUser): User
    {
        return DB::transaction(function () use ($data, $authUser) {
            $schoolId = $authUser->role === UserRole::SUPER_ADMIN
                ? $data['school_id']
                : $authUser->school_id;

            // 1. Create the User
            $user = User::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // Automatically hashed via Model cast
                'role' => UserRole::TEACHER,
            ]);

            // 2. Create the Teacher Profile
            $user->teacherProfile()->create([
                'school_id' => $schoolId,
                'employee_no' => $data['employee_no'],
                'hire_date' => $data['hire_date'] ?? null,
                'qualification' => $data['qualification'] ?? null,
            ]);

            return $user->load('teacherProfile'); // Eager load profile for the resource
        });
    }
}
