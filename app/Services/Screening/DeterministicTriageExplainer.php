<?php

namespace App\Services\Screening;

use App\Contracts\TriageExplainerContract;
use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;
use App\Enums\ScreeningDomain;

class DeterministicTriageExplainer implements TriageExplainerContract
{
    /**
     * Produce a transparent, auditable clinical triage explanation without requiring external LLM calls.
     *
     * @param  array<string, int>  $domainScores
     * @param  list<string>  $crisisTriggers
     * @return array{summary: string, factors: list<string>, engine_version: string}
     */
    public function explain(
        SchoolLevel $schoolLevel,
        PriorityLevel $priority,
        int $normalizedScore,
        array $domainScores,
        array $crisisTriggers,
    ): array {
        $factors = [];

        foreach ($crisisTriggers as $trigger) {
            $factors[] = "Safety override triggered: {$trigger}";
        }

        arsort($domainScores);

        foreach ($domainScores as $domainValue => $score) {
            $domainEnum = ScreeningDomain::tryFrom($domainValue);
            $label = $domainEnum?->label() ?? ucfirst($domainValue);

            if ($score >= 70) {
                $factors[] = "High distress indicator in {$label} ({$score}/100)";
            } elseif ($score >= 45) {
                $factors[] = "Moderate support need in {$label} ({$score}/100)";
            }
        }

        if ($factors === []) {
            $factors[] = "Overall check-in index ({$normalizedScore}/100) indicates stable baseline well-being.";
        }

        $topDomainValue = array_key_first($domainScores);
        $topDomainLabel = $topDomainValue !== null
            ? (ScreeningDomain::tryFrom($topDomainValue)?->label() ?? ucfirst($topDomainValue))
            : 'General Well-Being';

        $summary = match ($priority) {
            PriorityLevel::HighUrgent => $crisisTriggers !== []
                ? "Urgent safety indicator flagged in {$schoolLevel->label()} check-in (score {$normalizedScore}/100). Immediate School Guidance Associate outreach is recommended within 24–48 hours."
                : "High overall distress detected in {$schoolLevel->label()} check-in (score {$normalizedScore}/100), led by {$topDomainLabel}. Prioritize prompt guidance consultation.",
            PriorityLevel::Moderate => "Moderate support indicators observed in {$schoolLevel->label()} check-in (score {$normalizedScore}/100), primarily in {$topDomainLabel}. Schedule a follow-up check-in within 3–5 school days.",
            PriorityLevel::Low => "Baseline well-being check-in completed for {$schoolLevel->label()} learner (score {$normalizedScore}/100). No urgent risk indicators detected; continue routine support.",
        };

        return [
            'summary' => $summary,
            'factors' => array_slice($factors, 0, 5),
            'engine_version' => 'carelink-hybrid-v1',
        ];
    }
}
