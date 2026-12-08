<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentMode;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PriorityLevel;
use App\Enums\UserRole;
use App\Http\Requests\Appointments\StoreAppointmentRequest;
use App\Http\Requests\Appointments\SuggestAppointmentSlotsRequest;
use App\Http\Requests\Appointments\UpdateAppointmentStatusRequest;
use App\Models\GuidanceAppointment;
use App\Models\User;
use App\Services\Scheduling\ConflictFreeScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GuidanceAppointmentController extends Controller
{
    public function __construct(
        private readonly ConflictFreeScheduler $scheduler,
    ) {}

    /**
     * Display the role-tailored guidance appointments agenda and conflict-free scheduler.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GuidanceAppointment::class);

        /** @var User $actor */
        $actor = $request->user();
        $statusFilter = trim((string) $request->string('status', 'upcoming'));
        $isCounselor = $actor->isCounselor();
        $isPrincipal = $actor->isPrincipal();

        $baseScope = GuidanceAppointment::query()->visibleTo($actor);

        $appointments = (clone $baseScope)
            ->with([
                'learner:id,name,student_id_number,grade_level,section',
                'counselor:id,name',
            ])
            ->when($statusFilter === 'upcoming', fn ($q) => $q->whereIn('status', AppointmentStatus::activeBlockingValues())->where('ends_at', '>=', now()))
            ->when(in_array($statusFilter, AppointmentStatus::values(), true), fn ($q) => $q->where('status', $statusFilter))
            ->orderBy('starts_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (GuidanceAppointment $appointment): array => [
                'id' => $appointment->id,
                'learner' => $isPrincipal
                    ? [
                        'id' => null,
                        'name' => 'Campus Learner (Anonymized)',
                        'grade_level' => $appointment->learner->grade_level,
                        'section' => $appointment->learner->section,
                    ]
                    : [
                        'id' => $appointment->learner->id,
                        'name' => $appointment->learner->name,
                        'grade_level' => $appointment->learner->grade_level,
                        'section' => $appointment->learner->section,
                    ],
                'counselor_name' => $appointment->counselor->name,
                'starts_at' => $appointment->starts_at->toIso8601String(),
                'ends_at' => $appointment->ends_at->toIso8601String(),
                'date_display' => $appointment->starts_at->format('D, M j, Y'),
                'time_display' => $appointment->starts_at->format('g:i A').' – '.$appointment->ends_at->format('g:i A'),
                'status' => $appointment->status->value,
                'status_label' => $appointment->status->label(),
                'appointment_type' => $appointment->appointment_type->value,
                'appointment_type_label' => $appointment->appointment_type->label(),
                'mode' => $appointment->mode->value,
                'mode_label' => $appointment->mode->label(),
                'location' => $appointment->location,
                'slot_rationale' => $appointment->slot_rationale,
                'excuse_pass_code' => $appointment->excuse_pass_code,
                'adviser_notified' => $appointment->adviser_notified_at !== null,
            ]);

        $learners = $isCounselor
            ? User::query()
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
                ->all()
            : [];

        return Inertia::render('appointments/Index', [
            'appointments' => $appointments,
            'learners' => $learners,
            'filters' => [
                'status' => $statusFilter,
            ],
            'prefill' => [
                'learner_id' => $request->string('learner_id')->toString(),
                'submission_id' => $request->string('submission_id')->toString(),
                'priority' => $request->string('priority', PriorityLevel::Moderate->value)->toString(),
            ],
            'stats' => [
                'upcoming' => (clone $baseScope)
                    ->whereIn('status', AppointmentStatus::activeBlockingValues())
                    ->where('ends_at', '>=', now())
                    ->count(),
                'completed' => (clone $baseScope)
                    ->where('status', AppointmentStatus::Completed->value)
                    ->count(),
                'total' => (clone $baseScope)->count(),
            ],
            'canManageAppointments' => $isCounselor && $actor->can('appointments.manage'),
            'isLearnerView' => $actor->isStudent(),
        ]);
    }

    /**
     * Suggest top ranked conflict-free appointment slots for a learner.
     */
    public function suggest(SuggestAppointmentSlotsRequest $request): JsonResponse
    {
        /** @var User $counselor */
        $counselor = $request->user();
        $validated = $request->validated();

        $learner = User::query()
            ->where('tenant_id', $counselor->tenant_id)
            ->findOrFail((int) $validated['learner_id']);

        $priority = PriorityLevel::tryFrom((string) ($validated['priority_level'] ?? '')) ?? PriorityLevel::Moderate;
        $duration = (int) ($validated['duration_minutes'] ?? 45);
        $allowCoreOverride = (bool) ($validated['allow_core_override'] ?? false);

        $slots = $this->scheduler->suggestSlots(
            learner: $learner,
            counselor: $counselor,
            priority: $priority,
            durationMinutes: $duration,
            limit: 4,
            allowCoreOverride: $allowCoreOverride,
        );

        return response()->json([
            'slots' => $slots,
        ]);
    }

    /**
     * Create a new conflict-free guidance appointment and notify learner + class adviser.
     */
    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        /** @var User $counselor */
        $counselor = $request->user();
        $validated = $request->validated();

        $learner = User::query()
            ->where('tenant_id', $counselor->tenant_id)
            ->findOrFail((int) $validated['learner_id']);

        $appointment = $this->scheduler->schedule(
            learner: $learner,
            counselor: $counselor,
            startsAt: CarbonImmutable::parse((string) $validated['starts_at']),
            endsAt: CarbonImmutable::parse((string) $validated['ends_at']),
            type: AppointmentType::from((string) $validated['appointment_type']),
            mode: AppointmentMode::from((string) $validated['mode']),
            location: (string) $validated['location'],
            slotRationale: $validated['slot_rationale'] ?? null,
            screeningSubmissionId: $validated['screening_submission_id'] ?? null,
            parentAppointmentId: $validated['parent_appointment_id'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Appointment scheduled for :name (Excuse Pass: :code).', [
                'name' => $learner->name,
                'code' => $appointment->excuse_pass_code,
            ]),
        ]);

        return back();
    }

    /**
     * Update the status of an existing appointment.
     */
    public function updateStatus(
        UpdateAppointmentStatusRequest $request,
        GuidanceAppointment $appointment,
    ): RedirectResponse {
        $status = AppointmentStatus::from((string) $request->validated('status'));

        $appointment->forceFill(['status' => $status->value])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Appointment status updated to :status.', ['status' => $status->label()]),
        ]);

        return back();
    }
}
