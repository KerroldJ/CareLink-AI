<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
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
            'academicOverview' => [],
            'recentUsers' => $recentUsers,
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
            'academicOverview' => $this->academicOverviewFor($actor),
            'recentUsers' => $recentUsers,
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
            'academicOverview' => $this->academicOverviewFor($actor),
            'recentUsers' => $recentStudents,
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
        ];
    }

    /**
     * Build campus-scoped dashboard data for a student or unassigned user.
     *
     * @return array<string, mixed>
     */
    private function studentPayload(User $actor, string $role, string $roleLabel): array
    {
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
}
