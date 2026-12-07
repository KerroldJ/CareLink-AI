<?php

namespace App\Policies;

use App\Models\CounselorUnavailability;
use App\Models\User;

class CounselorUnavailabilityPolicy
{
    /**
     * Determine whether the actor can create an unavailability blackout.
     */
    public function create(User $actor): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('appointments.manage');
    }

    /**
     * Determine whether the actor can delete an unavailability blackout.
     */
    public function delete(User $actor, CounselorUnavailability $unavailability): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('appointments.manage')
            && $unavailability->tenant_id === $actor->tenant_id
            && $unavailability->counselor_id === $actor->getKey();
    }
}
