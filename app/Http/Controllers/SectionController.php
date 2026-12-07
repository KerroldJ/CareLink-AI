<?php

namespace App\Http\Controllers;

use App\Http\Requests\Academics\StoreSectionRequest;
use App\Http\Requests\Academics\UpdateSectionRequest;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SectionController extends Controller
{
    /**
     * Store a newly created section under a grade level.
     */
    public function store(StoreSectionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $gradeLevel = GradeLevel::query()->findOrFail((int) $validated['grade_level_id']);

        $section = Section::query()->create([
            'tenant_id' => $gradeLevel->tenant_id,
            'grade_level_id' => $gradeLevel->getKey(),
            'adviser_id' => $validated['adviser_id'] ?? null,
            'name' => $validated['name'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Section ":name" added to :grade.', [
                'name' => $section->name,
                'grade' => $gradeLevel->name,
            ]),
        ]);

        return back();
    }

    /**
     * Update an existing section and sync cached student labels.
     */
    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($section, $validated): void {
            $section->update($validated);

            User::query()
                ->where('section_id', $section->getKey())
                ->update(['section' => $section->name]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Section ":name" updated.', ['name' => $section->name]),
        ]);

        return back();
    }

    /**
     * Delete a section if no students are assigned to it.
     */
    public function destroy(Request $request, Section $section): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! ($actor->isPrincipal() || $actor->isCounselor()) || ! $actor->can('academics.delete')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $section->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('delete', $section);

        if ($section->students()->exists()) {
            throw ValidationException::withMessages([
                'section' => __('Cannot delete section ":name" because students are still assigned to it.', [
                    'name' => $section->name,
                ]),
            ]);
        }

        $deletedName = $section->name;
        $section->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Section ":name" deleted.', ['name' => $deletedName]),
        ]);

        return back();
    }
}
