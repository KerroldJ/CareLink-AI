<?php

namespace App\Models;

use App\Enums\AppointmentMode;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Strictly confidential consultation documentation (encrypted at rest per RA 12080).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $guidance_case_id
 * @property int|null $appointment_id
 * @property int $counselor_id
 * @property Carbon $conducted_at
 * @property int $duration_minutes
 * @property AppointmentMode $modality
 * @property string $session_notes
 * @property string|null $assessment_summary
 * @property string|null $risk_observations
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read GuidanceCase $guidanceCase
 * @property-read GuidanceAppointment|null $appointment
 * @property-read User $counselor
 */
#[Fillable([
    'tenant_id',
    'guidance_case_id',
    'appointment_id',
    'counselor_id',
    'conducted_at',
    'duration_minutes',
    'modality',
    'session_notes',
    'assessment_summary',
    'risk_observations',
])]
class ConsultationSession extends Model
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
            'conducted_at' => 'datetime',
            'duration_minutes' => 'integer',
            'modality' => AppointmentMode::class,
            'session_notes' => 'encrypted',
            'assessment_summary' => 'encrypted',
            'risk_observations' => 'encrypted',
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
     * @return BelongsTo<GuidanceAppointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(GuidanceAppointment::class, 'appointment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function counselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }
}
