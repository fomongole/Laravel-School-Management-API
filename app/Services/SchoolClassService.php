<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class SchoolClassService
{
    use EnsuresTenantAccess;

    public function getForUser(User $user): LengthAwarePaginator
    {
        // Eager load the year: the admin table renders `$class->schoolYear->name`.
        $query = SchoolClass::with('schoolYear')->latest();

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

        // 2. Security Check: the year must belong to the target school. For staff a
        // cross-tenant year is hidden behind a 404; super-admins get a validation error
        // because they legitimately name the target school in the payload.
        $schoolYear = SchoolYear::findOrFail($data['school_year_id']);
        $this->ensureSameTenant($schoolYear, $user);

        if ((int) $schoolYear->school_id !== (int) $schoolId) {
            throw ValidationException::withMessages([
                'school_year_id' => ['The selected school year does not belong to the specified school.'],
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
