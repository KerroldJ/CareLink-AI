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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $learner_id
 * @property int $screening_instrument_id
 * @property SchoolLevel $school_level
 * @property string|null $learner_reflection
 * @property array<string, int> $domain_scores
 * @property int $normalized_score
 * @property PriorityLevel $priority_level
 * @property int $priority_weight
 * @property string $ai_triage_summary
 * @property list<string> $ai_priority_factors
 * @property string $recommended_response_window
 * @property string $triage_engine_version
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon $submitted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read User $learner
 * @property-read ScreeningInstrument $instrument
 * @property-read User|null $reviewer
 * @property-read SevereCaseAlert|null $severeAlert
 */
#[Fillable([
    'tenant_id',
    'learner_id',
    'screening_instrument_id',
    'school_level',
    'learner_reflection',
    'domain_scores',
    'normalized_score',
    'priority_level',
    'priority_weight',
    'ai_triage_summary',
    'ai_priority_factors',
    'recommended_response_window',
    'triage_engine_version',
    'reviewed_by',
    'reviewed_at',
    'submitted_at',
])]
class ScreeningSubmission extends Model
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
            'school_level' => SchoolLevel::class,
            'learner_reflection' => 'encrypted',
            'domain_scores' => 'array',
            'normalized_score' => 'integer',
            'priority_level' => PriorityLevel::class,
            'priority_weight' => 'integer',
            'ai_priority_factors' => 'array',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * The learner who submitted the well-being check-in.
     *
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /**
     * The screening instrument completed.
     *
     * @return BelongsTo<ScreeningInstrument, $this>
     */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(ScreeningInstrument::class, 'screening_instrument_id');
    }

    /**
     * The guidance associate who reviewed the submission.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Individual question answers in this submission.
     *
     * @return HasMany<ScreeningAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(ScreeningAnswer::class);
    }

    /**
     * Anonymized severe-case alert generated from this submission, if urgent.
     *
     * @return HasOne<SevereCaseAlert, $this>
     */
    public function severeAlert(): HasOne
    {
        return $this->hasOne(SevereCaseAlert::class);
    }

    /**
     * Scope query to submissions visible to a campus guidance associate.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleToCounselor(Builder $query, User $actor): Builder
    {
        if (! $actor->isCounselor() || $actor->tenant_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('tenant_id', $actor->tenant_id);
    }
}
