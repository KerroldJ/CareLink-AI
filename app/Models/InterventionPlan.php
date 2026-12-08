<?php

namespace App\Models;

use App\Enums\InterventionStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $guidance_case_id
 * @property int $created_by
 * @property string $goal
 * @property string $strategy
 * @property Carbon|null $target_date
 * @property InterventionStatus $status
 * @property string|null $outcome_notes
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read GuidanceCase $guidanceCase
 * @property-read User $creator
 */
#[Fillable([
    'tenant_id',
    'guidance_case_id',
    'created_by',
    'goal',
    'strategy',
    'target_date',
    'status',
    'outcome_notes',
    'completed_at',
])]
class InterventionPlan extends Model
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
            'target_date' => 'date',
            'status' => InterventionStatus::class,
            'outcome_notes' => 'encrypted',
            'completed_at' => 'datetime',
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
