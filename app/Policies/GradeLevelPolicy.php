<?php

namespace App\Policies;

use App\Models\GradeLevel;
use App\Models\User;

class GradeLevelPolicy
{
    /**
     * Determine whether the actor can view grade levels and sections.
     */
    public function viewAny(User $actor): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.view');
    }

    /**
     * Determine whether the actor can create a grade level.
     */
    public function create(User $actor): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.create');
    }

    /**
     * Determine whether the actor can update the grade level.
     */
    public function update(User $actor, GradeLevel $gradeLevel): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.update')
            && $gradeLevel->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can delete the grade level.
     */
    public function delete(User $actor, GradeLevel $gradeLevel): bool
    {
        return $this->canManageCampusAcademics($actor, 'academics.delete')
            && $gradeLevel->tenant_id === $actor->tenant_id;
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
