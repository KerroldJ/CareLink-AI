<?php

namespace App\Http\Controllers;

use App\Http\Requests\Availability\StoreCounselorAvailabilityRequest;
use App\Http\Requests\Availability\StoreCounselorUnavailabilityRequest;
use App\Http\Requests\Availability\UpdateCounselorAvailabilityRequest;
use App\Models\CounselorAvailability;
use App\Models\CounselorUnavailability;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CounselorAvailabilityController extends Controller
{
    /**
     * Display the guidance associate's weekly consultation availability and blackout dates.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CounselorAvailability::class);

        /** @var User $actor */
        $actor = $request->user();

        $availabilities = CounselorAvailability::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('counselor_id', $actor->getKey())
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn (CounselorAvailability $slot): array => [
                'id' => $slot->id,
                'day_of_week' => $slot->day_of_week,
                'start_time' => substr($slot->start_time, 0, 5),
                'end_time' => substr($slot->end_time, 0, 5),
                'slot_duration_minutes' => $slot->slot_duration_minutes,
                'is_active' => $slot->is_active,
            ])
            ->values()
            ->all();

        $unavailabilities = CounselorUnavailability::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('counselor_id', $actor->getKey())
            ->orderBy('starts_at')
            ->get()
            ->map(fn (CounselorUnavailability $block): array => [
                'id' => $block->id,
                'starts_at' => $block->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $block->ends_at->format('Y-m-d\TH:i'),
                'starts_at_display' => $block->starts_at->format('M j, Y g:i A'),
                'ends_at_display' => $block->ends_at->format('M j, Y g:i A'),
                'reason' => $block->reason,
            ])
            ->values()
            ->all();

        return Inertia::render('appointments/Availability', [
            'availabilities' => $availabilities,
            'unavailabilities' => $unavailabilities,
        ]);
    }

    /**
     * Store a recurring weekly consultation availability window.
     */
    public function store(StoreCounselorAvailabilityRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        CounselorAvailability::query()->create([
            ...$request->validated(),
            'tenant_id' => $actor->tenant_id,
            'counselor_id' => $actor->getKey(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Consultation availability window added.'),
        ]);

        return back();
    }

    /**
     * Update an existing weekly consultation availability window.
     */
    public function update(
        UpdateCounselorAvailabilityRequest $request,
        CounselorAvailability $availability,
    ): RedirectResponse {
        $availability->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Consultation availability window updated.'),
        ]);

        return back();
    }

    /**
     * Remove a weekly consultation availability window.
     */
    public function destroy(Request $request, CounselorAvailability $availability): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('appointments.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $availability->tenant_id !== $actor->tenant_id || $availability->counselor_id !== $actor->getKey()) {
            abort(404);
        }

        Gate::authorize('delete', $availability);

        $availability->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Availability window removed.'),
        ]);

        return back();
    }

    /**
     * Store a specific date/time unavailability blackout period.
     */
    public function storeUnavailability(StoreCounselorUnavailabilityRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        CounselorUnavailability::query()->create([
            ...$request->validated(),
            'tenant_id' => $actor->tenant_id,
            'counselor_id' => $actor->getKey(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Unavailability blackout added.'),
        ]);

        return back();
    }

    /**
     * Remove a specific date/time unavailability blackout period.
     */
    public function destroyUnavailability(
        Request $request,
        CounselorUnavailability $unavailability,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->isCounselor() || ! $actor->can('appointments.manage')) {
            abort(403);
        }

        if ($actor->tenant_id === null || $unavailability->tenant_id !== $actor->tenant_id || $unavailability->counselor_id !== $actor->getKey()) {
            abort(404);
        }

        Gate::authorize('delete', $unavailability);

        $unavailability->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Unavailability blackout removed.'),
        ]);

        return back();
    }
}
