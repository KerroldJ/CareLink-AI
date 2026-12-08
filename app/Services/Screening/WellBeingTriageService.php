<?php

namespace App\Services\Screening;

use App\Contracts\TriageExplainerContract;
use App\Enums\CaseSource;
use App\Enums\CaseStatus;
use App\Enums\PriorityLevel;
use App\Enums\ScreeningDomain;
use App\Models\CaseStatusLog;
use App\Models\GuidanceCase;
use App\Models\ScreeningAnswer;
use App\Models\ScreeningInstrument;
use App\Models\ScreeningQuestion;
use App\Models\ScreeningSubmission;
use App\Models\SevereCaseAlert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WellBeingTriageService
{
    public function __construct(
        private readonly TriageExplainerContract $explainer,
    ) {}

    /**
     * Evaluate a learner's screening responses, persist the triage record, and emit anonymized severe alerts when urgent.
     *
     * @param  array<int, int>  $responsesByQuestionId
     */
    public function evaluateAndStore(
        User $learner,
        ScreeningInstrument $instrument,
        array $responsesByQuestionId,
        ?string $learnerReflection = null,
    ): ScreeningSubmission {
        $instrument->loadMissing('questions');

        $domainWeightedSums = [];
        $domainWeights = [];
        $totalWeightedSum = 0;
        $totalWeight = 0;
        $crisisTriggers = [];
        $preparedAnswers = [];

        foreach ($instrument->questions as $question) {
            /** @var ScreeningQuestion $question */
            $rawValue = (int) ($responsesByQuestionId[$question->getKey()] ?? 0);
            $options = $question->response_options;
            $values = array_column($options, 'value');
            $minVal = $values !== [] ? (int) min($values) : 0;
            $maxVal = $values !== [] ? (int) max($values) : 3;
            $span = max(1, $maxVal - $minVal);

            $ratio = ($rawValue - $minVal) / $span;
            $ratio = max(0.0, min(1.0, $ratio));

            if ($question->is_reverse_scored) {
                $ratio = 1.0 - $ratio;
            }

            $riskScore = (int) round($ratio * 100);
            $weight = max(1, $question->weight);
            $domainKey = $question->domain->value;

            $domainWeightedSums[$domainKey] = ($domainWeightedSums[$domainKey] ?? 0) + ($riskScore * $weight);
            $domainWeights[$domainKey] = ($domainWeights[$domainKey] ?? 0) + $weight;

            $totalWeightedSum += $riskScore * $weight;
            $totalWeight += $weight;

            $matchedLabel = (string) $rawValue;

            foreach ($options as $opt) {
                if ((int) ($opt['value'] ?? -1) === $rawValue) {
                    $matchedLabel = (string) ($opt['label'] ?? $rawValue);
                    break;
                }
            }

            if ($question->is_crisis_indicator && $riskScore >= 50) {
                $crisisTriggers[] = "{$question->domain->label()} item answered \"{$matchedLabel}\"";
            }

            $preparedAnswers[] = [
                'screening_question_id' => $question->getKey(),
                'response_value' => $rawValue,
                'response_label' => $matchedLabel,
                'risk_score' => $riskScore,
            ];
        }

        $domainScores = [];

        foreach ($domainWeightedSums as $domainKey => $weightedSum) {
            $domainScores[$domainKey] = (int) round($weightedSum / max(1, $domainWeights[$domainKey]));
        }

        $normalizedScore = $totalWeight > 0 ? (int) round($totalWeightedSum / $totalWeight) : 0;
        $maxDomainScore = $domainScores !== [] ? max($domainScores) : 0;

        $priority = $this->determinePriority($normalizedScore, $maxDomainScore, $crisisTriggers);

        $explanation = $this->explainer->explain(
            schoolLevel: $instrument->school_level,
            priority: $priority,
            normalizedScore: $normalizedScore,
            domainScores: $domainScores,
            crisisTriggers: $crisisTriggers,
        );

        return DB::transaction(function () use (
            $learner,
            $instrument,
            $learnerReflection,
            $domainScores,
            $normalizedScore,
            $priority,
            $explanation,
            $preparedAnswers,
        ): ScreeningSubmission {
            $submission = ScreeningSubmission::query()->create([
                'tenant_id' => $learner->tenant_id,
                'learner_id' => $learner->getKey(),
                'screening_instrument_id' => $instrument->getKey(),
                'school_level' => $instrument->school_level->value,
                'learner_reflection' => $learnerReflection !== null && trim($learnerReflection) !== ''
                    ? trim($learnerReflection)
                    : null,
                'domain_scores' => $domainScores,
                'normalized_score' => $normalizedScore,
                'priority_level' => $priority->value,
                'priority_weight' => $priority->weight(),
                'ai_triage_summary' => $explanation['summary'],
                'ai_priority_factors' => $explanation['factors'],
                'recommended_response_window' => $priority->recommendedWindow(),
                'triage_engine_version' => $explanation['engine_version'],
                'submitted_at' => now(),
            ]);

            foreach ($preparedAnswers as $answerData) {
                ScreeningAnswer::query()->create([
                    ...$answerData,
                    'screening_submission_id' => $submission->getKey(),
                ]);
            }

            if ($priority === PriorityLevel::HighUrgent) {
                $this->emitAnonymizedSevereAlert($submission, $domainScores);
            }

            if ($priority === PriorityLevel::Moderate || $priority === PriorityLevel::HighUrgent) {
                $this->openOrEscalateCase($submission, $domainScores, $priority);
            }

            return $submission;
        });
    }

    /**
     * Automatically open or escalate a learner guidance case for Moderate and High/Urgent screenings.
     *
     * @param  array<string, int>  $domainScores
     */
    private function openOrEscalateCase(
        ScreeningSubmission $submission,
        array $domainScores,
        PriorityLevel $priority,
    ): void {
        arsort($domainScores);
        $topDomain = array_key_first($domainScores);

        $existingCase = GuidanceCase::query()
            ->where('tenant_id', $submission->tenant_id)
            ->where('learner_id', $submission->learner_id)
            ->whereIn('status', CaseStatus::openValues())
            ->latest('opened_at')
            ->first();

        if ($existingCase !== null) {
            if ($priority->weight() > $existingCase->priority_level->weight()) {
                $existingCase->forceFill([
                    'priority_level' => $priority->value,
                    'screening_submission_id' => $submission->getKey(),
                    'primary_concern_domain' => $topDomain,
                ])->save();
            }

            return;
        }

        $case = GuidanceCase::query()->create([
            'tenant_id' => $submission->tenant_id,
            'case_code' => GuidanceCase::generateCode(),
            'learner_id' => $submission->learner_id,
            'screening_submission_id' => $submission->getKey(),
            'source' => CaseSource::Screening->value,
            'priority_level' => $priority->value,
            'status' => CaseStatus::ScreenedOrReferred->value,
            'primary_concern_domain' => $topDomain,
            'opened_at' => now(),
        ]);

        CaseStatusLog::query()->create([
            'guidance_case_id' => $case->getKey(),
            'from_status' => null,
            'to_status' => CaseStatus::ScreenedOrReferred->value,
            'note' => "Automatically opened from {$priority->label()} well-being screening.",
        ]);
    }

    /**
     * Determine triage priority with mandatory safety-first crisis override.
     *
     * @param  list<string>  $crisisTriggers
     */
    private function determinePriority(
        int $normalizedScore,
        int $maxDomainScore,
        array $crisisTriggers,
    ): PriorityLevel {
        if ($crisisTriggers !== [] || $normalizedScore >= 65 || $maxDomainScore >= 75) {
            return PriorityLevel::HighUrgent;
        }

        if ($normalizedScore >= 38 || $maxDomainScore >= 55) {
            return PriorityLevel::Moderate;
        }

        return PriorityLevel::Low;
    }

    /**
     * Create a strictly anonymized severe-case alert for School Principal and Division visibility.
     *
     * @param  array<string, int>  $domainScores
     */
    private function emitAnonymizedSevereAlert(ScreeningSubmission $submission, array $domainScores): void
    {
        $elevatedDomains = array_keys(array_filter(
            $domainScores,
            static fn (int $score): bool => $score >= 50,
        ));

        if ($elevatedDomains === []) {
            $elevatedDomains = [ScreeningDomain::SafetyCrisis->value];
        }

        $alertCode = 'ALERT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

        SevereCaseAlert::query()->create([
            'tenant_id' => $submission->tenant_id,
            'screening_submission_id' => $submission->getKey(),
            'alert_code' => $alertCode,
            'priority_level' => PriorityLevel::HighUrgent->value,
            'grade_band' => $submission->school_level->value,
            'concern_domains' => array_values($elevatedDomains),
            'summary_message' => "High/Urgent well-being screening flag recorded in {$submission->school_level->label()} band. Routed to campus School Guidance Associate for immediate triage (anonymized per RA 12080).",
        ]);
    }
}
