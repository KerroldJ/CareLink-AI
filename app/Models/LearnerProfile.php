<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\LearnerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $user_id
 * @property string|null $lrn
 * @property Carbon|null $birthdate
 * @property string|null $sex
 * @property string|null $guardian_name
 * @property string|null $guardian_relationship
 * @property string|null $guardian_phone
 * @property string|null $home_address
 * @property string|null $emergency_contact_notes
 * @property Carbon|null $parental_consent_signed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read User $learner
 */
#[Fillable([
    'tenant_id',
    'user_id',
    'lrn',
    'birthdate',
    'sex',
    'guardian_name',
    'guardian_relationship',
    'guardian_phone',
    'home_address',
    'emergency_contact_notes',
    'parental_consent_signed_at',
])]
class LearnerProfile extends Model
{
    /** @use HasFactory<LearnerProfileFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'parental_consent_signed_at' => 'datetime',
        ];
    }

    /**
     * The learner user account this profile belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
