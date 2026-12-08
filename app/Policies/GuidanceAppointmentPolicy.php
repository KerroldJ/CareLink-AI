<?php

namespace App\Policies;

use App\Models\GuidanceAppointment;
use App\Models\User;

class GuidanceAppointmentPolicy
{
    /**
     * Determine whether the actor can view appointments.
     */
    public function viewAny(User $actor): bool
    {
        return ($actor->isCounselor() || $actor->isPrincipal() || $actor->isStudent())
            && $actor->tenant_id !== null
            && $actor->can('appointments.view');
    }

    /**
     * Determine whether the actor can schedule or manage appointments.
     */
    public function create(User $actor): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('appointments.manage');
    }

    /**
     * Determine whether the actor can update or reschedule an appointment.
     */
    public function update(User $actor, GuidanceAppointment $appointment): bool
    {
        return $this->create($actor)
            && $appointment->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can view approved non-confidential excuse passes.
     */
    public function viewExcuses(User $actor): bool
    {
        return ($actor->isAdviser() || $actor->isPrincipal() || $actor->isCounselor() || $actor->isStudent())
            && $actor->tenant_id !== null
            && $actor->can('excuses.view');
    }
}
