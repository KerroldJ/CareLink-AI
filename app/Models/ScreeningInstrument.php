<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $title
 * @property SchoolLevel $school_level
 * @property int $version
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'title', 'school_level', 'version', 'description', 'is_active'])]
class ScreeningInstrument extends Model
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
            'school_level' => SchoolLevel::class,
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Questions belonging to this screening instrument.
     *
     * @return HasMany<ScreeningQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ScreeningQuestion::class)->orderBy('sort_order');
    }

    /**
     * Learner submissions recorded against this instrument.
     *
     * @return HasMany<ScreeningSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(ScreeningSubmission::class);
    }
}
