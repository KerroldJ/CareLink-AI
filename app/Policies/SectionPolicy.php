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
        if (! $actor->can('academics.create')) {
            return false;
        }

        return $actor->isAdmin() || $actor->tenant_id !== null;
    }

    /**
     * Determine whether the actor can update the section.
     */
    public function update(User $actor, Section $section): bool
    {
        if (! $actor->can('academics.update')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->tenant_id !== null && $section->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can delete the section.
     */
    public function delete(User $actor, Section $section): bool
    {
        if (! $actor->can('academics.delete')) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->tenant_id !== null && $section->tenant_id === $actor->tenant_id;
    }
}
