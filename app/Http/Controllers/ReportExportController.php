<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Analytics\GuidanceAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __construct(
        private readonly GuidanceAnalyticsService $analyticsService,
    ) {}

    /**
     * Export strictly anonymized guidance analytics as a UTF-8 CSV report.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('reports.export')) {
            abort(403);
        }

        $data = $this->analyticsService->build($actor, [
            'days' => $request->integer('days', 90),
            'school_level' => (string) $request->string('school_level', 'all'),
            'municipality' => (string) $request->string('municipality', 'all'),
        ]);

        $filename = 'carelink-analytics-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel import
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['CARELINK-AI Anonymized Guidance & Well-Being Analytics Report (RA 12080)']);
            fputcsv($handle, ['Scope', $data['scopeTitle']]);
            fputcsv($handle, ['Generated At', $data['generatedAt']]);
            fputcsv($handle, ['Period (Days)', $data['filters']['days']]);
            fputcsv($handle, []);

            fputcsv($handle, ['SUMMARY METRICS']);
            fputcsv($handle, ['Metric', 'Value']);
            fputcsv($handle, ['Total Screenings', $data['summary']['total_screenings']]);
            fputcsv($handle, ['High / Urgent Screenings', $data['summary']['urgent_screenings']]);
            fputcsv($handle, ['Moderate Screenings', $data['summary']['moderate_screenings']]);
            fputcsv($handle, ['Low Priority Screenings', $data['summary']['low_screenings']]);
            fputcsv($handle, ['Open Cases', $data['summary']['open_cases']]);
            fputcsv($handle, ['Resolved Cases', $data['summary']['resolved_cases']]);
            fputcsv($handle, ['Intervention Completion Rate (%)', $data['summary']['intervention_completion_rate']]);
            fputcsv($handle, ['Completed Consultations', $data['summary']['appointments_completed']]);
            fputcsv($handle, ['Open Severe-Case Alerts', $data['summary']['open_severe_alerts']]);
            fputcsv($handle, []);

            fputcsv($handle, ['TOP WELL-BEING CONCERN DOMAINS']);
            fputcsv($handle, ['Domain', 'Average Risk Score', 'Elevated Cases (>=50)']);
            foreach ($data['topConcerns'] as $concern) {
                fputcsv($handle, [$concern['label'], $concern['average_score'], $concern['elevated_count']]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['SCHOOL-LEVEL SUPPORT DEMAND HEATMAP']);
            fputcsv($handle, ['School Campus', 'Code', 'Municipality', 'Level', 'Learners', 'Screenings', 'Urgent Flags', 'Open Cases', 'Demand Index', 'Tier']);
            foreach ($data['schoolHeatmap'] as $school) {
                fputcsv($handle, [
                    $school['name'],
                    $school['code'],
                    $school['municipality'],
                    $school['school_level_label'],
                    $school['students_count'],
                    $school['screenings_count'],
                    $school['urgent_count'],
                    $school['open_cases_count'],
                    $school['demand_index'],
                    $school['demand_tier'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export strictly anonymized guidance analytics as an official SDO Cotabato PDF report.
     */
    public function exportPdf(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('reports.export')) {
            abort(403);
        }

        $data = $this->analyticsService->build($actor, [
            'days' => $request->integer('days', 90),
            'school_level' => (string) $request->string('school_level', 'all'),
            'municipality' => (string) $request->string('municipality', 'all'),
        ]);

        $pdf = Pdf::loadView('reports.guidance-analytics', ['data' => $data])
            ->setPaper('a4', 'portrait');

        return $pdf->download('carelink-analytics-'.now()->format('Y-m-d').'.pdf');
    }
}
