<?php

use App\Enums\AppointmentMode;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PriorityLevel;
use App\Enums\SchoolActivityType;
use App\Enums\UserRole;
use App\Models\ClassSchedule;
use App\Models\CounselorAvailability;
use App\Models\CounselorUnavailability;
use App\Models\GradeLevel;
use App\Models\GuidanceAppointment;
use App\Models\SchoolActivity;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Scheduling\ConflictFreeScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('conflict-free scheduler avoids core subjects, blocking exams, and counselor blackouts while preferring vacant periods', function () {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'Narra']);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $learner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
    ]);
    $learner->assignRole(UserRole::Student->value);

    // Fix reference Monday at 07:00
    $monday = CarbonImmutable::parse('next monday')->setTime(7, 0);

    // Counselor available Monday 08:00-12:00 in 60-minute slots
    CounselorAvailability::factory()->forCounselor($counselor)->create([
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
        'slot_duration_minutes' => 60,
        'is_active' => true,
    ]);

    // 08:00-09:00 Core Mathematics (MUST be excluded)
    ClassSchedule::factory()->forSection($section)->create([
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
        'subject_name' => 'Mathematics 10',
        'is_core_subject' => true,
    ]);

    // 09:00-10:00 Blocking Campus Assembly (MUST be excluded)
    SchoolActivity::factory()->forTenant($campus)->create([
        'title' => 'School Assembly',
        'activity_type' => SchoolActivityType::Assembly->value,
        'starts_at' => $monday->setTime(9, 0),
        'ends_at' => $monday->setTime(10, 0),
        'blocks_counseling' => true,
    ]);

    // 10:00-11:00 Flexible Homeroom (allowed, score 20)
    ClassSchedule::factory()->forSection($section)->create([
        'day_of_week' => 1,
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
        'subject_name' => 'Homeroom Guidance',
        'is_core_subject' => false,
    ]);

    // 11:00-12:00 Vacant period (ideal, score 0) — should be ranked #1!
    $scheduler = app(ConflictFreeScheduler::class);
    $slots = $scheduler->suggestSlots(
        learner: $learner,
        counselor: $counselor,
        priority: PriorityLevel::Moderate,
        durationMinutes: 60,
        from: $monday,
        limit: 3,
    );

    expect($slots)->not->toBeEmpty();
    // Top slot must be 11:00-12:00 (zero conflict)
    expect($slots[0]['conflict_score'])->toBe(0);
    expect($slots[0]['starts_at_input'])->toBe($monday->setTime(11, 0)->format('Y-m-d\TH:i'));

    // Second slot on Monday is 10:00-11:00 (flexible Homeroom)
    $mondaySlots = array_values(array_filter(
        $slots,
        fn (array $slot): bool => str_starts_with($slot['starts_at_input'], $monday->format('Y-m-d')),
    ));
    $hours = array_map(fn (array $slot): string => substr($slot['starts_at_input'], 11, 5), $mondaySlots);
    expect($hours)->not->toContain('08:00');
    expect($hours)->not->toContain('09:00');

    // Add blackout on 11:00-12:00 and confirm it is excluded
    CounselorUnavailability::factory()->forCounselor($counselor)->create([
        'starts_at' => $monday->setTime(11, 0),
        'ends_at' => $monday->setTime(12, 0),
    ]);

    $slotsAfterBlackout = $scheduler->suggestSlots(
        learner: $learner,
        counselor: $counselor,
        priority: PriorityLevel::HighUrgent,
        durationMinutes: 60,
        from: $monday,
        limit: 2,
    );

    $mondayAfterHours = array_map(
        fn (array $slot): string => substr($slot['starts_at_input'], 11, 5),
        array_filter($slotsAfterBlackout, fn (array $slot): bool => str_starts_with($slot['starts_at_input'], $monday->format('Y-m-d'))),
    );
    expect($mondayAfterHours)->not->toContain('11:00');
    expect($mondayAfterHours)->toContain('10:00');
});

test('scheduling an appointment notifies learner and issues a non-confidential excuse pass to the class adviser', function () {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);

    $adviser = User::factory()->forTenant($campus)->create();
    $adviser->assignRole(UserRole::Adviser->value);

    $otherAdviser = User::factory()->forTenant($campus)->create();
    $otherAdviser->assignRole(UserRole::Adviser->value);

    $section = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $adviser->id,
    ]);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $learner = User::factory()->forTenant($campus)->create([
        'name' => 'Maria Learner',
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $learner->assignRole(UserRole::Student->value);

    $start = now()->addDays(2)->setTime(14, 0);
    $end = $start->copy()->addMinutes(45);

    $this->actingAs($counselor)
        ->post(route('appointments.store'), [
            'learner_id' => $learner->id,
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $end->format('Y-m-d\TH:i'),
            'appointment_type' => AppointmentType::Initial->value,
            'mode' => AppointmentMode::InPerson->value,
            'location' => 'School Guidance Office',
            'slot_rationale' => 'Vacant period — zero class conflicts',
        ])
        ->assertSessionHasNoErrors();

    $appointment = GuidanceAppointment::query()->first();
    expect($appointment)->not->toBeNull();
    expect($appointment->excuse_pass_code)->toStartWith('EXC-');
    expect($appointment->adviser_notified_at)->not->toBeNull();

    // Learner & Class Adviser both received in-app notifications
    expect($learner->notifications()->count())->toBe(1);
    expect($adviser->notifications()->count())->toBe(1);

    // Adviser sees excuse pass for their section; another adviser does not
    $this->actingAs($adviser)
        ->get(route('excuse-passes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('adviser/Excuses')
            ->has('passes.data', 1)
            ->where('passes.data.0.excuse_pass_code', $appointment->excuse_pass_code),
        );

    $this->actingAs($otherAdviser)
        ->get(route('excuse-passes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('passes.data', 0));

    // Principal sees anonymized appointment list and cannot schedule appointments
    $this->actingAs($principal)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageAppointments', false)
            ->where('appointments.data.0.learner.name', 'Campus Learner (Anonymized)'),
        );

    $this->actingAs($principal)->post(route('appointments.store'), [
        'learner_id' => $learner->id,
        'starts_at' => $start->format('Y-m-d\TH:i'),
        'ends_at' => $end->format('Y-m-d\TH:i'),
    ])->assertForbidden();

    // Counselor can mark appointment completed
    $this->actingAs($counselor)
        ->patch(route('appointments.status.update', $appointment), [
            'status' => AppointmentStatus::Completed->value,
        ])
        ->assertSessionHasNoErrors();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Completed);
});

test('appointment reminder command dispatches 24h and 1h reminders idempotently', function () {
    $campus = Tenant::factory()->create();
    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $learner = User::factory()->forTenant($campus)->create();
    $learner->assignRole(UserRole::Student->value);

    $upcoming24h = GuidanceAppointment::query()->create([
        'tenant_id' => $campus->id,
        'learner_id' => $learner->id,
        'counselor_id' => $counselor->id,
        'starts_at' => now()->addHours(12),
        'ends_at' => now()->addHours(13),
        'status' => AppointmentStatus::Scheduled->value,
        'appointment_type' => AppointmentType::Initial->value,
        'mode' => AppointmentMode::InPerson->value,
        'location' => 'School Guidance Office',
        'excuse_pass_code' => 'EXC-TEST-24H',
    ]);

    $upcoming1h = GuidanceAppointment::query()->create([
        'tenant_id' => $campus->id,
        'learner_id' => $learner->id,
        'counselor_id' => $counselor->id,
        'starts_at' => now()->addMinutes(30),
        'ends_at' => now()->addMinutes(75),
        'status' => AppointmentStatus::Confirmed->value,
        'appointment_type' => AppointmentType::FollowUp->value,
        'mode' => AppointmentMode::InPerson->value,
        'location' => 'School Guidance Office',
        'excuse_pass_code' => 'EXC-TEST-1H',
    ]);

    $this->artisan('carelink:send-appointment-reminders')->assertSuccessful();

    expect($upcoming24h->fresh()->reminder_24h_sent_at)->not->toBeNull();
    expect($upcoming1h->fresh()->reminder_1h_sent_at)->not->toBeNull();
    expect($learner->notifications()->count())->toBe(2);

    // Second run sends zero duplicates
    $this->artisan('carelink:send-appointment-reminders')->assertSuccessful();
    expect($learner->notifications()->count())->toBe(2);
});
