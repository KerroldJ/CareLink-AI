<?php

namespace App\Http\Controllers;

use App\Enums\PriorityLevel;
use App\Enums\ScreeningDomain;
use App\Models\ScreeningSubmission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TriageQueueController extends Controller
{
    /**
     * Display the AI-prioritized screening triage queue strictly for campus School Guidance Associates.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewTriageQueue', ScreeningSubmission::class);

        /** @var User $actor */
        $actor = $request->user();
        $priorityFilter = trim((string) $request->string('priority', 'all'));
        $reviewFilter = trim((string) $request->string('review', 'unreviewed'));

        $baseScope = ScreeningSubmission::query()->visibleToCounselor($actor);

        $submissions = (clone $baseScope)
            ->with([
                'learner:id,name,email,student_id_number,grade_level,section',
                'instrument:id,title,code',
                'reviewer:id,name',
            ])
            ->when(
                in_array($priorityFilter, PriorityLevel::values(), true),
                fn ($q) => $q->where('priority_level', $priorityFilter),
            )
            ->when($reviewFilter === 'unreviewed', fn ($q) => $q->whereNull('reviewed_at'))
            ->when($reviewFilter === 'reviewed', fn ($q) => $q->whereNotNull('reviewed_at'))
            ->orderByRaw('CASE WHEN reviewed_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderByDesc('priority_weight')
            ->orderByDesc('submitted_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function (ScreeningSubmission $submission): array {
                $formattedDomains = [];

                foreach ($submission->domain_scores as $domainKey => $score) {
                    $domainEnum = ScreeningDomain::tryFrom($domainKey);
                    $formattedDomains[] = [
                        'key' => $domainKey,
                        'label' => $domainEnum?->label() ?? ucfirst($domainKey),
                        'score' => (int) $score,
                    ];
                }

                return [
                    'id' => $submission->id,
                    'learner' => [
                        'id' => $submission->learner->id,
                        'name' => $submission->learner->name,
                        'student_id_number' => $submission->learner->student_id_number,
                        'grade_level' => $submission->learner->grade_level,
                        'section' => $submission->learner->section,
                    ],
                    'instrument_title' => $submission->instrument->title,
                    'school_level_label' => $submission->school_level->shortLabel(),
                    'normalized_score' => $submission->normalized_score,
                    'priority_level' => $submission->priority_level->value,
                    'priority_label' => $submission->priority_level->label(),
                    'domain_scores' => $formattedDomains,
                    'ai_triage_summary' => $submission->ai_triage_summary,
                    'ai_priority_factors' => $submission->ai_priority_factors,
                    'recommended_response_window' => $submission->recommended_response_window,
                    'learner_reflection' => $submission->learner_reflection,
                    'reviewed_at' => $submission->reviewed_at?->toIso8601String(),
                    'reviewer_name' => $submission->reviewer?->name,
                    'submitted_at_display' => $submission->submitted_at->format('M j, Y g:i A'),
                ];
            });

        return Inertia::render('screenings/TriageQueue', [
            'submissions' => $submissions,
            'filters' => [
                'priority' => in_array($priorityFilter, ['all', ...PriorityLevel::values()], true) ? $priorityFilter : 'all',
                'review' => in_array($reviewFilter, ['all', 'unreviewed', 'reviewed'], true) ? $reviewFilter : 'unreviewed',
            ],
            'stats' => [
                'total' => (clone $baseScope)->count(),
                'unreviewed' => (clone $baseScope)->whereNull('reviewed_at')->count(),
                'high_urgent' => (clone $baseScope)->where('priority_level', PriorityLevel::HighUrgent->value)->whereNull('reviewed_at')->count(),
                'moderate' => (clone $baseScope)->where('priority_level', PriorityLevel::Moderate->value)->whereNull('reviewed_at')->count(),
            ],
        ]);
    }

    /**
     * Mark a screening submission as reviewed by the campus guidance associate.
     */
    public function markReviewed(Request $request, ScreeningSubmission $submission): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('screenings.triage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $submission->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('review', $submission);

        $submission->forceFill([
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Screening check-in marked as reviewed.'),
        ]);

        return back();
    }
}
