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
        if (! $actor->can('academics.view')) {
            return false;
        }

        return $actor->isAdmin() || $actor->tenant_id !== null;
    }

    /**
     * Determine whether the actor can create a grade level.
     */
    public function create(User $actor): bool
    {
        if (! $actor->can('academics.create')) {
            return false;
        }

        return $actor->isAdmin() || $actor->tenant_id !== null;
    }

    /**
     * Determine whether the actor can update the grade level.
     */
    public function update(User $actor, GradeLevel $gradeLevel): bool
    {
        if (! $actor->can('academics.update')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->tenant_id !== null && $gradeLevel->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can delete the grade level.
     */
    public function delete(User $actor, GradeLevel $gradeLevel): bool
    {
        if (! $actor->can('academics.delete')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->tenant_id !== null && $gradeLevel->tenant_id === $actor->tenant_id;
    }
}
