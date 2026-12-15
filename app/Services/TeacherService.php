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

class TeacherService
{
    use EnsuresTenantAccess;

    public function __construct(private NumberGenerator $numbers) {}

    public function create(array $data, User $authUser): User
    {
        return DB::transaction(function () use ($data, $authUser) {
            $schoolId = $authUser->role === UserRole::SUPER_ADMIN
                ? $data['school_id']
                : $authUser->school_id;

            // 1. Create the User (auth identity). Password is hashed by the model cast.
            $user = User::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::TEACHER,
            ]);

            // 2. Create the Teacher Profile in the same transaction. The employee number is
            // issued by the school's own sequence, never taken from the request. Optional
            // fields arrive as empty strings from HTML forms, which MySQL rejects for dates,
            // so they are stored as null.
            $user->teacherProfile()->create([
                'school_id' => $schoolId,
                'employee_no' => $this->numbers->next((int) $schoolId, SequenceType::EMPLOYEE_NO),
                'hire_date' => $this->blankToNull($data['hire_date'] ?? null),
                'qualification' => $this->blankToNull($data['qualification'] ?? null),
            ]);

            return $user->load('teacherProfile');
        });
    }

    /**
     * Fetch paginated teachers for the authenticated user's school.
     */
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        $query = User::with('teacherProfile')
            ->where('role', UserRole::TEACHER)
            ->latest();

        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

    /**
     * Resolve a teacher the acting user may manage, or hide it behind a 404.
     */
    public function find(User $teacher, User $authUser): User
    {
        $this->ensureSameTenant($teacher, $authUser);

        if ($teacher->role !== UserRole::TEACHER) {
            throw (new ModelNotFoundException)->setModel(User::class, [$teacher->getKey()]);
        }

        return $teacher->load('teacherProfile');
    }

    /**
     * Update a teacher. Only supplied fields are changed; the password is optional.
     */
    public function update(User $teacher, array $data, User $authUser): User
    {
        $this->find($teacher, $authUser);

        return DB::transaction(function () use ($teacher, $data) {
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
                $teacher->update($userData);
            }

            $profileData = [];

            // The employee number is issued by the system and stays fixed for the teacher.
            foreach (['hire_date', 'qualification'] as $field) {
                if (array_key_exists($field, $data)) {
                    $profileData[$field] = $this->blankToNull($data[$field]);
                }
            }

            if ($profileData !== [] && $teacher->teacherProfile) {
                $teacher->teacherProfile->update($profileData);
            }

            return $teacher->load('teacherProfile');
        });
    }

    /**
     * Treat an untouched form field as "no value". MySQL rejects '' for date columns and
     * an empty string is not the same thing as "not provided" for nullable data.
     */
    private function blankToNull(mixed $value): mixed
    {
        return $value === '' || $value === null ? null : $value;
    }

    /**
     * Delete a teacher. The profile is removed by the foreign-key cascade.
     */
    public function delete(User $teacher, User $authUser): void
    {
        $this->find($teacher, $authUser);

        $teacher->delete();
    }
}
