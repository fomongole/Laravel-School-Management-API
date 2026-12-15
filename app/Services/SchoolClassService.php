<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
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

    /**
     * Classes offered in pickers: every class for a super-admin (narrowed to one school when
     * one is selected), otherwise only their own school's classes.
     *
     * @return Collection<int, SchoolClass>
     */
    public function getOptions(User $user, ?int $schoolId = null): Collection
    {
        $query = SchoolClass::with('schoolYear')->orderBy('name');

        if ($user->role === UserRole::SUPER_ADMIN) {
            $query->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId));
        } else {
            $query->where('school_id', $user->school_id);
        }

        return $query->get();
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

    /**
     * Resolve a class the acting user may manage, or hide it behind a 404.
     */
    public function find(SchoolClass $schoolClass, User $user): SchoolClass
    {
        $this->ensureSameTenant($schoolClass, $user);

        return $schoolClass->load('schoolYear');
    }

    /**
     * Update a class. Moving a class to another year is blocked once it has enrollments,
     * because the enrollments would then point at a class from a different year.
     */
    public function update(SchoolClass $schoolClass, array $data, User $user): SchoolClass
    {
        $this->find($schoolClass, $user);

        $schoolYearId = (int) ($data['school_year_id'] ?? $schoolClass->school_year_id);
        $schoolYear = SchoolYear::findOrFail($schoolYearId);
        $this->ensureSameTenant($schoolYear, $user);

        if ((int) $schoolYear->school_id !== (int) $schoolClass->school_id) {
            throw ValidationException::withMessages([
                'school_year_id' => ['The selected school year does not belong to the class\'s school.'],
            ]);
        }

        if ($schoolYearId !== (int) $schoolClass->school_year_id && $schoolClass->enrollments()->exists()) {
            throw ValidationException::withMessages([
                'school_year_id' => ['You cannot move a class that already has enrollments to another year.'],
            ]);
        }

        $schoolClass->update([
            'school_year_id' => $schoolYearId,
            'name' => $data['name'] ?? $schoolClass->name,
        ]);

        return $schoolClass->refresh()->load('schoolYear');
    }

    /**
     * Delete a class that has no enrollments or assessments.
     */
    public function delete(SchoolClass $schoolClass, User $user): void
    {
        $this->find($schoolClass, $user);

        if ($schoolClass->enrollments()->exists() || $schoolClass->assessments()->exists()) {
            throw ValidationException::withMessages([
                'school_class' => ['This class still has enrollments or assessments and cannot be deleted.'],
            ]);
        }

        $schoolClass->delete();
    }
}
