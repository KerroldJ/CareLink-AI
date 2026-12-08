<?php

namespace App\Models;

use App\Enums\ResourceCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property ResourceCategory $category
 * @property string $school_level
 * @property string $summary
 * @property string $content
 * @property int $reading_minutes
 * @property bool $is_featured
 * @property bool $is_published
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $author
 */
#[Fillable([
    'title',
    'slug',
    'category',
    'school_level',
    'summary',
    'content',
    'reading_minutes',
    'is_featured',
    'is_published',
    'created_by',
])]
class SelfHelpResource extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ResourceCategory::class,
            'reading_minutes' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
