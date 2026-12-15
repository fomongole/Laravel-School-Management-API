<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\UserRole;
use App\Models\School;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

/**
 * Adds a school picker to the creation forms.
 *
 * Most screens are scoped to the authenticated user's school, but a super-admin creates
 * records on behalf of any school, so they have to name the target school explicitly.
 * Tenant users never see the picker and never send `school_id`; the services resolve the
 * school from the authenticated user instead.
 */
trait HasSchoolSelector
{
    /** School chosen by a super-admin when creating a record. */
    public $school_id = '';

    protected function isSuperAdmin(): bool
    {
        return auth()->user()?->role === UserRole::SUPER_ADMIN;
    }

    /**
     * Schools offered in the picker: every school for a super-admin, otherwise their own.
     *
     * @return Collection<int, School>
     */
    protected function availableSchools(): Collection
    {
        $query = School::query()->orderBy('name');

        if (! $this->isSuperAdmin()) {
            $query->whereKey(auth()->user()?->school_id);
        }

        return $query->get(['id', 'name']);
    }

    /**
     * Rules for the picker. Empty for tenant users, and the school is not editable while
     * editing because the services keep an existing record in its original school.
     *
     * @return array<string, mixed>
     */
    protected function schoolRules(bool $isEditing): array
    {
        if (! $this->isSuperAdmin() || $isEditing) {
            return [];
        }

        return [
            'school_id' => ['required', 'integer', Rule::exists('schools', 'id')],
        ];
    }

    /**
     * The school used for per-school uniqueness checks: the record's current school while
     * editing, the picked school while creating as a super-admin, otherwise the user's own.
     */
    protected function schoolIdForValidation(?int $existingSchoolId = null): ?int
    {
        if (! $this->isSuperAdmin()) {
            $schoolId = auth()->user()?->school_id;

            return $schoolId === null ? null : (int) $schoolId;
        }

        if ($existingSchoolId !== null) {
            return $existingSchoolId;
        }

        return $this->school_id !== '' ? (int) $this->school_id : null;
    }
}
