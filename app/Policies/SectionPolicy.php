<?php

namespace App\Policies;

use App\Models\Section;
use App\Models\User;

class SectionPolicy
{
    /**
     * Determine whether the actor can create a section.
     */
    public function create(User $actor): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.create');
    }

    /**
     * Determine whether the actor can update the section.
     */
    public function update(User $actor, Section $section): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.update')
            && $section->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can delete the section.
     */
    public function delete(User $actor, Section $section): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.delete')
            && $section->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor is a campus principal or guidance counselor with the given permission.
     */
    private function canManageCampusAcademics(User $actor, string $permission): bool
    {
        return ($actor->isPrincipal() || $actor->isCounselor())
            && $actor->tenant_id !== null
            && $actor->can($permission);
    }
}
