<?php

namespace App\Policies;

use App\Models\ScreeningSubmission;
use App\Models\User;

class ScreeningSubmissionPolicy
{
    /**
     * Determine whether the actor can submit a learner well-being screening.
     */
    public function create(User $actor): bool
    {
        return $actor->isStudent()
            && $actor->tenant_id !== null
            && $actor->can('screenings.take');
    }

    /**
     * Determine whether the actor can access the AI-prioritized triage queue.
     */
    public function viewTriageQueue(User $actor): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('screenings.triage');
    }

    /**
     * Determine whether the actor can mark a screening submission as reviewed.
     */
    public function review(User $actor, ScreeningSubmission $submission): bool
    {
        return $this->viewTriageQueue($actor)
            && $submission->tenant_id === $actor->tenant_id;
    }
}
