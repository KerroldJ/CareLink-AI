<?php

namespace App\Models;

use App\Enums\ScreeningDomain;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $screening_instrument_id
 * @property ScreeningDomain $domain
 * @property string $prompt
 * @property list<array{value: int, label: string}> $response_options
 * @property int $weight
 * @property bool $is_reverse_scored
 * @property bool $is_crisis_indicator
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ScreeningInstrument $instrument
 */
#[Fillable([
    'screening_instrument_id',
    'domain',
    'prompt',
    'response_options',
    'weight',
    'is_reverse_scored',
    'is_crisis_indicator',
    'sort_order',
])]
class ScreeningQuestion extends Model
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
            'domain' => ScreeningDomain::class,
            'response_options' => 'array',
            'weight' => 'integer',
            'is_reverse_scored' => 'boolean',
            'is_crisis_indicator' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Parent screening instrument.
     *
     * @return BelongsTo<ScreeningInstrument, $this>
     */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(ScreeningInstrument::class, 'screening_instrument_id');
    }
}
