<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentService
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
                'password' => $data['password'],
                'role' => UserRole::STUDENT,
            ]);

            // 2. Create the Student Profile
            $user->studentProfile()->create([
                'school_id' => $schoolId,
                'admission_no' => $data['admission_no'],
                'date_of_birth' => $data['date_of_birth'],
                'guardian_name' => $data['guardian_name'],
                'guardian_phone' => $data['guardian_phone'],
            ]);

            return $user->load('studentProfile');
        });
    }

        /**
     * Fetch paginated students for the authenticated user's school.
     */
    public function getForUser(User $authUser): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = User::where('role', UserRole::STUDENT)->latest();

        // Multi-tenancy check
        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

        /**
     * Update an existing student.
     */
    public function update(User $student, array $data, User $authUser): User
    {
        if ($authUser->role !== UserRole::SUPER_ADMIN && $student->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages(['student' => ['Unauthorized.']]);
        }

        return DB::transaction(function () use ($student, $data) {
            $student->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            if ($student->studentProfile) {
                $student->studentProfile->update([
                    'admission_no' => $data['admission_no'],
                    'date_of_birth' => $data['date_of_birth'],
                    'guardian_name' => $data['guardian_name'],
                    'guardian_phone' => $data['guardian_phone'],
                ]);
            }

            return $student;
        });
    }

    /**
     * Delete a student (cascades to profile & enrollments).
     */
    public function delete(User $student, User $authUser): void
    {
        if ($authUser->role !== UserRole::SUPER_ADMIN && $student->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages(['student' => ['Unauthorized.']]);
        }
        
        $student->delete();
    }
}