<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\GradeLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property SchoolLevel $school_level
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 */
#[Fillable(['tenant_id', 'name', 'school_level', 'sort_order'])]
class GradeLevel extends Model
{
    /** @use HasFactory<GradeLevelFactory> */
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
            'sort_order' => 'integer',
        ];
    }

    /**
     * Sections belonging to this grade level.
     *
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('name');
    }

    /**
     * Students assigned to this grade level.
     *
     * @return HasMany<User, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'grade_level_id');
    }

    /**
     * Scope query to grade levels visible to the given acting user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->isAdmin()) {
            return $query;
        }

        if ($actor->tenant_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('tenant_id', $actor->tenant_id);
    }

    /**
     * Scope query by search term across grade level name or section names.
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
                ->orWhereHas(
                    'sections',
                    fn (Builder $sectionQuery): Builder => $sectionQuery->whereRaw('LOWER(name) LIKE ?', [$like]),
                );
        });
    }
}
