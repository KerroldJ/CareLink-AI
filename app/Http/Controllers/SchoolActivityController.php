<?php

namespace App\Http\Controllers;

use App\Http\Requests\Schedules\StoreSchoolActivityRequest;
use App\Http\Requests\Schedules\UpdateSchoolActivityRequest;
use App\Models\SchoolActivity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SchoolActivityController extends Controller
{
    /**
     * Store a newly created school activity or examination window.
     */
    public function store(StoreSchoolActivityRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $activity = SchoolActivity::query()->create([
            ...$request->validated(),
            'tenant_id' => $actor->tenant_id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('School activity ":title" added.', ['title' => $activity->title]),
        ]);

        return back();
    }

    /**
     * Update an existing school activity.
     */
    public function update(UpdateSchoolActivityRequest $request, SchoolActivity $schoolActivity): RedirectResponse
    {
        $schoolActivity->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('School activity ":title" updated.', ['title' => $schoolActivity->title]),
        ]);

        return back();
    }

    /**
     * Remove a school activity.
     */
    public function destroy(Request $request, SchoolActivity $schoolActivity): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! ($actor->isPrincipal() || $actor->isCounselor()) || ! $actor->can('schedules.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $schoolActivity->tenant_id !== $actor->tenant_id) {
            abort(404);
        }

        Gate::authorize('delete', $schoolActivity);

        $title = $schoolActivity->title;
        $schoolActivity->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('School activity ":title" deleted.', ['title' => $title]),
        ]);

        return back();
    }
}
