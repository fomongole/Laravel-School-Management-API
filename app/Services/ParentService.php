<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentService
{
    use EnsuresTenantAccess;

    /**
     * Create a parent account (and profile) for a school, optionally linking children.
     */
    public function create(array $data, User $authUser): User
    {
        $schoolId = $authUser->role === UserRole::SUPER_ADMIN
            ? (int) $data['school_id']
            : (int) $authUser->school_id;

        return DB::transaction(function () use ($data, $schoolId) {
            $parent = User::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // Hashed by the User model cast.
                'role' => UserRole::PARENT,
            ]);

            $parent->parentProfile()->create([
                'school_id' => $schoolId,
                'phone' => $data['phone'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'relationship' => $data['relationship'] ?? 'guardian',
            ]);

            if (! empty($data['student_ids'])) {
                $this->assertStudentsBelongToSchool($data['student_ids'], $schoolId);
                $parent->children()->syncWithoutDetaching($data['student_ids']);
            }

            return $parent->load(['parentProfile', 'children.studentProfile']);
        });
    }

    /**
     * Link an existing parent to existing student(s) in the same school.
     *
     * This is what makes absence notifications reachable end-to-end: once a parent is
     * linked through the pivot, `NotifyParentsOfAbsence` will notify them.
     */
    public function linkStudents(User $parent, array $studentIds, User $authUser): User
    {
        $this->ensureSameTenant($parent, $authUser);

        if ($parent->role !== UserRole::PARENT) {
            throw ValidationException::withMessages([
                'parent' => ['The selected user is not a parent.'],
            ]);
        }

        $this->assertStudentsBelongToSchool($studentIds, (int) $parent->school_id);

        $parent->children()->syncWithoutDetaching($studentIds);

        return $parent->load(['parentProfile', 'children.studentProfile']);
    }

    /**
     * Ensure every id is a student in the expected school; 404 otherwise so ids from
     * another tenant cannot be probed.
     *
     * @param  array<int, int|string>  $studentIds
     */
    private function assertStudentsBelongToSchool(array $studentIds, int $schoolId): void
    {
        $students = User::whereIn('id', $studentIds)->get();

        if ($students->count() !== count(array_unique($studentIds))) {
            abort(404);
        }

        foreach ($students as $student) {
            $this->ensureBelongsToSchool($student, $schoolId);

            if ($student->role !== UserRole::STUDENT) {
                throw ValidationException::withMessages([
                    'student_ids' => ["User {$student->id} is not a student."],
                ]);
            }
        }
    }
}
