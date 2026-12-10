<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Enums\UserRole;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Role guard for controller actions that do not use a FormRequest.
 *
 * Read actions are generally open to school staff, while destructive and money-moving
 * actions are restricted to administrators. The tenant boundary is still enforced later
 * by the services, so a role check alone never replaces `EnsuresTenantAccess`.
 */
trait AuthorizesRoles
{
    /**
     * Abort with a 403 unless the authenticated user has one of the given roles.
     *
     * @throws AuthorizationException
     */
    protected function authorizeRole(UserRole ...$roles): void
    {
        $role = request()->user()?->role;

        if (! $role instanceof UserRole || ! in_array($role, $roles, true)) {
            abort(403, 'You are not allowed to perform this action.');
        }
    }
}
