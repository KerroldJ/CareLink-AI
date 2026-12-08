<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Records\StoreAdvisoryLearnerRequest;
use App\Http\Requests\Records\UpdateLearnerProfileRequest;
use App\Models\ClassSchedule;
use App\Models\ConsultationSession;
use App\Models\GradeLevel;
use App\Models\LearnerProfile;
use App\Models\SchoolActivity;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearnerRecordController extends Controller
{
    /**
     * Display the campus-scoped learner records directory segmented by role.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', LearnerProfile::class);

        /** @var User $actor */
        $actor = $request->user();
        $isAdviser = $actor->isAdviser();

        $search = trim((string) $request->string('search'));
        $rawGradeId = trim((string) $request->string('grade_level_id', 'all'));
        $rawSectionId = trim((string) $request->string('section_id', 'all'));

        $advisorySectionIds = $isAdviser
            ? $actor->advisorySections()->pluck('id')->all()
            : [];

        $baseScope = User::query()
            ->visibleTo($actor)
            ->withRoleFilter(UserRole::Student->value);

        if ($isAdviser) {
            if ($advisorySectionIds === []) {
                $baseScope->whereRaw('1 = 0');
            } else {
                $baseScope->whereIn('section_id', $advisorySectionIds);
            }
        }

        $filteredScope = (clone $baseScope)
            ->when($rawGradeId !== '' && $rawGradeId !== 'all' && is_numeric($rawGradeId), fn ($q) => $q->where('grade_level_id', (int) $rawGradeId))
            ->when($rawSectionId !== '' && $rawSectionId !== 'all' && is_numeric($rawSectionId), fn ($q) => $q->where('section_id', (int) $rawSectionId))
            ->search($search);

        $learners = (clone $filteredScope)
            ->with([
                'learnerProfile:id,user_id,lrn,guardian_name,guardian_phone,parental_consent_signed_at',
                'gradeLevelRecord:id,name,school_level',
                'sectionRecord:id,name',
            ])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (User $learner): array => [
                'id' => $learner->id,
                'name' => $learner->name,
                'email' => $learner->email,
                'student_id_number' => $learner->student_id_number,
                'grade_level_id' => $learner->grade_level_id,
                'section_id' => $learner->section_id,
                'grade_level' => $learner->grade_level,
                'school_level_label' => $learner->gradeLevelRecord?->school_level->shortLabel(),
                'section' => $learner->section,
                'lrn' => $learner->learnerProfile?->lrn,
                'guardian_name' => $learner->learnerProfile?->guardian_name,
                'guardian_phone' => $learner->learnerProfile?->guardian_phone,
                'has_profile' => $learner->learnerProfile !== null,
                'has_parental_consent' => $learner->learnerProfile?->parental_consent_signed_at !== null,
            ]);

        $gradeLevelsQuery = GradeLevel::query()
            ->visibleTo($actor)
            ->with([
                'sections' => fn ($query) => $query
                    ->when($isAdviser, fn ($q) => $q->whereIn('id', $advisorySectionIds === [] ? [-1] : $advisorySectionIds))
                    ->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($isAdviser) {
            $gradeLevelsQuery->whereHas(
                'sections',
                fn ($q) => $q->whereIn('id', $advisorySectionIds === [] ? [-1] : $advisorySectionIds),
            );
        }

        $gradeLevels = $gradeLevelsQuery
            ->get(['id', 'tenant_id', 'name', 'school_level'])
            ->map(fn (GradeLevel $grade): array => [
                'id' => $grade->id,
                'name' => $grade->name,
                'school_level_label' => $grade->school_level->shortLabel(),
                'sections' => $grade->sections
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'name' => $section->name,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        $totalLearners = (clone $baseScope)->count();
        $profilesCompleted = (clone $baseScope)->whereHas('learnerProfile')->count();
        $consentedLearners = (clone $baseScope)
            ->whereHas('learnerProfile', fn ($q) => $q->whereNotNull('parental_consent_signed_at'))
            ->count();

        $advisorySections = $isAdviser
            ? $actor->advisorySections()
                ->with('gradeLevel:id,name')
                ->orderBy('name')
                ->get(['id', 'grade_level_id', 'name'])
                ->map(fn (Section $section): array => [
                    'id' => $section->id,
                    'grade_level_name' => $section->gradeLevel->name,
                    'section_name' => $section->name,
                    'label' => "{$section->gradeLevel->name} · {$section->name}",
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('records/Index', [
            'learners' => $learners,
            'gradeLevels' => $gradeLevels,
            'advisorySections' => $advisorySections,
            'filters' => [
                'search' => $search,
                'grade_level_id' => $rawGradeId !== '' ? $rawGradeId : 'all',
                'section_id' => $rawSectionId !== '' ? $rawSectionId : 'all',
            ],
            'stats' => [
                'total_learners' => $totalLearners,
                'profiles_completed' => $profilesCompleted,
                'consented_learners' => $consentedLearners,
            ],
            'canManageProfiles' => $actor->canManageCampusAcademics() && $actor->can('records.manage'),
            'canEnrollAdvisoryLearners' => $isAdviser && $advisorySections !== [],
            'canViewConfidentialNotes' => $actor->isCounselor() && $actor->can('notes.confidential.view'),
            'isAdviserScope' => $isAdviser,
        ]);
    }

    /**
     * Enroll a new learner directly into one of the acting adviser's assigned sections.
     * The learner is bound permanently to the class section so adviser reassignments keep the class intact.
     */
    public function storeLearner(StoreAdvisoryLearnerRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        /** @var Section $section */
        $section = Section::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('adviser_id', $actor->getKey())
            ->with('gradeLevel:id,name')
            ->findOrFail((int) $validated['section_id']);

        $learner = DB::transaction(function () use ($actor, $section, $validated): User {
            $learner = User::query()->create([
                'tenant_id' => $actor->tenant_id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'student_id_number' => $validated['student_id_number'],
                'grade_level_id' => $section->grade_level_id,
                'section_id' => $section->getKey(),
                'grade_level' => $section->gradeLevel->name,
                'section' => $section->name,
                'password' => $validated['password'],
            ]);

            $learner->forceFill(['email_verified_at' => now()])->save();
            $learner->syncRoles([UserRole::Student->value]);

            return $learner;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Learner ":name" enrolled in :grade · :section.', [
                'name' => $learner->name,
                'grade' => $section->gradeLevel->name,
                'section' => $section->name,
            ]),
        ]);

        return back();
    }

    /**
     * Display the 360-degree digital profile for a specific learner with strict privacy segmentation.
     */
    public function show(Request $request, User $learner): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! ($actor->canManageCampusAcademics() || $actor->isAdviser()) || ! $actor->can('records.view')) {
            abort(403);
        }

        if ($actor->tenant_id === null || ! $learner->isStudent() || $learner->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        if ($actor->isAdviser()) {
            $inAdvisory = $learner->section_id !== null
                && $actor->advisorySections()->whereKey($learner->section_id)->exists();

            if (! $inAdvisory) {
                abort(404);
            }
        }

        $learner->load([
            'tenant:id,name,code,municipality',
            'gradeLevelRecord:id,name,school_level',
            'sectionRecord.adviser:id,name,email',
            'learnerProfile',
        ]);

        $timetable = $learner->section_id !== null
            ? ClassSchedule::query()
                ->where('tenant_id', $learner->tenant_id)
                ->where('section_id', $learner->section_id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn (ClassSchedule $slot): array => [
                    'id' => $slot->id,
                    'day_of_week' => $slot->day_of_week,
                    'start_time' => substr($slot->start_time, 0, 5),
                    'end_time' => substr($slot->end_time, 0, 5),
                    'subject_name' => $slot->subject_name,
                    'teacher_name' => $slot->teacher_name,
                    'is_core_subject' => $slot->is_core_subject,
                ])
                ->values()
                ->all()
            : [];

        $upcomingActivities = SchoolActivity::query()
            ->where('tenant_id', $learner->tenant_id)
            ->where('ends_at', '>=', now())
            ->where(function ($query) use ($learner): void {
                $query->whereNull('grade_level_id')
                    ->orWhere('grade_level_id', $learner->grade_level_id);
            })
            ->where(function ($query) use ($learner): void {
                $query->whereNull('section_id')
                    ->orWhere('section_id', $learner->section_id);
            })
            ->orderBy('starts_at')
            ->limit(6)
            ->get()
            ->map(fn (SchoolActivity $activity): array => [
                'id' => $activity->id,
                'title' => $activity->title,
                'activity_type' => $activity->activity_type->value,
                'activity_type_label' => $activity->activity_type->label(),
                'starts_at' => $activity->starts_at->toIso8601String(),
                'ends_at' => $activity->ends_at->toIso8601String(),
                'blocks_counseling' => $activity->blocks_counseling,
            ])
            ->values()
            ->all();

        $canViewConfidentialNotes = $actor->isCounselor() && $actor->can('notes.confidential.view');

        $confidentialNotes = $canViewConfidentialNotes
            ? ConsultationSession::query()
                ->where('tenant_id', $learner->tenant_id)
                ->whereHas('guidanceCase', fn ($q) => $q->where('learner_id', $learner->getKey()))
                ->with(['counselor:id,name', 'guidanceCase:id,case_code'])
                ->orderByDesc('conducted_at')
                ->limit(10)
                ->get()
                ->map(fn (ConsultationSession $session): array => [
                    'id' => $session->id,
                    'case_id' => $session->guidance_case_id,
                    'case_code' => $session->guidanceCase->case_code,
                    'counselor_name' => $session->counselor->name,
                    'conducted_at_display' => $session->conducted_at->format('M j, Y g:i A'),
                    'duration_minutes' => $session->duration_minutes,
                    'modality_label' => $session->modality->label(),
                    'session_notes' => $session->session_notes,
                    'assessment_summary' => $session->assessment_summary,
                ])
                ->values()
                ->all()
            : null;

        return Inertia::render('records/Show', [
            'learner' => [
                'id' => $learner->id,
                'name' => $learner->name,
                'email' => $learner->email,
                'student_id_number' => $learner->student_id_number,
                'grade_level' => $learner->grade_level,
                'school_level_label' => $learner->gradeLevelRecord?->school_level->label(),
                'section' => $learner->section,
                'adviser' => $learner->sectionRecord?->adviser !== null
                    ? [
                        'id' => $learner->sectionRecord->adviser->id,
                        'name' => $learner->sectionRecord->adviser->name,
                        'email' => $learner->sectionRecord->adviser->email,
                    ]
                    : null,
                'campus' => $learner->tenant !== null
                    ? [
                        'id' => $learner->tenant->id,
                        'name' => $learner->tenant->name,
                        'code' => $learner->tenant->code,
                        'municipality' => $learner->tenant->municipality,
                    ]
                    : null,
            ],
            'profile' => [
                'lrn' => $learner->learnerProfile?->lrn ?? '',
                'birthdate' => $learner->learnerProfile?->birthdate?->format('Y-m-d') ?? '',
                'sex' => $learner->learnerProfile?->sex ?? '',
                'guardian_name' => $learner->learnerProfile?->guardian_name ?? '',
                'guardian_relationship' => $learner->learnerProfile?->guardian_relationship ?? '',
                'guardian_phone' => $learner->learnerProfile?->guardian_phone ?? '',
                'home_address' => $learner->learnerProfile?->home_address ?? '',
                'emergency_contact_notes' => $learner->learnerProfile?->emergency_contact_notes ?? '',
                'has_parental_consent' => $learner->learnerProfile?->parental_consent_signed_at !== null,
                'parental_consent_signed_at' => $learner->learnerProfile?->parental_consent_signed_at?->toIso8601String(),
            ],
            'timetable' => $timetable,
            'upcomingActivities' => $upcomingActivities,
            'canManageProfile' => $actor->canManageCampusAcademics() && $actor->can('records.manage'),
            'canViewConfidentialNotes' => $canViewConfidentialNotes,
            'confidentialNotes' => $confidentialNotes,
        ]);
    }

    /**
     * Create or update a learner's non-clinical demographic & guardian profile.
     */
    public function updateProfile(UpdateLearnerProfileRequest $request, User $learner): RedirectResponse
    {
        $validated = $request->validated();
        $hasConsent = (bool) $validated['has_parental_consent'];
        unset($validated['has_parental_consent']);

        $existingProfile = $learner->learnerProfile;
        $consentTimestamp = $hasConsent
            ? ($existingProfile?->parental_consent_signed_at ?? now())
            : null;

        LearnerProfile::query()->updateOrCreate(
            ['user_id' => $learner->getKey()],
            [
                ...$validated,
                'tenant_id' => $learner->tenant_id,
                'parental_consent_signed_at' => $consentTimestamp,
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Learner profile for :name saved.', ['name' => $learner->name]),
        ]);

        return back();
    }
}
