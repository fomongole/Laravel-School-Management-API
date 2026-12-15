<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
     * Fetch paginated parents for the authenticated user's school.
     */
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        $query = User::with(['parentProfile', 'children.studentProfile'])
            ->where('role', UserRole::PARENT)
            ->latest();

        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

    /**
     * Parents offered in pickers: every parent for a super-admin (narrowed to the school
     * they are creating for, when one is selected), otherwise only their own school's.
     *
     * @return Collection<int, User>
     */
    public function getOptions(User $authUser, ?int $schoolId = null): Collection
    {
        $query = User::query()->with('parentProfile')->where('role', UserRole::PARENT)->orderBy('name');

        if ($authUser->role === UserRole::SUPER_ADMIN) {
            $query->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId));
        } else {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->get();
    }

    /**
     * Resolve a parent the acting user may manage, or hide it behind a 404.
     */
    public function find(User $parent, User $authUser): User
    {
        $this->ensureSameTenant($parent, $authUser);

        if ($parent->role !== UserRole::PARENT) {
            throw (new ModelNotFoundException)->setModel(User::class, [$parent->getKey()]);
        }

        return $parent->load(['parentProfile', 'children.studentProfile']);
    }

    /**
     * Update a parent and, when `student_ids` is present, replace the linked children.
     */
    public function update(User $parent, array $data, User $authUser): User
    {
        $this->find($parent, $authUser);

        return DB::transaction(function () use ($parent, $data) {
            $userData = [];

            foreach (['name', 'email'] as $field) {
                if (array_key_exists($field, $data)) {
                    $userData[$field] = $data[$field];
                }
            }

            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            if ($userData !== []) {
                $parent->update($userData);
            }

            $profileData = [];

            foreach (['phone', 'occupation', 'relationship'] as $field) {
                if (array_key_exists($field, $data)) {
                    $profileData[$field] = $data[$field];
                }
            }

            if ($profileData !== [] && $parent->parentProfile) {
                $parent->parentProfile->update($profileData);
            }

            if (array_key_exists('student_ids', $data)) {
                $studentIds = $data['student_ids'] ?? [];
                $this->assertStudentsBelongToSchool($studentIds, (int) $parent->school_id);
                $parent->children()->sync($studentIds);
            }

            return $parent->load(['parentProfile', 'children.studentProfile']);
        });
    }

    /**
     * Unlink one or more children from a parent (the students themselves are untouched).
     */
    public function unlinkStudents(User $parent, array $studentIds, User $authUser): User
    {
        $this->find($parent, $authUser);

        $parent->children()->detach($studentIds);

        return $parent->load(['parentProfile', 'children.studentProfile']);
    }

    /**
     * Delete a parent account. Pivot links are removed by the foreign-key cascade.
     */
    public function delete(User $parent, User $authUser): void
    {
        $this->find($parent, $authUser);

        $parent->delete();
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
