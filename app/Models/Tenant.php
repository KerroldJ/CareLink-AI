<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use App\Enums\UserRole;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Multitenancy\Models\Tenant as BaseTenant;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $enrollment_code
 * @property string|null $school_id_code
 * @property string $slug
 * @property string|null $address
 * @property string|null $municipality
 * @property string|null $district
 * @property SchoolLevel $school_level
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property bool $is_active
 * @property bool $allow_student_registration
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name',
    'code',
    'enrollment_code',
    'school_id_code',
    'slug',
    'address',
    'municipality',
    'district',
    'school_level',
    'latitude',
    'longitude',
    'contact_email',
    'contact_phone',
    'is_active',
    'allow_student_registration',
])]
class Tenant extends BaseTenant
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $tenant): void {
            if (empty($tenant->enrollment_code)) {
                $tenant->enrollment_code = static::generateUniqueEnrollmentCode($tenant->code ?: $tenant->name);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'allow_student_registration' => 'boolean',
            'school_level' => SchoolLevel::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Generate a unique rotatable student enrollment code for a campus.
     */
    public static function generateUniqueEnrollmentCode(string $campusCode): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', Str::ascii($campusCode)) ?: 'CAMPUS');
        $prefix = substr($prefix, 0, 8);

        do {
            $candidate = $prefix.'-'.strtoupper(Str::random(6));
        } while (static::query()->where('enrollment_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Generate a unique uppercase school campus code from the campus name.
     */
    public static function generateUniqueCode(string $name): string
    {
        $words = preg_split('/[^a-zA-Z0-9]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $filteredWords = array_values(array_filter(
            $words,
            static fn (string $word): bool => ! in_array(strtolower($word), ['carelink', 'school', 'campus', 'the', 'of'], true),
        ));

        $sourceWords = $filteredWords !== [] ? $filteredWords : $words;

        $token = strtoupper(Str::ascii($sourceWords[0] ?? 'CAMPUS'));
        $token = substr(preg_replace('/[^A-Z0-9]/', '', $token) ?: 'CAMPUS', 0, 8);

        $baseCode = "CL-{$token}";
        $candidate = $baseCode;
        $suffix = 2;

        while (static::query()->where('code', $candidate)->exists()) {
            $candidate = "{$baseCode}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Return the active database name for single-database multi-tenancy.
     */
    public function getDatabaseName(): string
    {
        $defaultConnection = (string) config('database.default');

        return (string) config("database.connections.{$defaultConnection}.database", '');
    }

    /**
     * All users assigned to this school campus.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Principals assigned to this school campus.
     *
     * @return HasMany<User, $this>
     */
    public function principals(): HasMany
    {
        return $this->users()->whereHas(
            'roles',
            fn (Builder $query): Builder => $query->where('name', UserRole::Principal->value),
        );
    }

    /**
     * Guidance counselors assigned to this school campus.
     *
     * @return HasMany<User, $this>
     */
    public function counselors(): HasMany
    {
        return $this->users()->whereHas(
            'roles',
            fn (Builder $query): Builder => $query->where('name', UserRole::Counselor->value),
        );
    }

    /**
     * Class advisers assigned to this school campus.
     *
     * @return HasMany<User, $this>
     */
    public function advisers(): HasMany
    {
        return $this->users()->whereHas(
            'roles',
            fn (Builder $query): Builder => $query->where('name', UserRole::Adviser->value),
        );
    }

    /**
     * Students enrolled in this school campus.
     *
     * @return HasMany<User, $this>
     */
    public function students(): HasMany
    {
        return $this->users()->whereHas(
            'roles',
            fn (Builder $query): Builder => $query->where('name', UserRole::Student->value),
        );
    }

    /**
     * Grade levels configured for this school campus.
     *
     * @return HasMany<GradeLevel, $this>
     */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class);
    }

    /**
     * Sections configured for this school campus.
     *
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    /**
     * Scope query to active school campuses only.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query by search term across campus name, code, slug, address, or email.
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
                ->orWhereRaw('LOWER(code) LIKE ?', [$like])
                ->orWhereRaw('LOWER(slug) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(school_id_code, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(municipality, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(district, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(address, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(contact_email, \'\')) LIKE ?', [$like]);
        });
    }
}
