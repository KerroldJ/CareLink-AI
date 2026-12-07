<?php

namespace App\Policies;

use App\Models\User;

class LearnerProfilePolicy
{
    /**
     * Determine whether the actor can view the campus learner records directory.
     */
    public function viewAny(User $actor): bool
    {
        return ($actor->isPrincipal() || $actor->isCounselor() || $actor->isAdviser())
            && $actor->tenant_id !== null
            && $actor->can('records.view');
    }

    /**
     * Determine whether the actor can view a specific learner's digital profile.
     */
    public function view(User $actor, User $learner): bool
    {
        if (! $this->viewAny($actor) || ! $learner->isStudent()) {
            return false;
        }

        if ($learner->tenant_id !== $actor->tenant_id) {
            return false;
        }

        if ($actor->isAdviser()) {
            return $learner->section_id !== null
                && $actor->advisorySections()->whereKey($learner->section_id)->exists();
        }

        return true;
    }

    /**
     * Determine whether the actor can update non-clinical learner demographic & guardian details.
     */
    public function update(User $actor, User $learner): bool
    {
        return ($actor->isPrincipal() || $actor->isCounselor())
            && $actor->tenant_id !== null
            && $actor->can('records.manage')
            && $learner->isStudent()
            && $learner->tenant_id === $actor->tenant_id;
    }
}
