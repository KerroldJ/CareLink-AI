<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\CaseStatus;
use App\Enums\PriorityLevel;
use App\Enums\ReferralStatus;
use App\Enums\UserRole;
use App\Models\ClassSchedule;
use App\Models\GradeLevel;
use App\Models\GuidanceAppointment;
use App\Models\GuidanceCase;
use App\Models\GuidanceReferral;
use App\Models\SchoolActivity;
use App\Models\ScreeningSubmission;
use App\Models\Section;
use App\Models\SelfHelpResource;
use App\Models\SevereCaseAlert;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the role-aware dashboard overview.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $actor->loadMissing(['tenant:id,name,code,address,is_active', 'roles:id,name']);

        $primaryRole = $actor->primaryRole();
        $roleEnum = $primaryRole !== null ? UserRole::tryFrom($primaryRole) : null;
        $role = $roleEnum?->value ?? UserRole::Student->value;
        $roleLabel = $roleEnum?->label() ?? 'Member';

        if ($actor->isAdmin()) {
            return Inertia::render('Dashboard', $this->adminPayload($role, $roleLabel));
        }

        if ($actor->isPrincipal()) {
            return Inertia::render('Dashboard', $this->principalPayload($actor, $role, $roleLabel));
        }

        if ($actor->isRegistrar()) {
            return Inertia::render('Dashboard', $this->registrarPayload($actor, $role, $roleLabel));
        }

        if ($actor->isCounselor()) {
            return Inertia::render('Dashboard', $this->counselorPayload($actor, $role, $roleLabel));
        }

        if ($actor->isAdviser()) {
            return Inertia::render('Dashboard', $this->adviserPayload($actor, $role, $roleLabel));
        }

        return Inertia::render('Dashboard', $this->studentPayload($actor, $role, $roleLabel));
    }

    /**
     * Build dashboard data for a global system administrator.
     *
     * @return array<string, mixed>
     */
    private function adminPayload(string $role, string $roleLabel): array
    {
        $totalCampuses = Tenant::query()->count();
        $activeCampuses = Tenant::query()->where('is_active', true)->count();

        $totalUsers = User::query()->count();
        $principals = User::query()->withRoleFilter(UserRole::Principal->value)->count();
        $counselors = User::query()->withRoleFilter(UserRole::Counselor->value)->count();
        $students = User::query()->withRoleFilter(UserRole::Student->value)->count();
        $assignedStudents = User::query()
            ->withRoleFilter(UserRole::Student->value)
            ->whereNotNull('grade_level_id')
            ->whereNotNull('section_id')
            ->count();

        $campusesOverview = Tenant::query()
            ->withCount(['users', 'principals', 'counselors', 'students'])
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name', 'code', 'is_active'])
            ->map(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'code' => $tenant->code,
                'is_active' => $tenant->is_active,
                'users_count' => (int) $tenant->users_count,
                'principals_count' => (int) $tenant->principals_count,
                'counselors_count' => (int) $tenant->counselors_count,
                'students_count' => (int) $tenant->students_count,
            ])
            ->values()
            ->all();

        $recentUsers = User::query()
            ->with(['tenant:id,name,code', 'roles:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (User $user): array => $this->formatRecentUser($user))
            ->values()
            ->all();

        $roleDistribution = array_map(
            static fn (UserRole $userRole): array => [
                'role' => $userRole->value,
                'label' => $userRole->label(),
                'count' => User::query()->withRoleFilter($userRole->value)->count(),
            ],
            UserRole::cases(),
        );

        $campusBreakdown = Tenant::query()
            ->withCount(['users', 'principals', 'counselors', 'students'])
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'code'])
            ->map(function (Tenant $tenant): array {
                $total = (int) $tenant->users_count;
                $studentsCount = (int) $tenant->students_count;
                $principalsCount = (int) $tenant->principals_count;
                $counselorsCount = (int) $tenant->counselors_count;
                $otherStaff = max(0, $total - $studentsCount - $principalsCount - $counselorsCount);

                return [
                    'code' => $tenant->code,
                    'name' => $tenant->name,
                    'students' => $studentsCount,
                    'principals' => $principalsCount,
                    'counselors' => $counselorsCount,
                    'other_staff' => $otherStaff,
                    'total' => $total,
                ];
            })
            ->values()
            ->all();

        $activityTrend = $this->buildSevenDayActivityTrend();

        return [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'campus' => null,
            'stats' => [
                'campuses_total' => $totalCampuses,
                'campuses_active' => $activeCampuses,
                'campuses_inactive' => max(0, $totalCampuses - $activeCampuses),
                'users_total' => $totalUsers,
                'principals' => $principals,
                'counselors' => $counselors,
                'students' => $students,
                'assigned_students' => $assignedStudents,
                'unassigned_students' => max(0, $students - $assignedStudents),
                'grade_levels' => 0,
                'sections' => 0,
            ],
            'campusesOverview' => $campusesOverview,
            'adminCharts' => [
                'roleDistribution' => $roleDistribution,
                'campusBreakdown' => $campusBreakdown,
                'activityTrend' => $activityTrend,
            ],
            'academicOverview' => [],
            'recentUsers' => $recentUsers,
            'highlights' => [
                'open_severe_alerts' => SevereCaseAlert::query()->whereNull('acknowledged_at')->count(),
                'total_screenings' => ScreeningSubmission::query()->count(),
                'open_cases' => GuidanceCase::query()->whereIn('status', CaseStatus::openValues())->count(),
                'appointments_completed' => GuidanceAppointment::query()->where('status', AppointmentStatus::Completed->value)->count(),
                'unreviewed_triage' => 0,
                'urgent_triage' => 0,
                'upcoming_appointments' => 0,
                'pending_referrals' => 0,
            ],
            'upcomingPasses' => [],
            'learnerHub' => null,
        ];
    }

    /**
     * Build campus-scoped dashboard data for a school principal.
     *
     * @return array<string, mixed>
     */
    private function principalPayload(User $actor, string $role, string $roleLabel): array
    {
        $campusUsers = User::query()->visibleTo($actor);
        $totalUsers = (clone $campusUsers)->count();
        $principals = (clone $campusUsers)->withRoleFilter(UserRole::Principal->value)->count();
        $counselors = (clone $campusUsers)->withRoleFilter(UserRole::Counselor->value)->count();
        $students = (clone $campusUsers)->withRoleFilter(UserRole::Student->value)->count();
        $assignedStudents = (clone $campusUsers)
            ->withRoleFilter(UserRole::Student->value)
            ->whereNotNull('grade_level_id')
            ->whereNotNull('section_id')
            ->count();

        $gradeLevelsCount = GradeLevel::query()->visibleTo($actor)->count();
        $sectionsCount = Section::query()->visibleTo($actor)->count();

        $recentUsers = (clone $campusUsers)
            ->with(['tenant:id,name,code', 'roles:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (User $user): array => $this->formatRecentUser($user))
            ->values()
            ->all();

        return [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'campus' => $this->formatCampus($actor->tenant),
            'stats' => [
                'campuses_total' => 0,
                'campuses_active' => 0,
                'campuses_inactive' => 0,
                'users_total' => $totalUsers,
                'principals' => $principals,
                'counselors' => $counselors,
                'students' => $students,
                'assigned_students' => $assignedStudents,
                'unassigned_students' => max(0, $students - $assignedStudents),
                'grade_levels' => $gradeLevelsCount,
                'sections' => $sectionsCount,
            ],
            'campusesOverview' => [],
            'tenantCharts' => $this->buildTenantCharts($actor, includeGuidanceActivity: true),
            'academicOverview' => $this->academicOverviewFor($actor),
            'recentUsers' => $recentUsers,
            'highlights' => [
                'open_severe_alerts' => SevereCaseAlert::query()->where('tenant_id', $actor->tenant_id)->whereNull('acknowledged_at')->count(),
                'total_screenings' => ScreeningSubmission::query()->where('tenant_id', $actor->tenant_id)->count(),
                'open_cases' => GuidanceCase::query()->where('tenant_id', $actor->tenant_id)->whereIn('status', CaseStatus::openValues())->count(),
                'appointments_completed' => GuidanceAppointment::query()->where('tenant_id', $actor->tenant_id)->where('status', AppointmentStatus::Completed->value)->count(),
                'unreviewed_triage' => 0,
                'urgent_triage' => 0,
                'upcoming_appointments' => 0,
                'pending_referrals' => 0,
            ],
            'upcomingPasses' => [],
            'learnerHub' => null,
        ];
    }

    /**
     * Build non-confidential campus academic & roster dashboard data for a school registrar.
     *
     * @return array<string, mixed>
     */
    private function registrarPayload(User $actor, string $role, string $roleLabel): array
    {
        $campusUsers = User::query()->visibleTo($actor);
        $totalUsers = (clone $campusUsers)->count();
        $advisers = (clone $campusUsers)->withRoleFilter(UserRole::Adviser->value)->count();
        $students = (clone $campusUsers)->withRoleFilter(UserRole::Student->value)->count();
        $assignedStudents = (clone $campusUsers)
            ->withRoleFilter(UserRole::Student->value)
            ->whereNotNull('grade_level_id')
            ->whereNotNull('section_id')
            ->count();

        $gradeLevelsCount = GradeLevel::query()->visibleTo($actor)->count();
        $sectionsCount = Section::query()->visibleTo($actor)->count();

        $recentUsers = (clone $campusUsers)
            ->with(['tenant:id,name,code', 'roles:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (User $user): array => $this->formatRecentUser($user))
            ->values()
            ->all();

        return [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'campus' => $this->formatCampus($actor->tenant),
            'stats' => [
                'campuses_total' => 0,
                'campuses_active' => 0,
                'campuses_inactive' => 0,
                'users_total' => $totalUsers,
                'principals' => 0,
                'counselors' => $advisers,
                'students' => $students,
                'assigned_students' => $assignedStudents,
                'unassigned_students' => max(0, $students - $assignedStudents),
                'grade_levels' => $gradeLevelsCount,
                'sections' => $sectionsCount,
            ],
            'campusesOverview' => [],
            'tenantCharts' => $this->buildTenantCharts($actor, includeGuidanceActivity: false),
            'academicOverview' => $this->academicOverviewFor($actor),
            'recentUsers' => $recentUsers,
            'highlights' => [
                'open_severe_alerts' => 0,
                'total_screenings' => 0,
                'open_cases' => 0,
                'appointments_completed' => 0,
                'unreviewed_triage' => 0,
                'urgent_triage' => 0,
                'upcoming_appointments' => 0,
                'pending_referrals' => 0,
            ],
            'upcomingPasses' => [],
            'learnerHub' => null,
        ];
    }

    /**
     * Build campus-scoped dashboard data for a guidance counselor.
     *
     * @return array<string, mixed>
     */
    private function counselorPayload(User $actor, string $role, string $roleLabel): array
    {
        $campusStudents = User::query()
            ->visibleTo($actor)
            ->withRoleFilter(UserRole::Student->value);

        $students = (clone $campusStudents)->count();
        $assignedStudents = (clone $campusStudents)
            ->whereNotNull('grade_level_id')
            ->whereNotNull('section_id')
            ->count();

        $gradeLevelsCount = GradeLevel::query()->visibleTo($actor)->count();
        $sectionsCount = Section::query()->visibleTo($actor)->count();

        $recentStudents = (clone $campusStudents)
            ->with(['tenant:id,name,code', 'roles:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (User $user): array => $this->formatRecentUser($user))
            ->values()
            ->all();

        return [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'campus' => $this->formatCampus($actor->tenant),
            'stats' => [
                'campuses_total' => 0,
                'campuses_active' => 0,
                'campuses_inactive' => 0,
                'users_total' => $students,
                'principals' => 0,
                'counselors' => 0,
                'students' => $students,
                'assigned_students' => $assignedStudents,
                'unassigned_students' => max(0, $students - $assignedStudents),
                'grade_levels' => $gradeLevelsCount,
                'sections' => $sectionsCount,
            ],
            'campusesOverview' => [],
            'tenantCharts' => $this->buildTenantCharts($actor, includeGuidanceActivity: true),
            'academicOverview' => $this->academicOverviewFor($actor),
            'recentUsers' => $recentStudents,
            'highlights' => [
                'open_severe_alerts' => SevereCaseAlert::query()->where('tenant_id', $actor->tenant_id)->whereNull('acknowledged_at')->count(),
                'total_screenings' => ScreeningSubmission::query()->where('tenant_id', $actor->tenant_id)->count(),
                'open_cases' => GuidanceCase::query()->where('tenant_id', $actor->tenant_id)->whereIn('status', CaseStatus::openValues())->count(),
                'appointments_completed' => GuidanceAppointment::query()->where('tenant_id', $actor->tenant_id)->where('status', AppointmentStatus::Completed->value)->count(),
                'unreviewed_triage' => ScreeningSubmission::query()->where('tenant_id', $actor->tenant_id)->whereNull('reviewed_at')->count(),
                'urgent_triage' => ScreeningSubmission::query()->where('tenant_id', $actor->tenant_id)->whereNull('reviewed_at')->where('priority_level', PriorityLevel::HighUrgent->value)->count(),
                'upcoming_appointments' => GuidanceAppointment::query()->where('tenant_id', $actor->tenant_id)->whereIn('status', AppointmentStatus::activeBlockingValues())->where('ends_at', '>=', now())->count(),
                'pending_referrals' => GuidanceReferral::query()->where('tenant_id', $actor->tenant_id)->where('status', ReferralStatus::Pending->value)->count(),
            ],
            'upcomingPasses' => [],
            'learnerHub' => null,
        ];
    }

    /**
     * Build campus-scoped dashboard data for a class adviser (strictly non-confidential).
     *
     * @return array<string, mixed>
     */
    private function adviserPayload(User $actor, string $role, string $roleLabel): array
    {
        $advisorySections = $actor->advisorySections()
            ->with('gradeLevel:id,name')
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $sectionIds = $advisorySections->pluck('id')->all();

        $advisoryStudentsCount = $sectionIds !== []
            ? User::query()
                ->visibleTo($actor)
                ->withRoleFilter(UserRole::Student->value)
                ->whereIn('section_id', $sectionIds)
                ->count()
            : 0;

        $recentAdvisoryLearners = $sectionIds !== []
            ? User::query()
                ->visibleTo($actor)
                ->withRoleFilter(UserRole::Student->value)
                ->whereIn('section_id', $sectionIds)
                ->with(['tenant:id,name,code', 'roles:id,name'])
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (User $user): array => $this->formatRecentUser($user))
                ->values()
                ->all()
            : [];

        return [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'campus' => $this->formatCampus($actor->tenant),
            'stats' => [
                'campuses_total' => 0,
                'campuses_active' => 0,
                'campuses_inactive' => 0,
                'users_total' => $advisoryStudentsCount,
                'principals' => 0,
                'counselors' => 0,
                'students' => $advisoryStudentsCount,
                'assigned_students' => $advisoryStudentsCount,
                'unassigned_students' => 0,
                'grade_levels' => $advisorySections->pluck('grade_level_id')->unique()->count(),
                'sections' => $advisorySections->count(),
            ],
            'campusesOverview' => [],
            'academicOverview' => $advisorySections
                ->groupBy('grade_level_id')
                ->map(function ($sections): array {
                    /** @var Section $first */
                    $first = $sections->first();

                    return [
                        'id' => $first->grade_level_id,
                        'name' => $first->gradeLevel?->name ?? 'Advisory Class',
                        'sections_count' => $sections->count(),
                        'students_count' => (int) $sections->sum('students_count'),
                        'sections' => $sections
                            ->map(fn (Section $section): array => [
                                'id' => $section->id,
                                'name' => $section->name,
                                'students_count' => (int) $section->students_count,
                            ])
                            ->values()
                            ->all(),
                    ];
                })
                ->values()
                ->all(),
            'recentUsers' => $recentAdvisoryLearners,
            'highlights' => [
                'open_severe_alerts' => 0,
                'total_screenings' => 0,
                'open_cases' => 0,
                'appointments_completed' => 0,
                'unreviewed_triage' => 0,
                'urgent_triage' => 0,
                'upcoming_appointments' => 0,
                'pending_referrals' => 0,
            ],
            'upcomingPasses' => $sectionIds !== []
                ? GuidanceAppointment::query()
                    ->where('tenant_id', $actor->tenant_id)
                    ->whereIn('status', AppointmentStatus::activeBlockingValues())
                    ->where('ends_at', '>=', now())
                    ->whereHas('learner', fn ($q) => $q->whereIn('section_id', $sectionIds))
                    ->with('learner:id,name,grade_level,section')
                    ->orderBy('starts_at')
                    ->limit(4)
                    ->get()
                    ->map(fn (GuidanceAppointment $appt): array => [
                        'id' => $appt->id,
                        'excuse_pass_code' => $appt->excuse_pass_code,
                        'learner_name' => $appt->learner->name,
                        'date_display' => $appt->starts_at->format('M j, Y'),
                        'time_display' => $appt->starts_at->format('g:i A').'–'.$appt->ends_at->format('g:i A'),
                    ])
                    ->values()
                    ->all()
                : [],
            'learnerHub' => null,
        ];
    }

    /**
     * Build campus-scoped dashboard data for a student or unassigned user.
     *
     * @return array<string, mixed>
     */
    private function studentPayload(User $actor, string $role, string $roleLabel): array
    {
        $actor->loadMissing([
            'gradeLevelRecord:id,school_level',
            'sectionRecord:id,adviser_id',
            'sectionRecord.adviser:id,name',
        ]);
        $band = $actor->gradeLevelRecord?->school_level->value;

        $upcomingAppointmentsQuery = GuidanceAppointment::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('learner_id', $actor->getKey())
            ->whereIn('status', AppointmentStatus::activeBlockingValues())
            ->where('ends_at', '>=', now());

        $upcomingAppointmentsCount = (clone $upcomingAppointmentsQuery)->count();

        $upcomingAppointments = $upcomingAppointmentsQuery
            ->with('counselor:id,name')
            ->orderBy('starts_at')
            ->limit(5)
            ->get()
            ->map(fn (GuidanceAppointment $appt): array => [
                'id' => $appt->id,
                'date_display' => $appt->starts_at->format('D, M j, Y'),
                'time_display' => $appt->starts_at->format('g:i A').'–'.$appt->ends_at->format('g:i A'),
                'location' => $appt->location,
                'excuse_pass_code' => $appt->excuse_pass_code,
                'counselor_name' => $appt->counselor->name,
                'mode_label' => $appt->mode->label(),
                'type_label' => $appt->appointment_type->label(),
                'status' => $appt->status->value,
                'status_label' => $appt->status->label(),
            ])
            ->values()
            ->all();

        $completedAppointmentsCount = GuidanceAppointment::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('learner_id', $actor->getKey())
            ->where('status', AppointmentStatus::Completed->value)
            ->count();

        $checkInsQuery = ScreeningSubmission::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('learner_id', $actor->getKey());

        $checkInsCount = (clone $checkInsQuery)->count();
        $latestCheckIn = (clone $checkInsQuery)
            ->latest('submitted_at')
            ->first(['id', 'submitted_at']);

        $referralsQuery = GuidanceReferral::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('referred_by_id', $actor->getKey());

        $totalReferralsCount = (clone $referralsQuery)->count();
        $activeReferralsCount = (clone $referralsQuery)
            ->whereIn('status', [
                ReferralStatus::Pending->value,
                ReferralStatus::Accepted->value,
                ReferralStatus::InProgress->value,
            ])
            ->count();

        $recentReferrals = (clone $referralsQuery)
            ->with('assignedCounselor:id,name')
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (GuidanceReferral $referral): array => [
                'id' => $referral->id,
                'status' => $referral->status->value,
                'status_label' => $referral->status->label(),
                'urgency_label' => $referral->urgency->label(),
                'counselor_name' => $referral->assignedCounselor?->name,
                'created_at_display' => $referral->created_at?->format('M j, Y'),
            ])
            ->values()
            ->all();

        $todayIso = now()->dayOfWeekIso;
        $targetDay = $todayIso <= 5 ? $todayIso : 1;
        $dayNames = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
        ];

        $scheduleItems = $actor->section_id !== null
            ? ClassSchedule::query()
                ->where('tenant_id', $actor->tenant_id)
                ->where('section_id', $actor->section_id)
                ->where('day_of_week', $targetDay)
                ->orderBy('start_time')
                ->get(['id', 'start_time', 'end_time', 'subject_name', 'teacher_name', 'is_core_subject'])
                ->map(fn (ClassSchedule $item): array => [
                    'id' => $item->id,
                    'time_display' => Carbon::createFromFormat('H:i:s', strlen($item->start_time) === 5 ? $item->start_time.':00' : $item->start_time)->format('g:i A')
                        .'–'
                        .Carbon::createFromFormat('H:i:s', strlen($item->end_time) === 5 ? $item->end_time.':00' : $item->end_time)->format('g:i A'),
                    'subject_name' => $item->subject_name,
                    'teacher_name' => $item->teacher_name,
                    'is_core_subject' => $item->is_core_subject,
                ])
                ->values()
                ->all()
            : [];

        $upcomingActivities = $actor->tenant_id !== null
            ? SchoolActivity::query()
                ->where('tenant_id', $actor->tenant_id)
                ->where('ends_at', '>=', now())
                ->where(function ($query) use ($actor): void {
                    $query->whereNull('grade_level_id');
                    if ($actor->grade_level_id !== null) {
                        $query->orWhere('grade_level_id', $actor->grade_level_id);
                    }
                })
                ->where(function ($query) use ($actor): void {
                    $query->whereNull('section_id');
                    if ($actor->section_id !== null) {
                        $query->orWhere('section_id', $actor->section_id);
                    }
                })
                ->orderBy('starts_at')
                ->limit(4)
                ->get(['id', 'title', 'activity_type', 'starts_at', 'ends_at', 'blocks_counseling'])
                ->map(fn (SchoolActivity $activity): array => [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'type_label' => $activity->activity_type->label(),
                    'date_display' => $activity->starts_at->format('M j, Y'),
                    'time_display' => $activity->starts_at->format('g:i A').'–'.$activity->ends_at->format('g:i A'),
                    'blocks_counseling' => $activity->blocks_counseling,
                ])
                ->values()
                ->all()
            : [];

        $featuredResources = SelfHelpResource::query()
            ->where('is_published', true)
            ->when($band !== null, fn ($q) => $q->whereIn('school_level', ['all', $band]))
            ->orderByDesc('is_featured')
            ->limit(4)
            ->get(['id', 'title', 'category', 'summary', 'reading_minutes'])
            ->map(fn (SelfHelpResource $res): array => [
                'id' => $res->id,
                'title' => $res->title,
                'category_label' => $res->category->label(),
                'summary' => $res->summary,
                'reading_minutes' => $res->reading_minutes,
            ])
            ->values()
            ->all();

        return [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'campus' => $this->formatCampus($actor->tenant),
            'stats' => [
                'campuses_total' => 0,
                'campuses_active' => 0,
                'campuses_inactive' => 0,
                'users_total' => 0,
                'principals' => 0,
                'counselors' => 0,
                'students' => 0,
                'assigned_students' => 0,
                'unassigned_students' => 0,
                'grade_levels' => 0,
                'sections' => 0,
            ],
            'campusesOverview' => [],
            'academicOverview' => [],
            'recentUsers' => [],
            'highlights' => [
                'open_severe_alerts' => 0,
                'total_screenings' => $checkInsCount,
                'open_cases' => 0,
                'appointments_completed' => $completedAppointmentsCount,
                'unreviewed_triage' => 0,
                'urgent_triage' => 0,
                'upcoming_appointments' => $upcomingAppointmentsCount,
                'pending_referrals' => $activeReferralsCount,
            ],
            'upcomingPasses' => [],
            'learnerHub' => [
                'metrics' => [
                    'upcoming_appointments' => $upcomingAppointmentsCount,
                    'completed_appointments' => $completedAppointmentsCount,
                    'check_ins_count' => $checkInsCount,
                    'last_check_in_human' => $latestCheckIn?->submitted_at?->diffForHumans(),
                    'active_referrals' => $activeReferralsCount,
                    'total_referrals' => $totalReferralsCount,
                    'today_classes_count' => count($scheduleItems),
                ],
                'placement' => [
                    'adviser_name' => $actor->sectionRecord?->adviser?->name,
                    'school_level_label' => $actor->gradeLevelRecord?->school_level?->label(),
                ],
                'todaySchedule' => [
                    'day_label' => $dayNames[$targetDay],
                    'is_today' => $todayIso <= 5,
                    'items' => $scheduleItems,
                ],
                'upcomingAppointments' => $upcomingAppointments,
                'recentReferrals' => $recentReferrals,
                'upcomingActivities' => $upcomingActivities,
                'featuredResources' => $featuredResources,
            ],
        ];
    }

    /**
     * Fetch up to six grade levels with section and student counts for the actor's campus.
     *
     * @return list<array{
     *     id: int,
     *     name: string,
     *     sections_count: int,
     *     students_count: int,
     *     sections: list<array{id: int, name: string, students_count: int}>
     * }>
     */
    private function academicOverviewFor(User $actor): array
    {
        return GradeLevel::query()
            ->visibleTo($actor)
            ->with([
                'sections' => fn ($query) => $query->withCount('students')->orderBy('name'),
            ])
            ->withCount(['sections', 'students'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(6)
            ->get()
            ->map(fn (GradeLevel $gradeLevel): array => [
                'id' => $gradeLevel->id,
                'name' => $gradeLevel->name,
                'sections_count' => (int) $gradeLevel->sections_count,
                'students_count' => (int) $gradeLevel->students_count,
                'sections' => $gradeLevel->sections
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'name' => $section->name,
                        'students_count' => (int) $section->students_count,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Format a user record for recent account lists.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     role: string|null,
     *     role_label: string,
     *     tenant_name: string|null,
     *     tenant_code: string|null,
     *     student_id_number: string|null,
     *     employee_id: string|null,
     *     grade_level: string|null,
     *     section: string|null,
     *     created_at_human: string|null
     * }
     */
    private function formatRecentUser(User $user): array
    {
        $primaryRole = $user->primaryRole();
        $roleEnum = $primaryRole !== null ? UserRole::tryFrom($primaryRole) : null;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $primaryRole,
            'role_label' => $roleEnum?->label() ?? 'Unassigned',
            'tenant_name' => $user->tenant?->name,
            'tenant_code' => $user->tenant?->code,
            'student_id_number' => $user->student_id_number,
            'employee_id' => $user->employee_id,
            'grade_level' => $user->grade_level,
            'section' => $user->section,
            'created_at_human' => $user->created_at?->diffForHumans(),
        ];
    }

    /**
     * Format a campus summary for the dashboard header.
     *
     * @return array{id: int, name: string, code: string, address: string|null, is_active: bool}|null
     */
    private function formatCampus(?Tenant $tenant): ?array
    {
        if ($tenant === null) {
            return null;
        }

        return [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'code' => $tenant->code,
            'address' => $tenant->address,
            'is_active' => $tenant->is_active,
        ];
    }

    /**
     * Build campus-scoped chart datasets for principal, registrar, and counselor dashboards.
     *
     * @return array{
     *     gradeEnrollment: list<array{name: string, students: int, sections: int}>,
     *     roleDistribution: list<array{role: string, label: string, count: int}>,
     *     activityTrend: array{labels: list<string>, screenings: list<int>, cases: list<int>, appointments: list<int>}|null
     * }
     */
    private function buildTenantCharts(User $actor, bool $includeGuidanceActivity): array
    {
        $gradeEnrollment = GradeLevel::query()
            ->visibleTo($actor)
            ->withCount(['sections', 'students'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (GradeLevel $gradeLevel): array => [
                'name' => $gradeLevel->name,
                'students' => (int) $gradeLevel->students_count,
                'sections' => (int) $gradeLevel->sections_count,
            ])
            ->values()
            ->all();

        $campusRoles = [
            UserRole::Principal,
            UserRole::Registrar,
            UserRole::Counselor,
            UserRole::Adviser,
            UserRole::Student,
        ];

        $roleDistribution = array_map(
            static fn (UserRole $userRole): array => [
                'role' => $userRole->value,
                'label' => $userRole->label(),
                'count' => User::query()
                    ->visibleTo($actor)
                    ->withRoleFilter($userRole->value)
                    ->count(),
            ],
            $campusRoles,
        );

        return [
            'gradeEnrollment' => $gradeEnrollment,
            'roleDistribution' => $roleDistribution,
            'activityTrend' => $includeGuidanceActivity && $actor->tenant_id !== null
                ? $this->buildSevenDayActivityTrend((int) $actor->tenant_id)
                : null,
        ];
    }

    /**
     * Build a 7-day activity trend for admin (all campuses) or a single campus tenant.
     *
     * @return array{
     *     labels: list<string>,
     *     screenings: list<int>,
     *     cases: list<int>,
     *     appointments: list<int>
     * }
     */
    private function buildSevenDayActivityTrend(?int $tenantId = null): array
    {
        $start = Carbon::today()->subDays(6)->startOfDay();
        $dayKeys = [];
        $labels = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $start->copy()->addDays($offset);
            $dayKeys[] = $date->toDateString();
            $labels[] = $date->format('M j');
        }

        $screeningCounts = array_fill_keys($dayKeys, 0);
        $caseCounts = array_fill_keys($dayKeys, 0);
        $appointmentCounts = array_fill_keys($dayKeys, 0);

        ScreeningSubmission::query()
            ->when($tenantId !== null, fn ($query) => $query->where('tenant_id', $tenantId))
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->each(function (ScreeningSubmission $item) use (&$screeningCounts): void {
                $key = $item->created_at?->toDateString();
                if ($key !== null && isset($screeningCounts[$key])) {
                    $screeningCounts[$key]++;
                }
            });

        GuidanceCase::query()
            ->when($tenantId !== null, fn ($query) => $query->where('tenant_id', $tenantId))
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->each(function (GuidanceCase $item) use (&$caseCounts): void {
                $key = $item->created_at?->toDateString();
                if ($key !== null && isset($caseCounts[$key])) {
                    $caseCounts[$key]++;
                }
            });

        GuidanceAppointment::query()
            ->when($tenantId !== null, fn ($query) => $query->where('tenant_id', $tenantId))
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->each(function (GuidanceAppointment $item) use (&$appointmentCounts): void {
                $key = $item->created_at?->toDateString();
                if ($key !== null && isset($appointmentCounts[$key])) {
                    $appointmentCounts[$key]++;
                }
            });

        return [
            'labels' => $labels,
            'screenings' => array_values($screeningCounts),
            'cases' => array_values($caseCounts),
            'appointments' => array_values($appointmentCounts),
        ];
    }
}
