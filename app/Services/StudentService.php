<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SequenceType;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentService
{
    use EnsuresTenantAccess;

    public function __construct(private NumberGenerator $numbers) {}

    public function create(array $data, User $authUser): User
    {
        return DB::transaction(function () use ($data, $authUser) {
            $schoolId = (int) ($authUser->role === UserRole::SUPER_ADMIN
                ? $data['school_id']
                : $authUser->school_id);

            // A student is always onboarded with a parent from the same school. Resolve it
            // first so an invalid link fails before anything is written.
            $parent = $this->findParentInSchool($data['parent_id'] ?? null, $schoolId);

            // 1. Create the User (auth identity). Password is hashed by the User model cast.
            $user = User::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::STUDENT,
            ]);

            // 2. Create the Student Profile (domain data) in the same transaction so we never
            // end up with a user without its profile. The admission number is issued by the
            // school's own sequence, never taken from the request.
            $user->studentProfile()->create([
                'school_id' => $schoolId,
                'admission_no' => $this->numbers->next($schoolId, SequenceType::ADMISSION_NO),
                'date_of_birth' => $data['date_of_birth'],
            ]);

            // 3. Link the parent through the pivot; the guardian contact is the parent's,
            // so there is no second copy of it on the student profile.
            $user->parents()->sync([$parent->id]);

            return $user->load(['studentProfile', 'parents.parentProfile']);
        });
    }

    /**
     * Fetch paginated students for the authenticated user's school.
     */
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        // Eager load the profile and parent: the table renders admission/guardian columns.
        $query = User::with(['studentProfile', 'parents.parentProfile'])
            ->where('role', UserRole::STUDENT)
            ->latest();

        // Multi-tenancy check
        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

    /**
     * Resolve a student that the acting user is allowed to see, or hide it behind a 404.
     */
    public function find(User $student, User $authUser): User
    {
        $this->ensureSameTenant($student, $authUser);

        if ($student->role !== UserRole::STUDENT) {
            throw (new ModelNotFoundException)->setModel(User::class, [$student->getKey()]);
        }

        return $student->load(['studentProfile', 'parents.parentProfile']);
    }

    /**
     * Update an existing student.
     *
     * Only the supplied fields are touched, so PATCH requests (and the UI's optional
     * "leave blank to keep" password field) never wipe data that was not sent.
     */
    public function update(User $student, array $data, User $authUser): User
    {
        $this->find($student, $authUser);

        return DB::transaction(function () use ($student, $data) {
            $userData = [];

            foreach (['name', 'email'] as $field) {
                if (array_key_exists($field, $data)) {
                    $userData[$field] = $data[$field];
                }
            }

            // Only touch the password when a new one is supplied (hashed by the model cast).
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            if ($userData !== []) {
                $student->update($userData);
            }

            $profileData = [];

            // The admission number is issued by the system and stays fixed for the student.
            if (array_key_exists('date_of_birth', $data)) {
                $profileData['date_of_birth'] = $data['date_of_birth'];
            }

            if ($profileData !== [] && $student->studentProfile) {
                $student->studentProfile->update($profileData);
            }

            // A supplied parent replaces the current link. Omitting it leaves the link alone,
            // so a partial PATCH never unlinks a student by accident. Re-sending the parent
            // the student already has is a no-op, which keeps any extra guardians linked
            // from the parent page intact.
            if (array_key_exists('parent_id', $data)) {
                $parent = $this->findParentInSchool($data['parent_id'], (int) $student->school_id);

                if (! $student->parents()->whereKey($parent->id)->exists()) {
                    $student->parents()->sync([$parent->id]);
                }
            }

            return $student->load(['studentProfile', 'parents.parentProfile']);
        });
    }

    /**
     * A student may only be linked to a parent of their own school, and the linked user
     * must actually be a parent. Invalid ids fail with a field error rather than a 404 so
     * the form can explain the problem without revealing whether the id exists.
     */
    private function findParentInSchool(mixed $parentId, int $schoolId): User
    {
        $parent = User::query()
            ->whereKey($parentId)
            ->where('role', UserRole::PARENT)
            ->where('school_id', $schoolId)
            ->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent_id' => ['Select a parent from the same school as the student.'],
            ]);
        }

        return $parent;
    }

    /**
     * Delete a student (cascades to profile, enrollments, attendance, marks, invoices and
     * payments via the foreign keys). Consider soft deletes if records must be retained.
     */
    public function delete(User $student, User $authUser): void
    {
        $this->find($student, $authUser);

        $student->delete();
    }
}
