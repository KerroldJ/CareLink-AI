<?php

namespace App\Policies;

use App\Models\GuidanceCase;
use App\Models\User;

class GuidanceCasePolicy
{
    /**
     * Strictly campus School Guidance Associates manage guidance cases and confidential notes.
     */
    public function viewAny(User $actor): bool
    {
        return $this->canManageCampusCases($actor);
    }

    public function create(User $actor): bool
    {
        return $this->canManageCampusCases($actor);
    }

    public function view(User $actor, GuidanceCase $guidanceCase): bool
    {
        return $this->canManageCampusCases($actor)
            && $guidanceCase->tenant_id === $actor->tenant_id;
    }

    public function update(User $actor, GuidanceCase $guidanceCase): bool
    {
        return $this->view($actor, $guidanceCase);
    }

    private function canManageCampusCases(User $actor): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('cases.manage')
            && $actor->can('notes.confidential.view');
    }
}
