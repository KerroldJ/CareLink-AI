<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the actor can view the user management directory.
     */
    public function viewAny(User $actor): bool
    {
        if (! $actor->can('users.view')) {
            return false;
        }

        return $actor->isAdmin() || $actor->tenant_id !== null;
    }

    /**
     * Determine whether the actor can view the target user.
     */
    public function view(User $actor, User $target): bool
    {
        if (! $actor->can('users.view')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->tenant_id !== null && $target->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can create users.
     */
    public function create(User $actor): bool
    {
        if (! $actor->can('users.create')) {
            return false;
        }

        return $actor->isAdmin() || $actor->tenant_id !== null;
    }

    /**
     * Determine whether the actor can update the target user.
     */
    public function update(User $actor, User $target): bool
    {
        if (! $actor->can('users.update')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->tenant_id === null || $target->tenant_id !== $actor->tenant_id) {
            return false;
        }

        if ($actor->isPrincipal()) {
            return ! $target->isAdmin() && ! $target->isPrincipal();
        }

        if ($actor->isRegistrar()) {
            return $target->isAdviser() || $target->isStudent();
        }

        return false;
    }

    /**
     * Determine whether the actor can delete the target user.
     */
    public function delete(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }

        if (! $actor->can('users.delete')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->tenant_id === null || $target->tenant_id !== $actor->tenant_id) {
            return false;
        }

        if ($actor->isPrincipal()) {
            return ! $target->isAdmin() && ! $target->isPrincipal();
        }

        if ($actor->isRegistrar()) {
            return $target->isAdviser() || $target->isStudent();
        }

        return false;
    }

    /**
     * Determine whether the actor can impersonate the target user.
     */
    public function impersonate(User $actor, User $target): bool
    {
        if (! $actor->isAdmin()) {
            return false;
        }

        if ($actor->is($target) || $target->isAdmin()) {
            return false;
        }

        return true;
    }
}
