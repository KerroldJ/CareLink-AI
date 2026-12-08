<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CARELINK-AI Guidance Analytics Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px 0; color: #1e3a8a; }
        h2 { font-size: 13px; margin: 18px 0 8px 0; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .subtitle { font-size: 10px; color: #475569; margin-bottom: 14px; }
        .badge { display: inline-block; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 4px; padding: 2px 6px; font-size: 9px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 10px; }
        .kpi-grid { width: 100%; margin-top: 8px; }
        .kpi-grid td { width: 25%; text-align: center; background: #f8fafc; }
        .kpi-val { font-size: 16px; font-weight: bold; color: #0f172a; }
        .kpi-lbl { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .footer { margin-top: 22px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 6px; }
    </style>
</head>
<body>
    <span class="badge">REPUBLIC ACT NO. 12080 &bull; ANONYMIZED REPORT</span>
    <h1>CARELINK-AI Well-Being &amp; Intervention Analytics</h1>
    <div class="subtitle">
        <strong>Scope:</strong> {{ $data['scopeTitle'] }} &nbsp;|&nbsp;
        <strong>Window:</strong> Last {{ $data['filters']['days'] }} days &nbsp;|&nbsp;
        <strong>Generated:</strong> {{ $data['generatedAt'] }}
    </div>

    <table class="kpi-grid">
        <tr>
            <td>
                <div class="kpi-val">{{ $data['summary']['total_screenings'] }}</div>
                <div class="kpi-lbl">Total Screenings</div>
            </td>
            <td>
                <div class="kpi-val">{{ $data['summary']['urgent_screenings'] }}</div>
                <div class="kpi-lbl">High / Urgent Flags</div>
            </td>
            <td>
                <div class="kpi-val">{{ $data['summary']['intervention_completion_rate'] }}%</div>
                <div class="kpi-lbl">Intervention Completion</div>
            </td>
            <td>
                <div class="kpi-val">{{ $data['summary']['appointments_completed'] }}</div>
                <div class="kpi-lbl">Completed Sessions</div>
            </td>
        </tr>
    </table>

    <h2>Top Well-Being Concern Domains</h2>
    <table>
        <thead>
            <tr>
                <th>Domain</th>
                <th>Average Risk Index</th>
                <th>Elevated Screenings (&ge;50)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['topConcerns'] as $concern)
                <tr>
                    <td>{{ $concern['label'] }}</td>
                    <td>{{ $concern['average_score'] }} / 100</td>
                    <td>{{ $concern['elevated_count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Case Lifecycle Distribution</h2>
    <table>
        <thead>
            <tr>
                <th>Stage</th>
                <th>Cases</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['caseLifecycle'] as $stage)
                <tr>
                    <td>{{ $stage['step'] }}. {{ $stage['label'] }}</td>
                    <td>{{ $stage['count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>School-Level Support Demand Heatmap</h2>
    <table>
        <thead>
            <tr>
                <th>School Campus</th>
                <th>Municipality</th>
                <th>Level</th>
                <th>Screenings</th>
                <th>Urgent</th>
                <th>Open Cases</th>
                <th>Demand Index</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['schoolHeatmap'] as $school)
                <tr>
                    <td>{{ $school['name'] }} ({{ $school['code'] }})</td>
                    <td>{{ $school['municipality'] }}</td>
                    <td>{{ $school['school_level_label'] }}</td>
                    <td>{{ $school['screenings_count'] }}</td>
                    <td>{{ $school['urgent_count'] }}</td>
                    <td>{{ $school['open_cases_count'] }}</td>
                    <td>{{ $school['demand_index'] }} / 100 ({{ $school['demand_tier'] }})</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Confidentiality Notice: This report contains strictly aggregated, anonymized operational metrics for resource allocation and policy planning under Republic Act No. 12080 (Basic Education Mental Health and Well-Being Promotion Act). No learner identities or clinical counseling notes are included.
    </div>
</body>
</html>
