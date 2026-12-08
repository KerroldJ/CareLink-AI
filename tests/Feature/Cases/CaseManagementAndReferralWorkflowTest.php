<?php

use App\Enums\AppointmentMode;
use App\Enums\AppointmentType;
use App\Enums\CaseStatus;
use App\Enums\InterventionStatus;
use App\Enums\PriorityLevel;
use App\Enums\ReferralDirection;
use App\Enums\ReferralStatus;
use App\Enums\UserRole;
use App\Models\ConsultationSession;
use App\Models\GradeLevel;
use App\Models\GuidanceCase;
use App\Models\GuidanceReferral;
use App\Models\InterventionPlan;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('end-to-end case lifecycle from adviser referral through encrypted session, intervention, external referral, and closure', function () {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);

    $adviser = User::factory()->forTenant($campus)->create();
    $adviser->assignRole(UserRole::Adviser->value);

    $section = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $adviser->id,
    ]);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $learner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $learner->assignRole(UserRole::Student->value);

    // 1. Class Adviser submits inbound referral
    $this->actingAs($adviser)
        ->post(route('referrals.store'), [
            'learner_id' => $learner->id,
            'observable_reason' => 'Frequent tardiness and noticeable withdrawal in class this week.',
            'urgency' => PriorityLevel::Moderate->value,
        ])
        ->assertSessionHasNoErrors();

    $referral = GuidanceReferral::query()->first();
    expect($referral)->not->toBeNull();
    expect($referral->direction)->toBe(ReferralDirection::Inbound);
    expect($referral->status)->toBe(ReferralStatus::Pending);

    // 2. Counselor accepts referral -> automatically opens case in Stage 1 (ScreenedOrReferred)
    $this->actingAs($counselor)
        ->patch(route('referrals.status.update', $referral), [
            'status' => ReferralStatus::Accepted->value,
        ])
        ->assertSessionHasNoErrors();

    $case = GuidanceCase::query()->where('learner_id', $learner->id)->first();
    expect($case)->not->toBeNull();
    expect($case->status)->toBe(CaseStatus::ScreenedOrReferred);
    expect($referral->fresh()->guidance_case_id)->toBe($case->id);

    // 3. Appointment scheduled -> automatically advances case to Stage 2 (Scheduled)
    $start = now()->addDays(2)->setTime(14, 0);
    $this->actingAs($counselor)
        ->post(route('appointments.store'), [
            'learner_id' => $learner->id,
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->addMinutes(45)->format('Y-m-d\TH:i'),
            'appointment_type' => AppointmentType::Initial->value,
            'mode' => AppointmentMode::InPerson->value,
            'location' => 'School Guidance Office',
        ])
        ->assertSessionHasNoErrors();

    expect($case->fresh()->status)->toBe(CaseStatus::Scheduled);

    // 4. Encrypted consultation session logged -> auto-advances to Stage 3 (InitialConsultation)
    $secretClinicalNote = 'Learner disclosed severe test anxiety and difficulty sleeping before exams.';

    $this->actingAs($counselor)
        ->post(route('cases.sessions.store', $case), [
            'conducted_at' => now()->format('Y-m-d\TH:i'),
            'duration_minutes' => 45,
            'modality' => AppointmentMode::InPerson->value,
            'session_notes' => $secretClinicalNote,
            'assessment_summary' => 'Moderate academic anxiety with strong family protective factors.',
        ])
        ->assertSessionHasNoErrors();

    expect($case->fresh()->status)->toBe(CaseStatus::InitialConsultation);

    $session = ConsultationSession::query()->where('guidance_case_id', $case->id)->first();
    expect($session?->session_notes)->toBe($secretClinicalNote);

    // Confirm raw DB column is encrypted
    $rawSessionNotes = DB::table('consultation_sessions')->where('id', $session->id)->value('session_notes');
    expect($rawSessionNotes)->not->toBe($secretClinicalNote);

    // 5. Intervention plan added -> auto-advances to Stage 4 (ActiveIntervention), then marked completed
    $this->actingAs($counselor)
        ->post(route('cases.interventions.store', $case), [
            'goal' => 'Build structured pre-exam study and relaxation habits',
            'strategy' => 'Weekly 15-minute breathing check-ins and study planner',
            'target_date' => now()->addWeeks(2)->format('Y-m-d'),
        ])
        ->assertSessionHasNoErrors();

    expect($case->fresh()->status)->toBe(CaseStatus::ActiveIntervention);
    $plan = InterventionPlan::query()->where('guidance_case_id', $case->id)->firstOrFail();

    $this->actingAs($counselor)
        ->patch(route('cases.interventions.update', [$case, $plan]), [
            'status' => InterventionStatus::Completed->value,
            'outcome_notes' => 'Learner reported significantly improved confidence.',
        ])
        ->assertSessionHasNoErrors();

    expect($plan->fresh()->status)->toBe(InterventionStatus::Completed);
    expect($plan->fresh()->completed_at)->not->toBeNull();

    // 6. Outbound external referral -> auto-advances to Stage 5 (ExternalReferralOrFollowUp)
    $this->actingAs($counselor)
        ->post(route('referrals.store'), [
            'learner_id' => $learner->id,
            'guidance_case_id' => $case->id,
            'direction' => ReferralDirection::Outbound->value,
            'external_agency' => 'Cotabato Provincial RHU Psychosocial Unit',
            'observable_reason' => 'Recommended specialist sleep & stress evaluation.',
            'urgency' => PriorityLevel::Moderate->value,
        ])
        ->assertSessionHasNoErrors();

    expect($case->fresh()->status)->toBe(CaseStatus::ExternalReferralOrFollowUp);

    // 7. Close case -> Stage 6 (ResolvedClosed) with complete audit trail
    $this->actingAs($counselor)
        ->patch(route('cases.status.update', $case), [
            'status' => CaseStatus::ResolvedClosed->value,
            'note' => 'Goals achieved and learner stable.',
            'resolution_category' => 'Goals Met',
        ])
        ->assertSessionHasNoErrors();

    $case->refresh();
    expect($case->status)->toBe(CaseStatus::ResolvedClosed);
    expect($case->closed_at)->not->toBeNull();
    expect($case->statusLogs()->count())->toBeGreaterThanOrEqual(6);

    // Counselor sees decrypted clinical note on Learner 360 profile
    $this->actingAs($counselor)
        ->get(route('learner-records.show', $learner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewConfidentialNotes', true)
            ->has('confidentialNotes', 1)
            ->where('confidentialNotes.0.session_notes', $secretClinicalNote),
        );
});

test('strict confidentiality prevents admin, principal, adviser, learner, and cross-campus counselors from accessing cases', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $counselorA = User::factory()->forTenant($campusA)->create();
    $counselorA->assignRole(UserRole::Counselor->value);

    $counselorB = User::factory()->forTenant($campusB)->create();
    $counselorB->assignRole(UserRole::Counselor->value);

    $principalA = User::factory()->forTenant($campusA)->create();
    $principalA->assignRole(UserRole::Principal->value);

    $adviserA = User::factory()->forTenant($campusA)->create();
    $adviserA->assignRole(UserRole::Adviser->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $learnerA = User::factory()->forTenant($campusA)->create();
    $learnerA->assignRole(UserRole::Student->value);

    $caseA = GuidanceCase::query()->create([
        'tenant_id' => $campusA->id,
        'case_code' => GuidanceCase::generateCode(),
        'learner_id' => $learnerA->id,
        'counselor_id' => $counselorA->id,
        'source' => 'counselor_intake',
        'priority_level' => PriorityLevel::HighUrgent->value,
        'status' => CaseStatus::InitialConsultation->value,
        'opened_at' => now(),
    ]);

    foreach ([$admin, $principalA, $adviserA, $learnerA] as $unauthorized) {
        $this->actingAs($unauthorized)->get(route('cases.index'))->assertForbidden();
        $this->actingAs($unauthorized)->get(route('cases.show', $caseA))->assertForbidden();
    }

    // Cross-campus counselor gets 404
    $this->actingAs($counselorB)->get(route('cases.show', $caseA))->assertNotFound();

    // Principal still gets null confidentialNotes on learner record
    $this->actingAs($principalA)
        ->get(route('learner-records.show', $learnerA))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewConfidentialNotes', false)
            ->where('confidentialNotes', null),
        );
});
