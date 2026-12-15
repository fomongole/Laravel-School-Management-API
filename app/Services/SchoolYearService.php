<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolYearService
{
    use EnsuresTenantAccess;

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

    /**
     * Academic years offered in pickers: every year for a super-admin (narrowed to the school
     * they are creating for, when one is selected), otherwise only their own school's years.
     *
     * @return Collection<int, SchoolYear>
     */
    public function getOptions(User $user, ?int $schoolId = null): Collection
    {
        $query = SchoolYear::query()->orderByDesc('start_date');

        if ($user->role === UserRole::SUPER_ADMIN) {
            $query->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId));
        } else {
            $query->where('school_id', $user->school_id);
        }

        return $query->get(['id', 'name']);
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

    /**
     * Resolve a school year the acting user may manage, or hide it behind a 404.
     */
    public function find(SchoolYear $schoolYear, User $user): SchoolYear
    {
        $this->ensureSameTenant($schoolYear, $user);

        return $schoolYear;
    }

    /**
     * Update a school year. Only supplied fields are changed.
     */
    public function update(SchoolYear $schoolYear, array $data, User $user): SchoolYear
    {
        $this->find($schoolYear, $user);

        $startDate = Carbon::parse($data['start_date'] ?? $schoolYear->start_date);
        $endDate = Carbon::parse($data['end_date'] ?? $schoolYear->end_date);

        if ($endDate->lessThanOrEqualTo($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => ['The end date must be after the start date.'],
            ]);
        }

        return DB::transaction(function () use ($schoolYear, $data) {
            $isActive = $data['is_active'] ?? $schoolYear->is_active;

            // Only one active year per school.
            if ($isActive) {
                SchoolYear::where('school_id', $schoolYear->school_id)
                    ->whereKeyNot($schoolYear->id)
                    ->update(['is_active' => false]);
            }

            $schoolYear->update([
                'name' => $data['name'] ?? $schoolYear->name,
                'start_date' => $data['start_date'] ?? $schoolYear->start_date,
                'end_date' => $data['end_date'] ?? $schoolYear->end_date,
                'is_active' => $isActive,
            ]);

            return $schoolYear->refresh();
        });
    }

    /**
     * Delete a school year, but only when it has no classes or enrollments.
     *
     * Deleting a populated year would cascade through classes, enrollments and assessments,
     * so it is rejected with a friendly 422 instead.
     */
    public function delete(SchoolYear $schoolYear, User $user): void
    {
        $this->find($schoolYear, $user);

        if ($schoolYear->schoolClasses()->exists() || $schoolYear->enrollments()->exists()) {
            throw ValidationException::withMessages([
                'school_year' => ['This school year still has classes or enrollments and cannot be deleted.'],
            ]);
        }

        $schoolYear->delete();
    }
}
