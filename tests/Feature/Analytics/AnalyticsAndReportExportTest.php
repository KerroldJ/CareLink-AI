<?php

use App\Enums\CaseSource;
use App\Enums\CaseStatus;
use App\Enums\InterventionStatus;
use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;
use App\Enums\ScreeningDomain;
use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\GuidanceCase;
use App\Models\InterventionPlan;
use App\Models\ScreeningInstrument;
use App\Models\ScreeningSubmission;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\ScreeningInstrumentSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(ScreeningInstrumentSeeder::class);
});

test('division admin views aggregated SDO Cotabato municipality and school heatmaps while principal is scoped to own campus', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campusKabacan = Tenant::factory()->create([
        'name' => 'Kabacan National High School',
        'municipality' => 'Kabacan',
        'school_level' => SchoolLevel::JuniorHigh->value,
    ]);
    $campusMidsayap = Tenant::factory()->create([
        'name' => 'Midsayap Pilot Elementary',
        'municipality' => 'Midsayap',
        'school_level' => SchoolLevel::Elementary->value,
    ]);

    $principalKabacan = User::factory()->forTenant($campusKabacan)->create();
    $principalKabacan->assignRole(UserRole::Principal->value);

    $counselorKabacan = User::factory()->forTenant($campusKabacan)->create();
    $counselorKabacan->assignRole(UserRole::Counselor->value);

    $grade = GradeLevel::factory()->forTenant($campusKabacan)->create(['school_level' => SchoolLevel::JuniorHigh->value]);
    $learner = User::factory()->forTenant($campusKabacan)->create([
        'name' => 'Private Learner Name',
        'grade_level_id' => $grade->id,
    ]);
    $learner->assignRole(UserRole::Student->value);

    $instrument = ScreeningInstrument::query()->where('code', 'JHS-WB-V1')->firstOrFail();

    ScreeningSubmission::query()->create([
        'tenant_id' => $campusKabacan->id,
        'learner_id' => $learner->id,
        'screening_instrument_id' => $instrument->id,
        'school_level' => SchoolLevel::JuniorHigh->value,
        'learner_reflection' => 'Strictly confidential reflection text',
        'domain_scores' => [
            ScreeningDomain::Emotional->value => 85,
            ScreeningDomain::Academic->value => 60,
        ],
        'normalized_score' => 75,
        'priority_level' => PriorityLevel::HighUrgent->value,
        'priority_weight' => 3,
        'ai_triage_summary' => 'Urgent summary',
        'ai_priority_factors' => ['High emotional distress'],
        'recommended_response_window' => 'Within 24-48 hours',
        'submitted_at' => now()->subDays(2),
    ]);

    $case = GuidanceCase::query()->create([
        'tenant_id' => $campusKabacan->id,
        'case_code' => GuidanceCase::generateCode(),
        'learner_id' => $learner->id,
        'counselor_id' => $counselorKabacan->id,
        'source' => CaseSource::Screening->value,
        'priority_level' => PriorityLevel::HighUrgent->value,
        'status' => CaseStatus::ActiveIntervention->value,
        'primary_concern_domain' => ScreeningDomain::Emotional->value,
        'opened_at' => now()->subDay(),
    ]);

    InterventionPlan::query()->create([
        'tenant_id' => $campusKabacan->id,
        'guidance_case_id' => $case->id,
        'created_by' => $counselorKabacan->id,
        'goal' => 'Stabilize anxiety',
        'strategy' => 'Weekly coping plan',
        'status' => InterventionStatus::Completed->value,
        'completed_at' => now(),
    ]);

    // Division Admin sees both campuses & municipality heatmap
    $this->actingAs($admin)
        ->get(route('analytics.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analytics/Index')
            ->where('isDivisionScope', true)
            ->where('summary.total_screenings', 1)
            ->where('summary.urgent_screenings', 1)
            ->where('summary.intervention_completion_rate', 100)
            ->has('schoolHeatmap', 2)
            ->where('schoolHeatmap.0.tenant_id', $campusKabacan->id)
            ->has('municipalityHeatmap', 2),
        );

    // Principal strictly sees only their own campus
    $this->actingAs($principalKabacan)
        ->get(route('analytics.index', ['municipality' => 'Midsayap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isDivisionScope', false)
            ->has('schoolHeatmap', 1)
            ->where('schoolHeatmap.0.tenant_id', $campusKabacan->id),
        );

    // CSV export works and leaks zero learner PII or clinical reflection
    $csvResponse = $this->actingAs($admin)->get(route('analytics.export.csv'));
    $csvResponse->assertOk();
    $csvContent = $csvResponse->streamedContent();
    expect($csvContent)->toContain('Kabacan National High School');
    expect($csvContent)->not->toContain('Private Learner Name');
    expect($csvContent)->not->toContain('Strictly confidential reflection text');

    // PDF export returns valid PDF binary
    $pdfResponse = $this->actingAs($admin)->get(route('analytics.export.pdf'));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    expect(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'))->toBeTrue();
});

test('class advisers and learners cannot access analytics or report exports', function (string $role) {
    $campus = Tenant::factory()->create();
    $actor = User::factory()->forTenant($campus)->create();
    $actor->assignRole($role);

    $this->actingAs($actor)->get(route('analytics.index'))->assertForbidden();
    $this->actingAs($actor)->get(route('analytics.export.csv'))->assertForbidden();
    $this->actingAs($actor)->get(route('analytics.export.pdf'))->assertForbidden();
})->with([
    'adviser' => UserRole::Adviser->value,
    'learner' => UserRole::Student->value,
]);
