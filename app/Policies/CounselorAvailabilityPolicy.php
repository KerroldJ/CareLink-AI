<?php

namespace App\Policies;

use App\Models\CounselorAvailability;
use App\Models\User;

class CounselorAvailabilityPolicy
{
    /**
     * Determine whether the actor can manage their own consultation availability.
     */
    public function viewAny(User $actor): bool
    {
        return $this->canManageAvailability($actor);
    }

    /**
     * Determine whether the actor can create an availability slot.
     */
    public function create(User $actor): bool
    {
        return $this->canManageAvailability($actor);
    }

    /**
     * Determine whether the actor can update an availability slot.
     */
    public function update(User $actor, CounselorAvailability $availability): bool
    {
        return $this->canManageAvailability($actor)
            && $availability->tenant_id === $actor->tenant_id
            && $availability->counselor_id === $actor->getKey();
    }

    /**
     * Determine whether the actor can delete an availability slot.
     */
    public function delete(User $actor, CounselorAvailability $availability): bool
    {
        return $this->canManageAvailability($actor)
            && $availability->tenant_id === $actor->tenant_id
            && $availability->counselor_id === $actor->getKey();
    }

    /**
     * Determine whether the actor is a campus guidance associate with appointments.manage permission.
     */
    private function canManageAvailability(User $actor): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('appointments.manage');
    }
}
