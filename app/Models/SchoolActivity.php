<?php

namespace App\Models;

use App\Enums\SchoolActivityType;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SchoolActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int|null $grade_level_id
 * @property int|null $section_id
 * @property string $title
 * @property SchoolActivityType $activity_type
 * @property string|null $description
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property bool $blocks_counseling
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read GradeLevel|null $gradeLevel
 * @property-read Section|null $section
 */
#[Fillable([
    'tenant_id',
    'grade_level_id',
    'section_id',
    'title',
    'activity_type',
    'description',
    'starts_at',
    'ends_at',
    'blocks_counseling',
])]
class SchoolActivity extends Model
{
    /** @use HasFactory<SchoolActivityFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_type' => SchoolActivityType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'blocks_counseling' => 'boolean',
        ];
    }

    /**
     * Optional grade level scope for this activity.
     *
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * Optional section scope for this activity.
     *
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * Scope query to activities visible to the acting campus user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->tenant_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('tenant_id', $actor->tenant_id);
    }
}
