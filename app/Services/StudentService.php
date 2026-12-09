<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StudentService
{
    use EnsuresTenantAccess;

    public function create(array $data, User $authUser): User
    {
        return DB::transaction(function () use ($data, $authUser) {
            $schoolId = $authUser->role === UserRole::SUPER_ADMIN
                ? $data['school_id']
                : $authUser->school_id;

            // 1. Create the User (auth identity). Password is hashed by the User model cast.
            $user = User::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::STUDENT,
            ]);

            // 2. Create the Student Profile (domain data) in the same transaction so we never
            // end up with a user without its profile.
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
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        // Eager load the profile: the student table renders admission/guardian columns.
        $query = User::with('studentProfile')->where('role', UserRole::STUDENT)->latest();

        // Multi-tenancy check
        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

    /**
     * Update an existing student.
     *
     * The password is only changed when explicitly provided, so the UI can offer an
     * optional "leave blank to keep" field without wiping credentials.
     */
    public function update(User $student, array $data, User $authUser): User
    {
        $this->ensureSameTenant($student, $authUser);

        return DB::transaction(function () use ($student, $data) {
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            // Only touch the password when a new one is supplied (hashed by the model cast).
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            $student->update($userData);

            if ($student->studentProfile) {
                $student->studentProfile->update([
                    'admission_no' => $data['admission_no'],
                    'date_of_birth' => $data['date_of_birth'],
                    'guardian_name' => $data['guardian_name'],
                    'guardian_phone' => $data['guardian_phone'],
                ]);
            }

            return $student->load('studentProfile');
        });
    }

    /**
     * Delete a student (cascades to profile, enrollments, attendance, marks, invoices and
     * payments via the foreign keys). Consider soft deletes if records must be retained.
     */
    public function delete(User $student, User $authUser): void
    {
        $this->ensureSameTenant($student, $authUser);

        $student->delete();
    }
}
