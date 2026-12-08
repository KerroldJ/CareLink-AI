<?php

namespace App\Http\Controllers;

use App\Enums\ScreeningDomain;
use App\Models\SevereCaseAlert;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SevereCaseAlertController extends Controller
{
    /**
     * Display strictly anonymized severe-case alerts for authorized oversight roles.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SevereCaseAlert::class);

        /** @var User $actor */
        $actor = $request->user();
        $statusFilter = trim((string) $request->string('status', 'open'));

        $baseScope = SevereCaseAlert::query()->visibleTo($actor);

        $alerts = (clone $baseScope)
            ->with(['tenant:id,name,code,municipality', 'acknowledger:id,name'])
            ->when($statusFilter === 'open', fn ($q) => $q->whereNull('acknowledged_at'))
            ->when($statusFilter === 'acknowledged', fn ($q) => $q->whereNotNull('acknowledged_at'))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (SevereCaseAlert $alert): array => [
                'id' => $alert->id,
                'alert_code' => $alert->alert_code,
                'priority_label' => $alert->priority_level->label(),
                'grade_band_label' => $alert->grade_band->label(),
                'concern_domains' => array_map(
                    static fn (string $key): string => ScreeningDomain::tryFrom($key)?->label() ?? ucfirst($key),
                    $alert->concern_domains,
                ),
                'summary_message' => $alert->summary_message,
                'campus' => [
                    'id' => $alert->tenant->id,
                    'name' => $alert->tenant->name,
                    'code' => $alert->tenant->code,
                    'municipality' => $alert->tenant->municipality,
                ],
                'acknowledged_at_display' => $alert->acknowledged_at?->format('M j, Y g:i A'),
                'acknowledger_name' => $alert->acknowledger?->name,
                'created_at_display' => $alert->created_at?->format('M j, Y g:i A'),
            ]);

        return Inertia::render('alerts/Index', [
            'alerts' => $alerts,
            'filters' => [
                'status' => in_array($statusFilter, ['all', 'open', 'acknowledged'], true) ? $statusFilter : 'open',
            ],
            'stats' => [
                'total' => (clone $baseScope)->count(),
                'open' => (clone $baseScope)->whereNull('acknowledged_at')->count(),
                'acknowledged' => (clone $baseScope)->whereNotNull('acknowledged_at')->count(),
            ],
        ]);
    }

    /**
     * Acknowledge an anonymized severe-case alert.
     */
    public function acknowledge(Request $request, SevereCaseAlert $alert): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('alerts.severe.view')) {
            abort(403);
        }

        if (! $actor->isAdmin() && ($actor->tenant_id === null || $alert->tenant_id !== $actor->tenant_id)) {
            abort(404);
        }

        Gate::authorize('acknowledge', $alert);

        $alert->forceFill([
            'acknowledged_by' => $actor->getKey(),
            'acknowledged_at' => now(),
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Severe-case alert :code acknowledged.', ['code' => $alert->alert_code]),
        ]);

        return back();
    }
}
