<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Users\ResetUserPasswordRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Display the campus-scoped or global user management directory.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();
        $isAdmin = $actor->isAdmin();
        $currentTenant = Tenant::current();

        $search = trim((string) $request->string('search'));
        $role = trim((string) $request->string('role', 'all'));
        $rawTenantFilter = trim((string) $request->string('tenant_id', ''));

        $effectiveTenantId = null;

        if ($isAdmin) {
            if ($rawTenantFilter !== '' && $rawTenantFilter !== 'all' && is_numeric($rawTenantFilter)) {
                $effectiveTenantId = (int) $rawTenantFilter;
            } elseif ($rawTenantFilter === '' && $currentTenant !== null) {
                $effectiveTenantId = $currentTenant->getKey();
            }
        } else {
            $effectiveTenantId = $actor->tenant_id;
        }

        $baseScope = User::query()->visibleTo($actor, $isAdmin ? null : $currentTenant);

        if ($isAdmin && $effectiveTenantId !== null) {
            $baseScope->where('tenant_id', $effectiveTenantId);
        }

        $users = (clone $baseScope)
            ->with(['tenant:id,name,code', 'roles:id,name'])
            ->search($search)
            ->withRoleFilter($role)
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (User $managedUser) use ($actor): array {
                $primaryRole = $managedUser->primaryRole();
                $roleEnum = $primaryRole !== null ? UserRole::tryFrom($primaryRole) : null;

                return [
                    'id' => $managedUser->id,
                    'tenant_id' => $managedUser->tenant_id,
                    'tenant' => $managedUser->tenant !== null
                        ? [
                            'id' => $managedUser->tenant->id,
                            'name' => $managedUser->tenant->name,
                            'code' => $managedUser->tenant->code,
                        ]
                        : null,
                    'name' => $managedUser->name,
                    'email' => $managedUser->email,
                    'student_id_number' => $managedUser->student_id_number,
                    'employee_id' => $managedUser->employee_id,
                    'grade_level_id' => $managedUser->grade_level_id,
                    'section_id' => $managedUser->section_id,
                    'grade_level' => $managedUser->grade_level,
                    'section' => $managedUser->section,
                    'role' => $primaryRole,
                    'role_label' => $roleEnum?->label() ?? 'Unassigned',
                    'is_approved' => (bool) $managedUser->is_approved,
                    'email_verified_at' => $managedUser->email_verified_at?->toISOString(),
                    'created_at' => $managedUser->created_at?->toISOString(),
                    'can_update' => $actor->can('update', $managedUser),
                    'can_delete' => $actor->can('delete', $managedUser),
                    'can_impersonate' => $actor->can('impersonate', $managedUser),
                ];
            });

        $campuses = $isAdmin
            ? Tenant::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'is_active'])
                ->map(fn (Tenant $tenant): array => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'code' => $tenant->code,
                    'is_active' => $tenant->is_active,
                ])
                ->all()
            : ($actor->tenant !== null
                ? [[
                    'id' => $actor->tenant->id,
                    'name' => $actor->tenant->name,
                    'code' => $actor->tenant->code,
                    'is_active' => $actor->tenant->is_active,
                ]]
                : []);

        $gradeLevels = GradeLevel::query()
            ->visibleTo($actor)
            ->with(['sections:id,grade_level_id,name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'tenant_id', 'name', 'sort_order'])
            ->map(fn (GradeLevel $gradeLevel): array => [
                'id' => $gradeLevel->id,
                'tenant_id' => $gradeLevel->tenant_id,
                'name' => $gradeLevel->name,
                'sections' => $gradeLevel->sections
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'name' => $section->name,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => in_array($role, ['all', ...UserRole::values()], true) ? $role : 'all',
                'tenant_id' => $effectiveTenantId !== null ? (string) $effectiveTenantId : 'all',
            ],
            'stats' => [
                'total' => (clone $baseScope)->count(),
                'principals' => (clone $baseScope)->withRoleFilter(UserRole::Principal->value)->count(),
                'registrars' => (clone $baseScope)->withRoleFilter(UserRole::Registrar->value)->count(),
                'counselors' => (clone $baseScope)->withRoleFilter(UserRole::Counselor->value)->count(),
                'advisers' => (clone $baseScope)->withRoleFilter(UserRole::Adviser->value)->count(),
                'students' => (clone $baseScope)->withRoleFilter(UserRole::Student->value)->count(),
                'pending_approvals' => (clone $baseScope)->where('is_approved', false)->count(),
            ],
            'activeCampusEnrollment' => $effectiveTenantId !== null
                ? Tenant::query()
                    ->whereKey($effectiveTenantId)
                    ->first(['id', 'name', 'code', 'enrollment_code', 'allow_student_registration'])
                    ?->only(['id', 'name', 'code', 'enrollment_code', 'allow_student_registration'])
                : null,
            'assignableRoles' => UserRole::options(UserRole::manageableBy($actor)),
            'filterRoles' => $isAdmin
                ? UserRole::options()
                : UserRole::options([
                    UserRole::Principal,
                    UserRole::Registrar,
                    UserRole::Counselor,
                    UserRole::Adviser,
                    UserRole::Student,
                ]),
            'campuses' => $campuses,
            'gradeLevels' => $gradeLevels,
            'canSelectCampus' => $isAdmin,
        ]);
    }

    /**
     * Store a newly created user account with role and campus assignment.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $gradeLevel = ! empty($validated['grade_level_id'])
            ? GradeLevel::query()->find((int) $validated['grade_level_id'])
            : null;
        $section = ! empty($validated['section_id'])
            ? Section::query()->find((int) $validated['section_id'])
            : null;

        $user = DB::transaction(function () use ($validated, $gradeLevel, $section): User {
            $user = User::query()->create([
                'tenant_id' => $validated['tenant_id'] ?? null,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'student_id_number' => $validated['student_id_number'] ?? null,
                'employee_id' => $validated['employee_id'] ?? null,
                'grade_level_id' => $gradeLevel?->getKey(),
                'section_id' => $section?->getKey(),
                'grade_level' => $gradeLevel?->name,
                'section' => $section?->name,
                'password' => $validated['password'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$validated['role']]);

            return $user;
        });

        $roleLabel = UserRole::tryFrom($validated['role'])?->label() ?? $validated['role'];

        $this->auditLog->logCreated(
            model: $user,
            description: sprintf('Created %s account "%s" (%s).', $roleLabel, $user->name, $user->email),
            metadata: ['role' => $validated['role']],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('User ":name" created.', ['name' => $user->name]),
        ]);

        return back();
    }

    /**
     * Update an existing user account and role assignment.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $gradeLevel = ! empty($validated['grade_level_id'])
            ? GradeLevel::query()->find((int) $validated['grade_level_id'])
            : null;
        $section = ! empty($validated['section_id'])
            ? Section::query()->find((int) $validated['section_id'])
            : null;

        $oldValues = $user->getAttributes();
        $oldRole = $user->primaryRole();

        DB::transaction(function () use ($user, $validated, $gradeLevel, $section): void {
            $attributes = [
                'tenant_id' => $validated['tenant_id'] ?? null,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'student_id_number' => $validated['student_id_number'] ?? null,
                'employee_id' => $validated['employee_id'] ?? null,
                'grade_level_id' => $gradeLevel?->getKey(),
                'section_id' => $section?->getKey(),
                'grade_level' => $gradeLevel?->name,
                'section' => $section?->name,
            ];

            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            $user->update($attributes);
            $user->syncRoles([$validated['role']]);
        });

        $roleLabel = UserRole::tryFrom($validated['role'])?->label() ?? $validated['role'];

        $this->auditLog->logUpdated(
            model: $user,
            oldValues: $oldValues,
            description: sprintf('Updated %s account "%s" (%s).', $roleLabel, $user->name, $user->email),
            metadata: [
                'old_role' => $oldRole,
                'new_role' => $validated['role'],
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('User ":name" updated.', ['name' => $user->name]),
        ]);

        return back();
    }

    /**
     * Reset a managed user's password within the actor's authorized scope.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $user->update([
            'password' => $validated['password'],
        ]);

        $this->auditLog->logUpdated(
            model: $user,
            oldValues: [],
            newValues: [],
            description: sprintf('Reset password for user account "%s" (%s).', $user->name, $user->email),
            metadata: ['password_reset' => true],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Password for ":name" has been reset.', ['name' => $user->name]),
        ]);

        return back();
    }

    /**
     * Approve a pending self-registered learner account.
     */
    public function approve(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('users.update')) {
            abort(403);
        }

        if (! $actor->isAdmin() && ($actor->tenant_id === null || $user->tenant_id !== $actor->tenant_id)) {
            abort(404);
        }

        Gate::authorize('update', $user);

        $oldValues = $user->getAttributes();

        $user->forceFill([
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => $actor->getKey(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->auditLog->logUpdated(
            model: $user,
            oldValues: $oldValues,
            description: sprintf('Approved self-registered learner account "%s" (%s).', $user->name, $user->email),
            metadata: ['approved' => true],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Learner ":name" has been approved.', ['name' => $user->name]),
        ]);

        return back();
    }

    /**
     * Regenerate the rotatable student enrollment code for a campus.
     */
    public function regenerateEnrollmentCode(Request $request, Tenant $tenant): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('users.create')) {
            abort(403);
        }

        if (! $actor->isAdmin() && ($actor->tenant_id === null || $actor->tenant_id !== $tenant->getKey())) {
            abort(404);
        }

        $oldValues = $tenant->getAttributes();
        $tenant->update([
            'enrollment_code' => Tenant::generateUniqueEnrollmentCode($tenant->code ?: $tenant->name),
        ]);

        $this->auditLog->logUpdated(
            model: $tenant,
            oldValues: $oldValues,
            description: sprintf('Regenerated student enrollment code for "%s" (%s).', $tenant->name, $tenant->code),
            metadata: ['enrollment_code_regenerated' => true],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('New enrollment code generated: :code', ['code' => $tenant->enrollment_code]),
        ]);

        return back();
    }

    /**
     * Toggle whether self-registration is open for a campus.
     */
    public function toggleStudentRegistration(Request $request, Tenant $tenant): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('users.create')) {
            abort(403);
        }

        if (! $actor->isAdmin() && ($actor->tenant_id === null || $actor->tenant_id !== $tenant->getKey())) {
            abort(404);
        }

        $oldValues = $tenant->getAttributes();
        $tenant->update([
            'allow_student_registration' => ! $tenant->allow_student_registration,
        ]);

        $this->auditLog->logUpdated(
            model: $tenant,
            oldValues: $oldValues,
            description: sprintf(
                '%s student self-registration for "%s" (%s).',
                $tenant->allow_student_registration ? 'Enabled' : 'Paused',
                $tenant->name,
                $tenant->code,
            ),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $tenant->allow_student_registration
                ? __('Student self-registration enabled for :name.', ['name' => $tenant->name])
                : __('Student self-registration paused for :name.', ['name' => $tenant->name]),
        ]);

        return back();
    }

    /**
     * Delete a user account within the actor's authorized campus scope.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('users.delete')) {
            abort(403);
        }

        if (! $actor->isAdmin() && ($actor->tenant_id === null || $user->tenant_id !== $actor->tenant_id)) {
            abort(404);
        }

        Gate::authorize('delete', $user);

        $deletedName = $user->name;
        $deletedEmail = $user->email;
        $oldRole = $user->primaryRole();
        $oldValues = $user->getAttributes();
        $user->delete();

        $this->auditLog->logDeleted(
            model: $user,
            oldValues: $oldValues,
            description: sprintf('Deleted user account "%s" (%s).', $deletedName, $deletedEmail),
            metadata: ['role' => $oldRole],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('User ":name" deleted.', ['name' => $deletedName]),
        ]);

        return back();
    }
}
