<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SubjectService
{
    public function getForUser(User $user): LengthAwarePaginator
    {
        $query = Subject::query()->latest();

        if ($user->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $user->school_id);
        }

        return $query->paginate(15);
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
}
