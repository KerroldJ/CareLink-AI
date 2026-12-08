<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $screening_submission_id
 * @property int $screening_question_id
 * @property int $response_value
 * @property string $response_label
 * @property int $risk_score
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ScreeningSubmission $submission
 * @property-read ScreeningQuestion $question
 */
#[Fillable([
    'screening_submission_id',
    'screening_question_id',
    'response_value',
    'response_label',
    'risk_score',
])]
class ScreeningAnswer extends Model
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
            'response_value' => 'integer',
            'risk_score' => 'integer',
        ];
    }

    /**
     * Parent submission.
     *
     * @return BelongsTo<ScreeningSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(ScreeningSubmission::class, 'screening_submission_id');
    }

    /**
     * Answered screening question.
     *
     * @return BelongsTo<ScreeningQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(ScreeningQuestion::class, 'screening_question_id');
    }
}
