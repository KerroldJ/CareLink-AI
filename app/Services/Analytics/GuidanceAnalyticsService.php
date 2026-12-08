<?php

namespace App\Services\Analytics;

use App\Enums\AppointmentStatus;
use App\Enums\CaseStatus;
use App\Enums\InterventionStatus;
use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;
use App\Enums\ScreeningDomain;
use App\Models\GuidanceAppointment;
use App\Models\GuidanceCase;
use App\Models\InterventionPlan;
use App\Models\ScreeningSubmission;
use App\Models\SevereCaseAlert;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;

class GuidanceAnalyticsService
{
    /**
     * Build strictly aggregated, anonymized analytics for Division Admin, Principal, or Guidance Associate.
     *
     * @param  array{days?: int, school_level?: string, municipality?: string}  $filters
     * @return array<string, mixed>
     */
    public function build(User $actor, array $filters = []): array
    {
        $isDivisionScope = $actor->isAdmin() && $actor->can('analytics.division');
        $days = in_array((int) ($filters['days'] ?? 90), [30, 90, 180, 365], true)
            ? (int) ($filters['days'] ?? 90)
            : 90;
        $schoolLevelFilter = trim((string) ($filters['school_level'] ?? 'all'));
        $municipalityFilter = trim((string) ($filters['municipality'] ?? 'all'));

        $since = CarbonImmutable::now()->subDays($days)->startOfDay();

        $tenantsQuery = Tenant::query();

        if (! $isDivisionScope) {
            $tenantsQuery->whereKey($actor->tenant_id ?? -1);
        } else {
            if (in_array($schoolLevelFilter, SchoolLevel::values(), true)) {
                $tenantsQuery->where('school_level', $schoolLevelFilter);
            }

            if ($municipalityFilter !== '' && $municipalityFilter !== 'all') {
                $tenantsQuery->where('municipality', $municipalityFilter);
            }
        }

        $matchingTenants = $tenantsQuery
            ->withCount('students')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'municipality', 'district', 'school_level', 'is_active']);

        $tenantIds = $matchingTenants->pluck('id')->all();
        $safeTenantIds = $tenantIds !== [] ? $tenantIds : [-1];

        $submissions = ScreeningSubmission::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->where('submitted_at', '>=', $since)
            ->get(['id', 'tenant_id', 'priority_level', 'domain_scores', 'submitted_at']);

        $cases = GuidanceCase::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->where('opened_at', '>=', $since)
            ->get(['id', 'tenant_id', 'status', 'priority_level', 'opened_at']);

        $interventionsTotal = InterventionPlan::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->where('created_at', '>=', $since)
            ->count();

        $interventionsCompleted = InterventionPlan::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->where('created_at', '>=', $since)
            ->where('status', InterventionStatus::Completed->value)
            ->count();

        $appointmentsScheduled = GuidanceAppointment::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->where('starts_at', '>=', $since)
            ->whereIn('status', AppointmentStatus::activeBlockingValues())
            ->count();

        $appointmentsCompleted = GuidanceAppointment::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->where('starts_at', '>=', $since)
            ->where('status', AppointmentStatus::Completed->value)
            ->count();

        $openSevereAlerts = SevereCaseAlert::query()
            ->whereIn('tenant_id', $safeTenantIds)
            ->whereNull('acknowledged_at')
            ->count();

        // Monthly Screening Trends
        $trendBuckets = [];
        $monthsCount = max(3, (int) ceil($days / 30));

        for ($i = $monthsCount - 1; $i >= 0; $i--) {
            $month = CarbonImmutable::now()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $trendBuckets[$key] = [
                'label' => $month->format('M Y'),
                'low' => 0,
                'moderate' => 0,
                'high_urgent' => 0,
            ];
        }

        foreach ($submissions as $submission) {
            $monthKey = $submission->submitted_at->format('Y-m');

            if (! isset($trendBuckets[$monthKey])) {
                continue;
            }

            $priorityKey = $submission->priority_level->value;

            if (isset($trendBuckets[$monthKey][$priorityKey])) {
                $trendBuckets[$monthKey][$priorityKey]++;
            }
        }

        // Top Well-Being Concern Domains
        $domainSums = [];
        $domainCounts = [];
        $domainElevated = [];

        foreach (ScreeningDomain::cases() as $domain) {
            $domainSums[$domain->value] = 0;
            $domainCounts[$domain->value] = 0;
            $domainElevated[$domain->value] = 0;
        }

        foreach ($submissions as $submission) {
            foreach ($submission->domain_scores as $key => $score) {
                if (! array_key_exists($key, $domainSums)) {
                    continue;
                }

                $numericScore = (int) $score;
                $domainSums[$key] += $numericScore;
                $domainCounts[$key]++;

                if ($numericScore >= 50) {
                    $domainElevated[$key]++;
                }
            }
        }

        $topConcerns = [];

        foreach (ScreeningDomain::cases() as $domain) {
            $count = $domainCounts[$domain->value];
            $topConcerns[] = [
                'key' => $domain->value,
                'label' => $domain->label(),
                'average_score' => $count > 0 ? (int) round($domainSums[$domain->value] / $count) : 0,
                'elevated_count' => $domainElevated[$domain->value],
            ];
        }

        usort($topConcerns, static fn (array $a, array $b): int => $b['elevated_count'] <=> $a['elevated_count'] ?: $b['average_score'] <=> $a['average_score']);

        // Case Lifecycle Distribution
        $caseCountsByStatus = $cases->countBy(fn (GuidanceCase $case): string => $case->status->value);
        $caseLifecycle = array_map(
            static fn (CaseStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'step' => $status->stepOrder(),
                'count' => (int) ($caseCountsByStatus->get($status->value) ?? 0),
            ],
            CaseStatus::cases(),
        );

        // School-Level Support Demand Heatmap
        $submissionsByTenant = $submissions->groupBy('tenant_id');
        $casesByTenant = $cases->groupBy('tenant_id');

        $schoolHeatmap = [];

        foreach ($matchingTenants as $tenant) {
            $tenantSubs = $submissionsByTenant->get($tenant->id, collect());
            $tenantCases = $casesByTenant->get($tenant->id, collect());

            $screeningsCount = $tenantSubs->count();
            $urgentCount = $tenantSubs->where('priority_level', PriorityLevel::HighUrgent)->count();
            $moderateCount = $tenantSubs->where('priority_level', PriorityLevel::Moderate)->count();
            $openCasesCount = $tenantCases->filter(fn (GuidanceCase $c): bool => $c->status->isOpen())->count();

            $rawDemand = ($urgentCount * 20) + ($moderateCount * 8) + ($openCasesCount * 10);
            $demandIndex = min(100, $rawDemand);

            $schoolHeatmap[] = [
                'tenant_id' => $tenant->id,
                'name' => $tenant->name,
                'code' => $tenant->code,
                'municipality' => $tenant->municipality ?? 'Unassigned',
                'district' => $tenant->district ?? '—',
                'school_level_label' => $tenant->school_level->shortLabel(),
                'students_count' => (int) $tenant->students_count,
                'screenings_count' => $screeningsCount,
                'urgent_count' => $urgentCount,
                'open_cases_count' => $openCasesCount,
                'demand_index' => $demandIndex,
                'demand_tier' => $this->demandTier($demandIndex),
            ];
        }

        usort($schoolHeatmap, static fn (array $a, array $b): int => $b['demand_index'] <=> $a['demand_index'] ?: $b['urgent_count'] <=> $a['urgent_count']);

        // Municipality-Level Geographic Heatmap (SDO Cotabato)
        $municipalityMap = [];

        foreach ($schoolHeatmap as $school) {
            $mun = $school['municipality'];

            if (! isset($municipalityMap[$mun])) {
                $municipalityMap[$mun] = [
                    'municipality' => $mun,
                    'schools_count' => 0,
                    'screenings_count' => 0,
                    'urgent_count' => 0,
                    'open_cases_count' => 0,
                    'demand_sum' => 0,
                ];
            }

            $municipalityMap[$mun]['schools_count']++;
            $municipalityMap[$mun]['screenings_count'] += $school['screenings_count'];
            $municipalityMap[$mun]['urgent_count'] += $school['urgent_count'];
            $municipalityMap[$mun]['open_cases_count'] += $school['open_cases_count'];
            $municipalityMap[$mun]['demand_sum'] += $school['demand_index'];
        }

        $municipalityHeatmap = array_values(array_map(function (array $row): array {
            $avgDemand = (int) round($row['demand_sum'] / max(1, $row['schools_count']));

            return [
                'municipality' => $row['municipality'],
                'schools_count' => $row['schools_count'],
                'screenings_count' => $row['screenings_count'],
                'urgent_count' => $row['urgent_count'],
                'open_cases_count' => $row['open_cases_count'],
                'demand_index' => $avgDemand,
                'demand_tier' => $this->demandTier($avgDemand),
            ];
        }, $municipalityMap));

        usort($municipalityHeatmap, static fn (array $a, array $b): int => $b['demand_index'] <=> $a['demand_index']);

        $municipalities = $isDivisionScope
            ? Tenant::query()
                ->whereNotNull('municipality')
                ->where('municipality', '!=', '')
                ->distinct()
                ->orderBy('municipality')
                ->pluck('municipality')
                ->values()
                ->all()
            : [];

        $openCasesTotal = $cases->filter(fn (GuidanceCase $c): bool => $c->status->isOpen())->count();
        $resolvedCasesTotal = $cases->filter(fn (GuidanceCase $c): bool => ! $c->status->isOpen())->count();

        return [
            'isDivisionScope' => $isDivisionScope,
            'scopeTitle' => $isDivisionScope
                ? 'Schools Division Office of Cotabato (Division-Wide)'
                : ($matchingTenants->first()?->name ?? 'School Campus'),
            'generatedAt' => now()->format('F j, Y g:i A'),
            'filters' => [
                'days' => $days,
                'school_level' => in_array($schoolLevelFilter, ['all', ...SchoolLevel::values()], true) ? $schoolLevelFilter : 'all',
                'municipality' => $municipalityFilter !== '' ? $municipalityFilter : 'all',
            ],
            'municipalities' => $municipalities,
            'schoolLevelOptions' => SchoolLevel::options(),
            'summary' => [
                'total_screenings' => $submissions->count(),
                'urgent_screenings' => $submissions->where('priority_level', PriorityLevel::HighUrgent)->count(),
                'moderate_screenings' => $submissions->where('priority_level', PriorityLevel::Moderate)->count(),
                'low_screenings' => $submissions->where('priority_level', PriorityLevel::Low)->count(),
                'open_cases' => $openCasesTotal,
                'resolved_cases' => $resolvedCasesTotal,
                'interventions_total' => $interventionsTotal,
                'interventions_completed' => $interventionsCompleted,
                'intervention_completion_rate' => $interventionsTotal > 0
                    ? (int) round(($interventionsCompleted / $interventionsTotal) * 100)
                    : 0,
                'appointments_scheduled' => $appointmentsScheduled,
                'appointments_completed' => $appointmentsCompleted,
                'open_severe_alerts' => $openSevereAlerts,
            ],
            'screeningTrends' => [
                'labels' => array_column($trendBuckets, 'label'),
                'low' => array_column($trendBuckets, 'low'),
                'moderate' => array_column($trendBuckets, 'moderate'),
                'high_urgent' => array_column($trendBuckets, 'high_urgent'),
            ],
            'topConcerns' => $topConcerns,
            'caseLifecycle' => $caseLifecycle,
            'schoolHeatmap' => $schoolHeatmap,
            'municipalityHeatmap' => $municipalityHeatmap,
        ];
    }

    private function demandTier(int $demandIndex): string
    {
        return match (true) {
            $demandIndex >= 75 => 'Critical',
            $demandIndex >= 50 => 'High',
            $demandIndex >= 20 => 'Moderate',
            default => 'Low',
        };
    }
}
