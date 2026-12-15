<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Subject;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class SubjectService
{
    use EnsuresTenantAccess;

    public function getForUser(User $user): LengthAwarePaginator
    {
        $query = Subject::query()->latest();

        if ($user->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $user->school_id);
        }

        return $query->paginate(15);
    }

    /**
     * Subjects offered in pickers: every subject for a super-admin (narrowed to one school
     * when one is selected), otherwise only their own school's subjects.
     *
     * @return Collection<int, Subject>
     */
    public function getOptions(User $user, ?int $schoolId = null): Collection
    {
        $query = Subject::query()->orderBy('name');

        if ($user->role === UserRole::SUPER_ADMIN) {
            $query->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId));
        } else {
            $query->where('school_id', $user->school_id);
        }

        return $query->get();
    }

    public function create(array $data, User $user): Subject
    {
        $schoolId = $user->role === UserRole::SUPER_ADMIN
            ? $data['school_id']
            : $user->school_id;

        return Subject::create([
            'school_id' => $schoolId,
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
        ]);
    }

    /**
     * Resolve a subject the acting user may manage, or hide it behind a 404.
     */
    public function find(Subject $subject, User $user): Subject
    {
        $this->ensureSameTenant($subject, $user);

        return $subject;
    }

    /**
     * Update a subject. Only supplied fields are changed.
     */
    public function update(Subject $subject, array $data, User $user): Subject
    {
        $this->find($subject, $user);

        $subject->update([
            'name' => $data['name'] ?? $subject->name,
            'code' => array_key_exists('code', $data) ? $data['code'] : $subject->code,
        ]);

        return $subject->refresh();
    }

    /**
     * Delete a subject that is not referenced by any assessment.
     *
     * Deleting a used subject would cascade through assessments and marks, so it is
     * rejected with a 422 instead.
     */
    public function delete(Subject $subject, User $user): void
    {
        $this->find($subject, $user);

        if ($subject->assessments()->exists()) {
            throw ValidationException::withMessages([
                'subject' => ['This subject is used by assessments and cannot be deleted.'],
            ]);
        }

        $subject->delete();
    }
}
