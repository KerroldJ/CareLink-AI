<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Analytics\GuidanceAnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly GuidanceAnalyticsService $analyticsService,
    ) {}

    /**
     * Display aggregated, strictly anonymized school or division-wide analytics & heatmaps.
     */
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! ($actor->can('analytics.division') || $actor->can('analytics.campus'))) {
            abort(403);
        }

        $payload = $this->analyticsService->build($actor, [
            'days' => $request->integer('days', 90),
            'school_level' => (string) $request->string('school_level', 'all'),
            'municipality' => (string) $request->string('municipality', 'all'),
        ]);

        return Inertia::render('analytics/Index', [
            ...$payload,
            'canExportReports' => $actor->can('reports.export'),
        ]);
    }
}
