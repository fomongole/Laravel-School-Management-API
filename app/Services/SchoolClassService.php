<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class SchoolClassService
{
    public function getForUser(User $user): LengthAwarePaginator
    {
        $query = SchoolClass::query()->latest();

        if ($user->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $user->school_id);
        }

        return $query->paginate(15);
    }

    public function create(array $data, User $user): SchoolClass
    {
        // 1. Resolve the school ID
        $schoolId = $user->role === UserRole::SUPER_ADMIN 
            ? $data['school_id'] 
            : $user->school_id;

        // 2. Security Check: Does the school year belong to this school?
        $yearBelongsToSchool = SchoolYear::where('id', $data['school_year_id'])
            ->where('school_id', $schoolId)
            ->exists();

        if (! $yearBelongsToSchool) {
            throw ValidationException::withMessages([
                'school_year_id' => ['The selected school year does not belong to the specified school.']
            ]);
        }

        // 3. Create the class
        return SchoolClass::create([
            'school_id' => $schoolId,
            'school_year_id' => $data['school_year_id'],
            'name' => $data['name'],
        ]);
    }
}