<?php

use App\Enums\PriorityLevel;
use App\Enums\SchoolLevel;
use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\ScreeningInstrument;
use App\Models\ScreeningSubmission;
use App\Models\Section;
use App\Models\SevereCaseAlert;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\ScreeningInstrumentSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(ScreeningInstrumentSeeder::class);
});

test('learners automatically receive the screening instrument matching their grade level band', function (SchoolLevel $band, string $expectedCode) {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create([
        'name' => 'Grade Sample',
        'school_level' => $band->value,
    ]);
    $section = Section::factory()->forGradeLevel($grade)->create();

    $learner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
    ]);
    $learner->assignRole(UserRole::Student->value);

    $this->actingAs($learner)
        ->get(route('screenings.check-in'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('screenings/Take')
            ->where('instrument.code', $expectedCode),
        );
})->with([
    'elementary' => [SchoolLevel::Elementary, 'ELEM-WB-V1'],
    'junior high' => [SchoolLevel::JuniorHigh, 'JHS-WB-V1'],
    'senior high' => [SchoolLevel::SeniorHigh, 'SHS-WB-V1'],
    'college' => [SchoolLevel::College, 'COL-WB-V1'],
]);

test('crisis indicator triggers high urgent override, encrypts reflection at rest, and emits an anonymized severe alert', function () {
    $campus = Tenant::factory()->create(['name' => 'Kabacan NHS']);
    $grade = GradeLevel::factory()->forTenant($campus)->create([
        'name' => 'Grade 10',
        'school_level' => SchoolLevel::JuniorHigh->value,
    ]);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'Narra']);

    $learner = User::factory()->forTenant($campus)->create([
        'name' => 'Juan Confidential',
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $learner->assignRole(UserRole::Student->value);

    $instrument = ScreeningInstrument::query()
        ->where('code', 'JHS-WB-V1')
        ->with('questions')
        ->firstOrFail();

    $answers = [];
    foreach ($instrument->questions as $question) {
        $answers[(string) $question->id] = $question->is_crisis_indicator ? 2 : 0;
    }

    $secretText = 'I feel very unsafe and need urgent help.';

    $this->actingAs($learner)
        ->post(route('screenings.store'), [
            'screening_instrument_id' => $instrument->id,
            'answers' => $answers,
            'learner_reflection' => $secretText,
        ])
        ->assertSessionHasNoErrors();

    $submission = ScreeningSubmission::query()->where('learner_id', $learner->id)->first();
    expect($submission)->not->toBeNull();
    expect($submission->priority_level)->toBe(PriorityLevel::HighUrgent);
    expect($submission->priority_weight)->toBe(3);
    expect($submission->ai_priority_factors)->not->toBeEmpty();
    expect($submission->learner_reflection)->toBe($secretText);

    // Confirm reflection is encrypted in the raw database column
    $rawReflection = DB::table('screening_submissions')
        ->where('id', $submission->id)
        ->value('learner_reflection');
    expect($rawReflection)->not->toBe($secretText);

    // Confirm anonymized severe-case alert was emitted without learner PII
    $alert = SevereCaseAlert::query()->where('screening_submission_id', $submission->id)->first();
    expect($alert)->not->toBeNull();
    expect($alert->tenant_id)->toBe($campus->id);
    expect($alert->summary_message)->not->toContain('Juan Confidential');
    expect($alert->summary_message)->not->toContain($secretText);
});

test('low-risk screening does not emit a severe-case alert', function () {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['school_level' => SchoolLevel::SeniorHigh->value]);
    $section = Section::factory()->forGradeLevel($grade)->create();

    $learner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
    ]);
    $learner->assignRole(UserRole::Student->value);

    $instrument = ScreeningInstrument::query()
        ->where('code', 'SHS-WB-V1')
        ->with('questions')
        ->firstOrFail();

    $answers = [];
    foreach ($instrument->questions as $question) {
        $answers[(string) $question->id] = 0;
    }

    $this->actingAs($learner)
        ->post(route('screenings.store'), [
            'screening_instrument_id' => $instrument->id,
            'answers' => $answers,
        ])
        ->assertSessionHasNoErrors();

    $submission = ScreeningSubmission::query()->where('learner_id', $learner->id)->first();
    expect($submission?->priority_level)->toBe(PriorityLevel::Low);
    expect(SevereCaseAlert::query()->count())->toBe(0);
});

test('only campus guidance associate accesses AI triage queue while principal and division admin see anonymized severe alerts only', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $counselorA = User::factory()->forTenant($campusA)->create();
    $counselorA->assignRole(UserRole::Counselor->value);

    $counselorB = User::factory()->forTenant($campusB)->create();
    $counselorB->assignRole(UserRole::Counselor->value);

    $principalA = User::factory()->forTenant($campusA)->create();
    $principalA->assignRole(UserRole::Principal->value);

    $principalB = User::factory()->forTenant($campusB)->create();
    $principalB->assignRole(UserRole::Principal->value);

    $adviserA = User::factory()->forTenant($campusA)->create();
    $adviserA->assignRole(UserRole::Adviser->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['school_level' => SchoolLevel::JuniorHigh->value]);
    $sectionA = Section::factory()->forGradeLevel($gradeA)->create();
    $learnerA = User::factory()->forTenant($campusA)->create([
        'grade_level_id' => $gradeA->id,
        'section_id' => $sectionA->id,
    ]);
    $learnerA->assignRole(UserRole::Student->value);

    $instrument = ScreeningInstrument::query()->where('code', 'JHS-WB-V1')->with('questions')->firstOrFail();
    $answers = [];
    foreach ($instrument->questions as $question) {
        $answers[(string) $question->id] = 3;
    }

    $this->actingAs($learnerA)->post(route('screenings.store'), [
        'screening_instrument_id' => $instrument->id,
        'answers' => $answers,
    ])->assertSessionHasNoErrors();

    $submission = ScreeningSubmission::query()->firstOrFail();
    $alert = SevereCaseAlert::query()->firstOrFail();

    // Counselor A accesses triage queue and marks reviewed
    $this->actingAs($counselorA)
        ->get(route('triage.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('screenings/TriageQueue')
            ->has('submissions.data', 1)
            ->where('submissions.data.0.id', $submission->id),
        );

    $this->actingAs($counselorA)->post(route('triage.review', $submission))->assertSessionHasNoErrors();
    expect($submission->fresh()->reviewed_at)->not->toBeNull();

    // Cross-campus counselor gets 404 on submission review
    $this->actingAs($counselorB)->post(route('triage.review', $submission))->assertNotFound();

    // Non-counselors cannot access triage queue
    $this->actingAs($principalA)->get(route('triage.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('triage.index'))->assertForbidden();
    $this->actingAs($adviserA)->get(route('triage.index'))->assertForbidden();
    $this->actingAs($learnerA)->get(route('triage.index'))->assertForbidden();

    // Principal A and Division Admin can view anonymized severe-case alerts
    $this->actingAs($principalA)
        ->get(route('alerts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('alerts/Index')
            ->has('alerts.data', 1)
            ->where('alerts.data.0.alert_code', $alert->alert_code),
        );

    $this->actingAs($principalA)->post(route('alerts.acknowledge', $alert))->assertSessionHasNoErrors();
    expect($alert->fresh()->acknowledged_by)->toBe($principalA->id);

    // Cross-campus Principal B gets 404; Adviser & Learner get 403
    $this->actingAs($principalB)->post(route('alerts.acknowledge', $alert))->assertNotFound();
    $this->actingAs($adviserA)->get(route('alerts.index'))->assertForbidden();
    $this->actingAs($learnerA)->get(route('alerts.index'))->assertForbidden();
});
