<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property string $name
 * @property string $email
 * @property string|null $student_id_number
 * @property string|null $employee_id
 * @property int|null $grade_level_id
 * @property int|null $section_id
 * @property string|null $grade_level
 * @property string|null $section
 * @property bool $is_approved
 * @property Carbon|null $approved_at
 * @property int|null $approved_by
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant|null $tenant
 */
#[Fillable(['tenant_id', 'name', 'email', 'student_id_number', 'employee_id', 'grade_level_id', 'section_id', 'grade_level', 'section', 'is_approved', 'approved_at', 'approved_by', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use BelongsToTenant, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * The grade level record assigned to this student.
     *
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevelRecord(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    /**
     * The section record assigned to this student.
     *
     * @return BelongsTo<Section, $this>
     */
    public function sectionRecord(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * Digital learner profile associated with this student account.
     *
     * @return HasOne<LearnerProfile, $this>
     */
    public function learnerProfile(): HasOne
    {
        return $this->hasOne(LearnerProfile::class);
    }

    /**
     * Weekly recurring consultation availability windows for a guidance associate.
     *
     * @return HasMany<CounselorAvailability, $this>
     */
    public function counselorAvailabilities(): HasMany
    {
        return $this->hasMany(CounselorAvailability::class, 'counselor_id');
    }

    /**
     * Specific date/time blackout periods for a guidance associate.
     *
     * @return HasMany<CounselorUnavailability, $this>
     */
    public function counselorUnavailabilities(): HasMany
    {
        return $this->hasMany(CounselorUnavailability::class, 'counselor_id');
    }

    /**
     * Sections assigned to this user as class adviser.
     *
     * @return HasMany<Section, $this>
     */
    public function advisorySections(): HasMany
    {
        return $this->hasMany(Section::class, 'adviser_id');
    }

    /**
     * Determine whether the user is a global system administrator.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin->value);
    }

    /**
     * Determine whether the user is a school campus principal.
     */
    public function isPrincipal(): bool
    {
        return $this->hasRole(UserRole::Principal->value);
    }

    /**
     * Determine whether the user is a school registrar (administrative officer / secretary).
     */
    public function isRegistrar(): bool
    {
        return $this->hasRole(UserRole::Registrar->value);
    }

    /**
     * Determine whether the user is a school guidance associate (counselor).
     */
    public function isCounselor(): bool
    {
        return $this->hasRole(UserRole::Counselor->value);
    }

    /**
     * Determine whether the user is campus staff authorized for academic & non-clinical records administration.
     */
    public function canManageCampusAcademics(): bool
    {
        return $this->isPrincipal() || $this->isRegistrar() || $this->isCounselor();
    }

    /**
     * Determine whether the user is a class adviser.
     */
    public function isAdviser(): bool
    {
        return $this->hasRole(UserRole::Adviser->value);
    }

    /**
     * Determine whether the user is a learner (student).
     */
    public function isStudent(): bool
    {
        return $this->hasRole(UserRole::Student->value);
    }

    /**
     * Get the user's primary role value.
     */
    public function primaryRole(): ?string
    {
        $role = $this->roles->first();

        return is_string($role?->getAttribute('name')) ? $role->getAttribute('name') : null;
    }

    /**
     * Scope query to users visible to the given acting user and optional active campus.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, self $actor, ?Tenant $activeTenant = null): Builder
    {
        if ($actor->isAdmin()) {
            if ($activeTenant !== null) {
                return $query->where('tenant_id', $activeTenant->getKey());
            }

            return $query;
        }

        if ($actor->tenant_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('tenant_id', $actor->tenant_id);
    }

    /**
     * Scope query by search term across name, email, or student ID number.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $search = trim((string) $term);

        if ($search === '') {
            return $query;
        }

        $like = '%'.strtolower($search).'%';

        return $query->where(function (Builder $nested) use ($like): void {
            $nested
                ->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(student_id_number, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(employee_id, \'\')) LIKE ?', [$like]);
        });
    }

    /**
     * Scope query to users holding a specific Spatie role name.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithRoleFilter(Builder $query, ?string $role): Builder
    {
        $roleName = trim((string) $role);

        if ($roleName === '' || $roleName === 'all') {
            return $query;
        }

        return $query->whereHas(
            'roles',
            fn (Builder $roleQuery): Builder => $roleQuery->where('name', $roleName),
        );
    }
}
