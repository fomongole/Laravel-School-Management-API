<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Shared multi-tenancy guard for service classes.
 *
 * Authorization failures for cross-tenant records intentionally return a 404 instead of a
 * 403/422. A 403 confirms that the record exists in another tenant, which leaks information;
 * a 404 makes other schools' records indistinguishable from missing ones. Super-admins bypass
 * the tenant check but are still subject to the domain rules (role, enrollment, dates...) that
 * each service enforces separately.
 */
trait EnsuresTenantAccess
{
    /**
     * Abort with a 404 when the model belongs to a different school than the acting user.
     *
     * @throws ModelNotFoundException
     */
    protected function ensureSameTenant(Model $model, User $authUser): void
    {
        if ($authUser->role === UserRole::SUPER_ADMIN) {
            return;
        }

        if ((int) $model->school_id !== (int) $authUser->school_id) {
            throw (new ModelNotFoundException)->setModel($model::class, [$model->getKey()]);
        }
    }

    /**
     * Abort with a 404 when the model does not belong to the given school.
     *
     * Used when the "tenant" is derived from another record (e.g. a class) rather than from
     * the acting user, so a super-admin is still constrained to the target school.
     *
     * @throws ModelNotFoundException
     */
    protected function ensureBelongsToSchool(Model $model, int $schoolId): void
    {
        if ((int) $model->school_id !== (int) $schoolId) {
            throw (new ModelNotFoundException)->setModel($model::class, [$model->getKey()]);
        }
    }
}
