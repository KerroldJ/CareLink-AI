<?php

namespace App\Models;

use App\Enums\AppointmentMode;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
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
 * @property int $learner_id
 * @property int $counselor_id
 * @property int|null $screening_submission_id
 * @property int|null $parent_appointment_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property AppointmentStatus $status
 * @property AppointmentType $appointment_type
 * @property AppointmentMode $mode
 * @property string $location
 * @property string|null $slot_rationale
 * @property string $excuse_pass_code
 * @property Carbon|null $adviser_notified_at
 * @property Carbon|null $reminder_24h_sent_at
 * @property Carbon|null $reminder_1h_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read User $learner
 * @property-read User $counselor
 * @property-read ScreeningSubmission|null $screeningSubmission
 * @property-read self|null $parentAppointment
 */
#[Fillable([
    'tenant_id',
    'learner_id',
    'counselor_id',
    'guidance_case_id',
    'screening_submission_id',
    'parent_appointment_id',
    'starts_at',
    'ends_at',
    'status',
    'appointment_type',
    'mode',
    'location',
    'slot_rationale',
    'excuse_pass_code',
    'adviser_notified_at',
    'reminder_24h_sent_at',
    'reminder_1h_sent_at',
])]
class GuidanceAppointment extends Model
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
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'appointment_type' => AppointmentType::class,
            'mode' => AppointmentMode::class,
            'adviser_notified_at' => 'datetime',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_1h_sent_at' => 'datetime',
        ];
    }

    /**
     * The learner assigned to this counseling appointment.
     *
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /**
     * The school guidance associate conducting this appointment.
     *
     * @return BelongsTo<User, $this>
     */
    public function counselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    /**
     * The guidance case associated with this appointment, if any.
     *
     * @return BelongsTo<GuidanceCase, $this>
     */
    public function guidanceCase(): BelongsTo
    {
        return $this->belongsTo(GuidanceCase::class);
    }

    /**
     * Optional screening submission that triggered this appointment.
     *
     * @return BelongsTo<ScreeningSubmission, $this>
     */
    public function screeningSubmission(): BelongsTo
    {
        return $this->belongsTo(ScreeningSubmission::class);
    }

    /**
     * Optional parent appointment for follow-up sessions.
     *
     * @return BelongsTo<self, $this>
     */
    public function parentAppointment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_appointment_id');
    }

    /**
     * Scope appointments to those visible to the acting user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->tenant_id === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($actor->isStudent()) {
            return $query
                ->where('tenant_id', $actor->tenant_id)
                ->where('learner_id', $actor->getKey());
        }

        if ($actor->isCounselor() || $actor->isPrincipal()) {
            return $query->where('tenant_id', $actor->tenant_id);
        }

        return $query->whereRaw('1 = 0');
    }
}
