<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Strictly anonymized severe-case alert for School Principal & Division Admin oversight (RA 12080).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $screening_submission_id
 * @property string $alert_code
 * @property PriorityLevel $priority_level
 * @property SchoolLevel $grade_band
 * @property list<string> $concern_domains
 * @property string $summary_message
 * @property int|null $acknowledged_by
 * @property Carbon|null $acknowledged_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read User|null $acknowledger
 */
#[Fillable([
    'tenant_id',
    'screening_submission_id',
    'alert_code',
    'priority_level',
    'grade_band',
    'concern_domains',
    'summary_message',
    'acknowledged_by',
    'acknowledged_at',
])]
class SevereCaseAlert extends Model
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
            'priority_level' => PriorityLevel::class,
            'grade_band' => SchoolLevel::class,
            'concern_domains' => 'array',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * The user who acknowledged this anonymized severe-case alert.
     *
     * @return BelongsTo<User, $this>
     */
    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /**
     * Scope query to alerts visible to the acting administrator, principal, or counselor.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->isAdmin()) {
            return $query;
        }

        if ($actor->tenant_id === null || ! ($actor->isPrincipal() || $actor->isCounselor())) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('tenant_id', $actor->tenant_id);
    }
}
