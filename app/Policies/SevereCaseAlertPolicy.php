<?php

namespace App\Policies;

use App\Models\SevereCaseAlert;
use App\Models\User;

class SevereCaseAlertPolicy
{
    /**
     * Determine whether the actor can view anonymized severe-case alerts.
     */
    public function viewAny(User $actor): bool
    {
        if (! $actor->can('alerts.severe.view')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return ($actor->isPrincipal() || $actor->isCounselor()) && $actor->tenant_id !== null;
    }

    /**
     * Determine whether the actor can acknowledge an anonymized severe-case alert.
     */
    public function acknowledge(User $actor, SevereCaseAlert $alert): bool
    {
        if (! $this->viewAny($actor)) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $alert->tenant_id === $actor->tenant_id;
    }
}
