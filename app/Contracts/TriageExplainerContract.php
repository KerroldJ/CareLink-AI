<?php

namespace App\Contracts;

use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;

interface TriageExplainerContract
{
    /**
     * Produce an explainable triage summary and ordered priority factors for counselors.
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
    ): array;
}
