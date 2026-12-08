<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentMode;
use App\Enums\CaseSource;
use App\Enums\CaseStatus;
use App\Enums\InterventionStatus;
use App\Enums\PriorityLevel;
use App\Enums\ScreeningDomain;
use App\Enums\UserRole;
use App\Models\CaseStatusLog;
use App\Models\ConsultationSession;
use App\Models\GuidanceCase;
use App\Models\InterventionPlan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GuidanceCaseController extends Controller
{
    /**
     * Display the campus School Guidance Associate's case management pipeline.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GuidanceCase::class);

        /** @var User $actor */
        $actor = $request->user();
        $statusFilter = trim((string) $request->string('status', 'open'));
        $priorityFilter = trim((string) $request->string('priority', 'all'));

        $baseScope = GuidanceCase::query()->visibleToCounselor($actor);

        $cases = (clone $baseScope)
            ->with([
                'learner:id,name,student_id_number,grade_level,section',
                'counselor:id,name',
            ])
            ->withCount(['consultationSessions', 'interventionPlans', 'referrals'])
            ->when($statusFilter === 'open', fn ($q) => $q->whereIn('status', CaseStatus::openValues()))
            ->when(in_array($statusFilter, CaseStatus::values(), true), fn ($q) => $q->where('status', $statusFilter))
            ->when(in_array($priorityFilter, PriorityLevel::values(), true), fn ($q) => $q->where('priority_level', $priorityFilter))
            ->orderByRaw("CASE priority_level WHEN 'high_urgent' THEN 1 WHEN 'moderate' THEN 2 ELSE 3 END ASC")
            ->orderByDesc('opened_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (GuidanceCase $case): array => [
                'id' => $case->id,
                'case_code' => $case->case_code,
                'learner' => [
                    'id' => $case->learner->id,
                    'name' => $case->learner->name,
                    'grade_level' => $case->learner->grade_level,
                    'section' => $case->learner->section,
                ],
                'counselor_name' => $case->counselor?->name ?? 'Unassigned',
                'source_label' => $case->source->label(),
                'priority_level' => $case->priority_level->value,
                'priority_label' => $case->priority_level->label(),
                'status' => $case->status->value,
                'status_label' => $case->status->label(),
                'status_step' => $case->status->stepOrder(),
                'primary_concern_label' => $case->primary_concern_domain?->label() ?? 'General Support',
                'sessions_count' => (int) $case->consultation_sessions_count,
                'interventions_count' => (int) $case->intervention_plans_count,
                'referrals_count' => (int) $case->referrals_count,
                'opened_at_display' => $case->opened_at->format('M j, Y'),
            ]);

        $learners = User::query()
            ->visibleTo($actor)
            ->withRoleFilter(UserRole::Student->value)
            ->orderBy('name')
            ->get(['id', 'name', 'grade_level', 'section'])
            ->map(fn (User $learner): array => [
                'id' => $learner->id,
                'name' => $learner->name,
                'grade_section' => trim(($learner->grade_level ?? '').' '.($learner->section ? '· '.$learner->section : '')),
            ])
            ->values()
            ->all();

        return Inertia::render('cases/Index', [
            'cases' => $cases,
            'learners' => $learners,
            'statusOptions' => CaseStatus::options(),
            'domainOptions' => array_map(
                static fn (ScreeningDomain $domain): array => [
                    'value' => $domain->value,
                    'label' => $domain->label(),
                ],
                ScreeningDomain::cases(),
            ),
            'filters' => [
                'status' => $statusFilter,
                'priority' => $priorityFilter,
            ],
            'stats' => [
                'open' => (clone $baseScope)->whereIn('status', CaseStatus::openValues())->count(),
                'urgent' => (clone $baseScope)->whereIn('status', CaseStatus::openValues())->where('priority_level', PriorityLevel::HighUrgent->value)->count(),
                'active_intervention' => (clone $baseScope)->where('status', CaseStatus::ActiveIntervention->value)->count(),
                'resolved' => (clone $baseScope)->where('status', CaseStatus::ResolvedClosed->value)->count(),
            ],
        ]);
    }

    /**
     * Open a new guidance case manually from counselor intake.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', GuidanceCase::class);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'learner_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where('tenant_id', $actor->tenant_id),
            ],
            'priority_level' => ['required', 'string', Rule::in(PriorityLevel::values())],
            'primary_concern_domain' => ['nullable', 'string', Rule::in(ScreeningDomain::values())],
            'initial_note' => ['nullable', 'string', 'max:255'],
        ]);

        $case = DB::transaction(function () use ($actor, $validated): GuidanceCase {
            $case = GuidanceCase::query()->create([
                'tenant_id' => $actor->tenant_id,
                'case_code' => GuidanceCase::generateCode(),
                'learner_id' => (int) $validated['learner_id'],
                'counselor_id' => $actor->getKey(),
                'source' => CaseSource::CounselorIntake->value,
                'priority_level' => $validated['priority_level'],
                'status' => CaseStatus::ScreenedOrReferred->value,
                'primary_concern_domain' => $validated['primary_concern_domain'] ?? null,
                'opened_at' => now(),
            ]);

            CaseStatusLog::query()->create([
                'guidance_case_id' => $case->getKey(),
                'changed_by' => $actor->getKey(),
                'from_status' => null,
                'to_status' => CaseStatus::ScreenedOrReferred->value,
                'note' => trim((string) ($validated['initial_note'] ?? '')) ?: 'Case opened by School Guidance Associate.',
            ]);

            return $case;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Guidance case :code opened.', ['code' => $case->case_code]),
        ]);

        return to_route('cases.show', $case);
    }

    /**
     * Display the complete confidential case workbench for a School Guidance Associate.
     */
    public function show(Request $request, GuidanceCase $guidanceCase): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('cases.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $guidanceCase->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('view', $guidanceCase);

        $guidanceCase->load([
            'learner:id,name,email,student_id_number,grade_level,section',
            'counselor:id,name',
            'consultationSessions.counselor:id,name',
            'interventionPlans.creator:id,name',
            'referrals.referredBy:id,name',
            'statusLogs.actor:id,name',
            'appointments' => fn ($q) => $q->orderByDesc('starts_at')->limit(6),
        ]);

        return Inertia::render('cases/Show', [
            'guidanceCase' => [
                'id' => $guidanceCase->id,
                'case_code' => $guidanceCase->case_code,
                'learner' => [
                    'id' => $guidanceCase->learner->id,
                    'name' => $guidanceCase->learner->name,
                    'email' => $guidanceCase->learner->email,
                    'student_id_number' => $guidanceCase->learner->student_id_number,
                    'grade_level' => $guidanceCase->learner->grade_level,
                    'section' => $guidanceCase->learner->section,
                ],
                'counselor_name' => $guidanceCase->counselor?->name ?? 'Unassigned',
                'source_label' => $guidanceCase->source->label(),
                'priority_level' => $guidanceCase->priority_level->value,
                'priority_label' => $guidanceCase->priority_level->label(),
                'status' => $guidanceCase->status->value,
                'status_label' => $guidanceCase->status->label(),
                'status_step' => $guidanceCase->status->stepOrder(),
                'primary_concern_label' => $guidanceCase->primary_concern_domain?->label() ?? 'General Support',
                'resolution_category' => $guidanceCase->resolution_category,
                'opened_at_display' => $guidanceCase->opened_at->format('M j, Y g:i A'),
                'closed_at_display' => $guidanceCase->closed_at?->format('M j, Y g:i A'),
            ],
            'sessions' => $guidanceCase->consultationSessions->map(fn (ConsultationSession $session): array => [
                'id' => $session->id,
                'counselor_name' => $session->counselor->name,
                'conducted_at_display' => $session->conducted_at->format('M j, Y g:i A'),
                'duration_minutes' => $session->duration_minutes,
                'modality_label' => $session->modality->label(),
                'session_notes' => $session->session_notes,
                'assessment_summary' => $session->assessment_summary,
                'risk_observations' => $session->risk_observations,
            ])->values()->all(),
            'interventions' => $guidanceCase->interventionPlans->map(fn (InterventionPlan $plan): array => [
                'id' => $plan->id,
                'goal' => $plan->goal,
                'strategy' => $plan->strategy,
                'target_date_display' => $plan->target_date?->format('M j, Y'),
                'status' => $plan->status->value,
                'status_label' => $plan->status->label(),
                'outcome_notes' => $plan->outcome_notes,
                'creator_name' => $plan->creator->name,
            ])->values()->all(),
            'referrals' => $guidanceCase->referrals->map(fn ($referral): array => [
                'id' => $referral->id,
                'direction' => $referral->direction->value,
                'direction_label' => $referral->direction->label(),
                'external_agency' => $referral->external_agency,
                'observable_reason' => $referral->observable_reason,
                'urgency_label' => $referral->urgency->label(),
                'status' => $referral->status->value,
                'status_label' => $referral->status->label(),
                'referred_by_name' => $referral->referredBy->name,
                'created_at_display' => $referral->created_at?->format('M j, Y'),
            ])->values()->all(),
            'statusLogs' => $guidanceCase->statusLogs->map(fn (CaseStatusLog $log): array => [
                'id' => $log->id,
                'from_label' => $log->from_status !== null ? (CaseStatus::tryFrom($log->from_status)?->label() ?? $log->from_status) : 'New Case',
                'to_label' => CaseStatus::tryFrom($log->to_status)?->label() ?? $log->to_status,
                'note' => $log->note,
                'actor_name' => $log->actor?->name ?? 'CareLink-AI System',
                'created_at_display' => $log->created_at?->format('M j, Y g:i A'),
            ])->values()->all(),
            'statusOptions' => CaseStatus::options(),
        ]);
    }

    /**
     * Advance or update the case lifecycle stage with an immutable audit entry.
     */
    public function transitionStatus(Request $request, GuidanceCase $guidanceCase): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('cases.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $guidanceCase->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('update', $guidanceCase);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(CaseStatus::values())],
            'note' => ['nullable', 'string', 'max:255'],
            'resolution_category' => ['nullable', 'string', 'max:80'],
        ]);

        if ($guidanceCase->counselor_id === null) {
            $guidanceCase->forceFill(['counselor_id' => $actor->getKey()])->save();
        }

        $nextStatus = CaseStatus::from((string) $validated['status']);
        $guidanceCase->transitionTo(
            nextStatus: $nextStatus,
            actor: $actor,
            note: trim((string) ($validated['note'] ?? '')) ?: null,
            resolutionCategory: trim((string) ($validated['resolution_category'] ?? '')) ?: null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Case :code moved to :status.', [
                'code' => $guidanceCase->case_code,
                'status' => $nextStatus->label(),
            ]),
        ]);

        return back();
    }

    /**
     * Record an encrypted clinical consultation session note under a case.
     */
    public function storeSession(Request $request, GuidanceCase $guidanceCase): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('notes.confidential.create')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $guidanceCase->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('update', $guidanceCase);

        $validated = $request->validate([
            'conducted_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'modality' => ['required', 'string', Rule::in(AppointmentMode::values())],
            'session_notes' => ['required', 'string', 'max:5000'],
            'assessment_summary' => ['nullable', 'string', 'max:3000'],
            'risk_observations' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($actor, $guidanceCase, $validated): void {
            ConsultationSession::query()->create([
                'tenant_id' => $actor->tenant_id,
                'guidance_case_id' => $guidanceCase->getKey(),
                'counselor_id' => $actor->getKey(),
                'conducted_at' => $validated['conducted_at'],
                'duration_minutes' => (int) $validated['duration_minutes'],
                'modality' => $validated['modality'],
                'session_notes' => trim((string) $validated['session_notes']),
                'assessment_summary' => trim((string) ($validated['assessment_summary'] ?? '')) ?: null,
                'risk_observations' => trim((string) ($validated['risk_observations'] ?? '')) ?: null,
            ]);

            if (in_array($guidanceCase->status, [CaseStatus::ScreenedOrReferred, CaseStatus::Scheduled], true)) {
                $guidanceCase->transitionTo(
                    CaseStatus::InitialConsultation,
                    $actor,
                    'Initial consultation session documented.',
                );
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Encrypted consultation session saved.'),
        ]);

        return back();
    }

    /**
     * Add an intervention action plan item under a case.
     */
    public function storeIntervention(Request $request, GuidanceCase $guidanceCase): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('cases.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $guidanceCase->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('update', $guidanceCase);

        $validated = $request->validate([
            'goal' => ['required', 'string', 'max:255'],
            'strategy' => ['required', 'string', 'max:2000'],
            'target_date' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($actor, $guidanceCase, $validated): void {
            InterventionPlan::query()->create([
                'tenant_id' => $actor->tenant_id,
                'guidance_case_id' => $guidanceCase->getKey(),
                'created_by' => $actor->getKey(),
                'goal' => trim((string) $validated['goal']),
                'strategy' => trim((string) $validated['strategy']),
                'target_date' => $validated['target_date'] ?? null,
                'status' => InterventionStatus::InProgress->value,
            ]);

            if ($guidanceCase->status->stepOrder() < CaseStatus::ActiveIntervention->stepOrder()) {
                $guidanceCase->transitionTo(
                    CaseStatus::ActiveIntervention,
                    $actor,
                    'Intervention plan initiated.',
                );
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Intervention plan added.'),
        ]);

        return back();
    }

    /**
     * Update an intervention plan's status and encrypted outcome notes.
     */
    public function updateIntervention(
        Request $request,
        GuidanceCase $guidanceCase,
        InterventionPlan $intervention,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('cases.manage')) {
            abort(403);
        }

        if (
            $actor->tenant_id === null
            || $guidanceCase->tenant_id !== $actor->tenant_id
            || $intervention->guidance_case_id !== $guidanceCase->getKey()
        ) {
            abort(404);
        }

        Gate::authorize('update', $guidanceCase);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(InterventionStatus::values())],
            'outcome_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = InterventionStatus::from((string) $validated['status']);

        $intervention->forceFill([
            'status' => $status->value,
            'outcome_notes' => trim((string) ($validated['outcome_notes'] ?? '')) ?: $intervention->outcome_notes,
            'completed_at' => $status === InterventionStatus::Completed ? ($intervention->completed_at ?? now()) : null,
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Intervention status updated to :status.', ['status' => $status->label()]),
        ]);

        return back();
    }
}
