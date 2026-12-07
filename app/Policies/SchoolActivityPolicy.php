<?php

namespace App\Policies;

use App\Models\SchoolActivity;
use App\Models\User;

class SchoolActivityPolicy
{
    /**
     * Determine whether the actor can view campus school activities.
     */
    public function viewAny(User $actor): bool
    {
        return $this->canManageCampusSchedules($actor);
    }

    /**
     * Determine whether the actor can create a school activity.
     */
    public function create(User $actor): bool
    {
        return $this->canManageCampusSchedules($actor);
    }

    /**
     * Determine whether the actor can update a school activity.
     */
    public function update(User $actor, SchoolActivity $schoolActivity): bool
    {
        return $this->canManageCampusSchedules($actor)
            && $schoolActivity->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can delete a school activity.
     */
    public function delete(User $actor, SchoolActivity $schoolActivity): bool
    {
        return $this->canManageCampusSchedules($actor)
            && $schoolActivity->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor is a principal or guidance associate with schedules.manage permission.
     */
    private function canManageCampusSchedules(User $actor): bool
    {
        return ($actor->isPrincipal() || $actor->isCounselor())
            && $actor->tenant_id !== null
            && $actor->can('schedules.manage');
    }
}
