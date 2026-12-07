<?php

namespace App\Http\Controllers;

use App\Http\Requests\Academics\StoreGradeLevelRequest;
use App\Http\Requests\Academics\UpdateGradeLevelRequest;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GradeLevelController extends Controller
{
    /**
     * Display the campus-scoped or global Grades & Sections management page.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GradeLevel::class);

        /** @var User $actor */
        $actor = $request->user();
        $isAdmin = $actor->isAdmin();

        $search = trim((string) $request->string('search'));
        $rawTenantFilter = trim((string) $request->string('tenant_id', ''));

        $effectiveTenantId = null;

        if ($isAdmin) {
            if ($rawTenantFilter !== '' && $rawTenantFilter !== 'all' && is_numeric($rawTenantFilter)) {
                $effectiveTenantId = (int) $rawTenantFilter;
            }
        } else {
            $effectiveTenantId = $actor->tenant_id;
        }

        $baseScope = GradeLevel::query()->visibleTo($actor);

        if ($isAdmin && $effectiveTenantId !== null) {
            $baseScope->where('tenant_id', $effectiveTenantId);
        }

        $gradeLevels = (clone $baseScope)
            ->with([
                'tenant:id,name,code',
                'sections' => fn ($query) => $query->withCount('students')->orderBy('name'),
            ])
            ->withCount(['sections', 'students'])
            ->search($search)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (GradeLevel $gradeLevel): array => [
                'id' => $gradeLevel->id,
                'tenant_id' => $gradeLevel->tenant_id,
                'tenant' => [
                    'id' => $gradeLevel->tenant->id,
                    'name' => $gradeLevel->tenant->name,
                    'code' => $gradeLevel->tenant->code,
                ],
                'name' => $gradeLevel->name,
                'sort_order' => $gradeLevel->sort_order,
                'sections_count' => (int) $gradeLevel->sections_count,
                'students_count' => (int) $gradeLevel->students_count,
                'sections' => $gradeLevel->sections
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'tenant_id' => $section->tenant_id,
                        'grade_level_id' => $section->grade_level_id,
                        'name' => $section->name,
                        'students_count' => (int) $section->students_count,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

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

        $sectionBase = Section::query()->visibleTo($actor);

        if ($isAdmin && $effectiveTenantId !== null) {
            $sectionBase->where('tenant_id', $effectiveTenantId);
        }

        return Inertia::render('academics/Index', [
            'gradeLevels' => $gradeLevels,
            'filters' => [
                'search' => $search,
                'tenant_id' => $effectiveTenantId !== null ? (string) $effectiveTenantId : 'all',
            ],
            'stats' => [
                'grade_levels' => (clone $baseScope)->count(),
                'sections' => $sectionBase->count(),
                'students' => User::query()
                    ->visibleTo($actor)
                    ->when($isAdmin && $effectiveTenantId !== null, fn ($q) => $q->where('tenant_id', $effectiveTenantId))
                    ->whereNotNull('grade_level_id')
                    ->count(),
            ],
            'campuses' => $campuses,
            'canSelectCampus' => $isAdmin,
        ]);
    }

    /**
     * Store a newly created grade level for a school campus.
     */
    public function store(StoreGradeLevelRequest $request): RedirectResponse
    {
        $gradeLevel = GradeLevel::query()->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Grade level ":name" created.', ['name' => $gradeLevel->name]),
        ]);

        return back();
    }

    /**
     * Update an existing grade level and sync cached student labels.
     */
    public function update(UpdateGradeLevelRequest $request, GradeLevel $gradeLevel): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($gradeLevel, $validated): void {
            $gradeLevel->update($validated);

            User::query()
                ->where('grade_level_id', $gradeLevel->getKey())
                ->update(['grade_level' => $gradeLevel->name]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Grade level ":name" updated.', ['name' => $gradeLevel->name]),
        ]);

        return back();
    }

    /**
     * Delete a grade level if no students are assigned to it.
     */
    public function destroy(Request $request, GradeLevel $gradeLevel): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('academics.delete')) {
            abort(403);
        }

        if (! $actor->isAdmin() && ($actor->tenant_id === null || $gradeLevel->tenant_id !== $actor->tenant_id)) {
            abort(404);
        }

        Gate::authorize('delete', $gradeLevel);

        if ($gradeLevel->students()->exists()) {
            throw ValidationException::withMessages([
                'grade_level' => __('Cannot delete ":name" because students are still assigned to this grade level.', [
                    'name' => $gradeLevel->name,
                ]),
            ]);
        }

        $deletedName = $gradeLevel->name;
        $gradeLevel->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Grade level ":name" deleted.', ['name' => $deletedName]),
        ]);

        return back();
    }
}
