<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    /**
     * Determine whether the user can view school campuses.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->can('tenants.view');
    }

    /**
     * Determine whether the user can view a school campus.
     */
    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin() && $user->can('tenants.view');
    }

    /**
     * Determine whether the user can create school campuses.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() && $user->can('tenants.create');
    }

    /**
     * Determine whether the user can update a school campus.
     */
    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin() && $user->can('tenants.update');
    }

    /**
     * Determine whether the user can delete a school campus.
     */
    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin() && $user->can('tenants.delete');
    }
}
