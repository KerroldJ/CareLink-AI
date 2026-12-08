<?php

namespace App\Models;

use App\Enums\CaseSource;
use App\Enums\CaseStatus;
use App\Enums\PriorityLevel;
use App\Enums\ScreeningDomain;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $case_code
 * @property int $learner_id
 * @property int|null $counselor_id
 * @property int|null $screening_submission_id
 * @property CaseSource $source
 * @property PriorityLevel $priority_level
 * @property CaseStatus $status
 * @property ScreeningDomain|null $primary_concern_domain
 * @property string|null $resolution_category
 * @property Carbon $opened_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read User $learner
 * @property-read User|null $counselor
 * @property-read ScreeningSubmission|null $screeningSubmission
 */
#[Fillable([
    'tenant_id',
    'case_code',
    'learner_id',
    'counselor_id',
    'screening_submission_id',
    'source',
    'priority_level',
    'status',
    'primary_concern_domain',
    'resolution_category',
    'opened_at',
    'closed_at',
])]
class GuidanceCase extends Model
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
            'source' => CaseSource::class,
            'priority_level' => PriorityLevel::class,
            'status' => CaseStatus::class,
            'primary_concern_domain' => ScreeningDomain::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Generate a unique anonymized case reference code.
     */
    public static function generateCode(): string
    {
        return 'CASE-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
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
    public function counselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    /**
     * @return BelongsTo<ScreeningSubmission, $this>
     */
    public function screeningSubmission(): BelongsTo
    {
        return $this->belongsTo(ScreeningSubmission::class);
    }

    /**
     * @return HasMany<CaseStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(CaseStatusLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @return HasMany<ConsultationSession, $this>
     */
    public function consultationSessions(): HasMany
    {
        return $this->hasMany(ConsultationSession::class)->orderByDesc('conducted_at');
    }

    /**
     * @return HasMany<InterventionPlan, $this>
     */
    public function interventionPlans(): HasMany
    {
        return $this->hasMany(InterventionPlan::class)->orderByDesc('created_at');
    }

    /**
     * @return HasMany<GuidanceReferral, $this>
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(GuidanceReferral::class)->orderByDesc('created_at');
    }

    /**
     * @return HasMany<GuidanceAppointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(GuidanceAppointment::class)->orderByDesc('starts_at');
    }

    /**
     * Scope cases strictly to the campus school guidance associate.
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

    /**
     * Transition this case to a new lifecycle status and write an immutable audit log entry.
     */
    public function transitionTo(CaseStatus $nextStatus, ?User $actor = null, ?string $note = null, ?string $resolutionCategory = null): void
    {
        $previous = $this->status->value;

        $this->forceFill([
            'status' => $nextStatus->value,
            'closed_at' => $nextStatus === CaseStatus::ResolvedClosed ? ($this->closed_at ?? now()) : null,
            'resolution_category' => $nextStatus === CaseStatus::ResolvedClosed
                ? ($resolutionCategory ?? $this->resolution_category)
                : $this->resolution_category,
        ])->save();

        CaseStatusLog::query()->create([
            'guidance_case_id' => $this->getKey(),
            'changed_by' => $actor?->getKey(),
            'from_status' => $previous,
            'to_status' => $nextStatus->value,
            'note' => $note,
        ]);
    }
}
