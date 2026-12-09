<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SchoolYearService
{
    /**
     * Get school years based on the user's role.
     */
    public function getForUser(User $user): LengthAwarePaginator
    {
        $query = SchoolYear::query()->latest(); // Order by newest first

        // Multi-tenancy check: If not Super Admin, restrict to their school
        if ($user->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $user->school_id);
        }

        return $query->paginate(15);
    }

    public function create(array $data, User $user): SchoolYear
    {
        return DB::transaction(function () use ($data, $user) {
            // 1. Determine the School ID based on the user's role
            $schoolId = $user->role === UserRole::SUPER_ADMIN
                ? $data['school_id']
                : $user->school_id;

            // 2. If this year is set to active, deactivate all others for this school
            if (! empty($data['is_active']) && $data['is_active'] === true) {
                SchoolYear::where('school_id', $schoolId)
                    ->update(['is_active' => false]);
            }

            // 3. Create the record
            return SchoolYear::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $data['is_active'] ?? false,
            ]);
        });
    }
}
