<?php

namespace App\Http\Controllers;

use App\Enums\CaseSource;
use App\Enums\CaseStatus;
use App\Enums\PriorityLevel;
use App\Enums\ReferralDirection;
use App\Enums\ReferralStatus;
use App\Enums\UserRole;
use App\Models\CaseStatusLog;
use App\Models\GuidanceCase;
use App\Models\GuidanceReferral;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GuidanceReferralController extends Controller
{
    /**
     * Display campus referrals (Counselor inbox + Adviser/Principal/Learner referral tracking).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GuidanceReferral::class);

        /** @var User $actor */
        $actor = $request->user();
        $isCounselor = $actor->isCounselor();
        $isAdviser = $actor->isAdviser();
        $isLearner = $actor->isStudent();

        $referrals = GuidanceReferral::query()
            ->visibleTo($actor)
            ->with([
                'learner:id,name,grade_level,section',
                'referredBy:id,name',
                'guidanceCase:id,case_code',
            ])
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (GuidanceReferral $referral): array => [
                'id' => $referral->id,
                'guidance_case_id' => $referral->guidance_case_id,
                'case_code' => $referral->guidanceCase?->case_code,
                'learner' => [
                    'id' => $referral->learner->id,
                    'name' => $referral->learner->name,
                    'grade_level' => $referral->learner->grade_level,
                    'section' => $referral->learner->section,
                ],
                'direction' => $referral->direction->value,
                'direction_label' => $referral->direction->label(),
                'referred_by_name' => $referral->referredBy->name,
                'external_agency' => $referral->external_agency,
                'observable_reason' => $referral->observable_reason,
                'urgency' => $referral->urgency->value,
                'urgency_label' => $referral->urgency->label(),
                'status' => $referral->status->value,
                'status_label' => $referral->status->label(),
                'outcome_summary' => $referral->outcome_summary,
                'created_at_display' => $referral->created_at?->format('M j, Y g:i A'),
            ]);

        $learnersQuery = User::query()
            ->visibleTo($actor)
            ->withRoleFilter(UserRole::Student->value)
            ->orderBy('name');

        if ($isAdviser) {
            $sectionIds = $actor->advisorySections()->pluck('id')->all();
            $learnersQuery->whereIn('section_id', $sectionIds === [] ? [-1] : $sectionIds);
        } elseif ($isLearner) {
            $learnersQuery->whereKey($actor->getKey());
        }

        $learners = $learnersQuery
            ->get(['id', 'name', 'grade_level', 'section'])
            ->map(fn (User $learner): array => [
                'id' => $learner->id,
                'name' => $learner->name,
                'grade_section' => trim(($learner->grade_level ?? '').' '.($learner->section ? '· '.$learner->section : '')),
            ])
            ->values()
            ->all();

        $openCases = $isCounselor
            ? GuidanceCase::query()
                ->visibleToCounselor($actor)
                ->whereIn('status', CaseStatus::openValues())
                ->with('learner:id,name')
                ->orderByDesc('opened_at')
                ->get(['id', 'case_code', 'learner_id'])
                ->map(fn (GuidanceCase $case): array => [
                    'id' => $case->id,
                    'label' => "{$case->case_code} — {$case->learner->name}",
                    'learner_id' => $case->learner_id,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('referrals/Index', [
            'referrals' => $referrals,
            'learners' => $learners,
            'openCases' => $openCases,
            'canManageReferrals' => $isCounselor && $actor->can('referrals.manage'),
            'isLearnerSelfRequest' => $isLearner,
        ]);
    }

    /**
     * Submit an inbound referral (Adviser/Principal/Learner) or outbound external referral (Counselor).
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', GuidanceReferral::class);

        /** @var User $actor */
        $actor = $request->user();
        $isCounselor = $actor->isCounselor();
        $isAdviser = $actor->isAdviser();
        $isLearner = $actor->isStudent();

        $direction = $isCounselor
            ? ReferralDirection::tryFrom((string) $request->input('direction', ReferralDirection::Outbound->value)) ?? ReferralDirection::Outbound
            : ReferralDirection::Inbound;

        $learnerRule = Rule::exists(User::class, 'id')->where('tenant_id', $actor->tenant_id);

        if ($isAdviser) {
            $advisoryIds = $actor->advisorySections()->pluck('id')->all();
            $learnerRule->whereIn('section_id', $advisoryIds === [] ? [-1] : $advisoryIds);
        }

        $validated = $request->validate([
            'learner_id' => $isLearner ? ['nullable'] : ['required', 'integer', $learnerRule],
            'guidance_case_id' => [
                'nullable',
                'integer',
                Rule::exists(GuidanceCase::class, 'id')->where('tenant_id', $actor->tenant_id),
            ],
            'external_agency' => [
                Rule::requiredIf($direction === ReferralDirection::Outbound),
                'nullable',
                'string',
                'max:160',
            ],
            'observable_reason' => ['required', 'string', 'max:2000'],
            'urgency' => ['required', 'string', Rule::in(PriorityLevel::values())],
        ]);

        $learnerId = $isLearner ? $actor->getKey() : (int) $validated['learner_id'];

        DB::transaction(function () use ($actor, $direction, $learnerId, $validated): void {
            $caseId = $actor->isCounselor() && ! empty($validated['guidance_case_id'])
                ? (int) $validated['guidance_case_id']
                : null;

            $referral = GuidanceReferral::query()->create([
                'tenant_id' => $actor->tenant_id,
                'guidance_case_id' => $caseId,
                'learner_id' => $learnerId,
                'direction' => $direction->value,
                'referred_by_id' => $actor->getKey(),
                'assigned_counselor_id' => $actor->isCounselor() ? $actor->getKey() : null,
                'external_agency' => $direction === ReferralDirection::Outbound
                    ? trim((string) ($validated['external_agency'] ?? ''))
                    : null,
                'observable_reason' => trim((string) $validated['observable_reason']),
                'urgency' => $validated['urgency'],
                'status' => $direction === ReferralDirection::Outbound
                    ? ReferralStatus::InProgress->value
                    : ReferralStatus::Pending->value,
            ]);

            if ($direction === ReferralDirection::Outbound && $caseId !== null) {
                $case = GuidanceCase::query()->find($caseId);
                $case?->transitionTo(
                    CaseStatus::ExternalReferralOrFollowUp,
                    $actor,
                    "Outbound referral initiated to {$referral->external_agency}.",
                );
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $isLearner
                ? __('Your confidential counseling request has been sent to the School Guidance Office.')
                : ($direction === ReferralDirection::Outbound
                    ? __('External specialist referral logged.')
                    : __('Learner referral submitted to the School Guidance Office.')),
        ]);

        return back();
    }

    /**
     * Accept, update, or complete a referral (School Guidance Associate only).
     * Accepting an inbound referral automatically opens a GuidanceCase if none is linked yet.
     */
    public function updateStatus(Request $request, GuidanceReferral $referral): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('referrals.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $referral->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('manage', $referral);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(ReferralStatus::values())],
            'outcome_summary' => ['nullable', 'string', 'max:255'],
        ]);

        $nextStatus = ReferralStatus::from((string) $validated['status']);

        DB::transaction(function () use ($actor, $referral, $nextStatus, $validated): void {
            $caseId = $referral->guidance_case_id;

            if (
                $referral->direction === ReferralDirection::Inbound
                && $nextStatus === ReferralStatus::Accepted
                && $caseId === null
            ) {
                $referral->loadMissing('referredBy.roles');

                $source = match (true) {
                    $referral->referredBy->isStudent() => CaseSource::SelfRequest,
                    $referral->referredBy->isPrincipal() => CaseSource::PrincipalReferral,
                    default => CaseSource::AdviserReferral,
                };

                $case = GuidanceCase::query()->create([
                    'tenant_id' => $actor->tenant_id,
                    'case_code' => GuidanceCase::generateCode(),
                    'learner_id' => $referral->learner_id,
                    'counselor_id' => $actor->getKey(),
                    'source' => $source->value,
                    'priority_level' => $referral->urgency->value,
                    'status' => CaseStatus::ScreenedOrReferred->value,
                    'opened_at' => now(),
                ]);

                CaseStatusLog::query()->create([
                    'guidance_case_id' => $case->getKey(),
                    'changed_by' => $actor->getKey(),
                    'from_status' => null,
                    'to_status' => CaseStatus::ScreenedOrReferred->value,
                    'note' => "Opened from accepted {$source->label()}.",
                ]);

                $caseId = $case->getKey();
            }

            $referral->forceFill([
                'guidance_case_id' => $caseId,
                'assigned_counselor_id' => $referral->assigned_counselor_id ?? $actor->getKey(),
                'status' => $nextStatus->value,
                'outcome_summary' => trim((string) ($validated['outcome_summary'] ?? '')) ?: $referral->outcome_summary,
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Referral marked as :status.', ['status' => $nextStatus->label()]),
        ]);

        return back();
    }
}
