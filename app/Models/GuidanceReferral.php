<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use App\Enums\ReferralDirection;
use App\Enums\ReferralStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int|null $guidance_case_id
 * @property int $learner_id
 * @property ReferralDirection $direction
 * @property int $referred_by_id
 * @property int|null $assigned_counselor_id
 * @property string|null $external_agency
 * @property string $observable_reason
 * @property PriorityLevel $urgency
 * @property ReferralStatus $status
 * @property string|null $outcome_summary
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read GuidanceCase|null $guidanceCase
 * @property-read User $learner
 * @property-read User $referredBy
 * @property-read User|null $assignedCounselor
 */
#[Fillable([
    'tenant_id',
    'guidance_case_id',
    'learner_id',
    'direction',
    'referred_by_id',
    'assigned_counselor_id',
    'external_agency',
    'observable_reason',
    'urgency',
    'status',
    'outcome_summary',
])]
class GuidanceReferral extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ReferralDirection::class,
            'urgency' => PriorityLevel::class,
            'status' => ReferralStatus::class,
        ];
    }

    /**
     * @return BelongsTo<GuidanceCase, $this>
     */
    public function guidanceCase(): BelongsTo
    {
        return $this->belongsTo(GuidanceCase::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedCounselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_counselor_id');
    }

    /**
     * Scope referrals visible to the acting campus user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->tenant_id === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($actor->isCounselor()) {
            return $query->where('tenant_id', $actor->tenant_id);
        }

        if ($actor->isAdviser() || $actor->isPrincipal() || $actor->isStudent()) {
            return $query
                ->where('tenant_id', $actor->tenant_id)
                ->where('referred_by_id', $actor->getKey());
        }

        return $query->whereRaw('1 = 0');
    }
}
