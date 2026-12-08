<?php

namespace App\Policies;

use App\Models\GuidanceReferral;
use App\Models\User;

class GuidanceReferralPolicy
{
    /**
     * Campus counselors, class advisers, principals, and learners can view their scoped referrals.
     */
    public function viewAny(User $actor): bool
    {
        if ($actor->tenant_id === null) {
            return false;
        }

        if ($actor->isCounselor() && $actor->can('referrals.manage')) {
            return true;
        }

        return ($actor->isAdviser() || $actor->isPrincipal() || $actor->isStudent())
            && $actor->can('referrals.create');
    }

    public function create(User $actor): bool
    {
        return ($actor->isCounselor() || $actor->isAdviser() || $actor->isPrincipal() || $actor->isStudent())
            && $actor->tenant_id !== null
            && $actor->can('referrals.create');
    }

    public function manage(User $actor, GuidanceReferral $referral): bool
    {
        return $actor->isCounselor()
            && $actor->tenant_id !== null
            && $actor->can('referrals.manage')
            && $referral->tenant_id === $actor->tenant_id;
    }
}
