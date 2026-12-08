<?php

namespace App\Policies;

use App\Models\SelfHelpResource;
use App\Models\User;

class SelfHelpResourcePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('resources.view');
    }

    public function create(User $actor): bool
    {
        return ($actor->isAdmin() || $actor->isCounselor()) && $actor->can('resources.manage');
    }

    public function update(User $actor, SelfHelpResource $resource): bool
    {
        return ($actor->isAdmin() || $actor->isCounselor()) && $actor->can('resources.manage');
    }

    public function delete(User $actor, SelfHelpResource $resource): bool
    {
        return ($actor->isAdmin() || $actor->isCounselor()) && $actor->can('resources.manage');
    }
}
