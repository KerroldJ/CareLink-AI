<?php

use App\Enums\ResourceCategory;
use App\Enums\UserRole;
use App\Models\GuidanceAppointment;
use App\Models\GuidanceCase;
use App\Models\ScreeningSubmission;
use App\Models\SelfHelpResource;
use App\Models\SevereCaseAlert;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SdoCotabatoDemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('division admin and guidance associate manage self-help guides while other roles have read-only access', function () {
    $campus = Tenant::factory()->create();

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $adviser = User::factory()->forTenant($campus)->create();
    $adviser->assignRole(UserRole::Adviser->value);

    $learner = User::factory()->forTenant($campus)->create();
    $learner->assignRole(UserRole::Student->value);

    // Counselor publishes a guide
    $this->actingAs($counselor)
        ->post(route('resources.store'), [
            'title' => 'Calm Breathing Before Exams',
            'category' => ResourceCategory::StressAnxiety->value,
            'school_level' => 'all',
            'summary' => 'Quick box-breathing technique for test readiness.',
            'content' => 'Breathe in for 4 seconds, hold 4, exhale 4, pause 4.',
            'reading_minutes' => 2,
            'is_featured' => true,
            'is_published' => true,
        ])
        ->assertSessionHasNoErrors();

    $resource = SelfHelpResource::query()->firstOrFail();

    // All roles can view the library
    foreach ([$admin, $counselor, $principal, $adviser, $learner] as $viewer) {
        $this->actingAs($viewer)
            ->get(route('resources.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/Index')
                ->has('resources', 1)
                ->where('resources.0.title', 'Calm Breathing Before Exams'),
            );
    }

    // Principal, Adviser, and Learner cannot create or delete guides
    foreach ([$principal, $adviser, $learner] as $readOnlyActor) {
        $this->actingAs($readOnlyActor)->post(route('resources.store'), [
            'title' => 'Unauthorized',
            'category' => ResourceCategory::StudySkills->value,
            'school_level' => 'all',
            'summary' => 'Denied',
            'content' => 'Denied',
            'reading_minutes' => 2,
        ])->assertForbidden();

        $this->actingAs($readOnlyActor)->delete(route('resources.destroy', $resource))->assertForbidden();
    }

    // Division Admin can update and delete
    $this->actingAs($admin)->put(route('resources.update', $resource), [
        'title' => 'Calm Breathing Before Exams (Updated)',
        'category' => ResourceCategory::StressAnxiety->value,
        'school_level' => 'all',
        'summary' => 'Updated summary.',
        'content' => 'Updated content.',
        'reading_minutes' => 3,
        'is_featured' => true,
        'is_published' => true,
    ])->assertSessionHasNoErrors();

    expect($resource->fresh()->title)->toBe('Calm Breathing Before Exams (Updated)');
});

test('SDO Cotabato demo seeder populates realistic schools, screenings, cases, alerts, and resources idempotently', function () {
    $this->seed(SdoCotabatoDemoSeeder::class);

    $schoolCount = Tenant::query()->count();
    $submissionCount = ScreeningSubmission::query()->count();
    $caseCount = GuidanceCase::query()->count();
    $alertCount = SevereCaseAlert::query()->count();
    $appointmentCount = GuidanceAppointment::query()->count();
    $resourceCount = SelfHelpResource::query()->count();

    expect($schoolCount)->toBeGreaterThanOrEqual(7);
    expect($submissionCount)->toBeGreaterThanOrEqual(25);
    expect($caseCount)->toBeGreaterThanOrEqual(15);
    expect($alertCount)->toBeGreaterThanOrEqual(5);
    expect($appointmentCount)->toBeGreaterThanOrEqual(14);
    expect($resourceCount)->toBe(6);

    // Second run must be completely idempotent
    $this->seed(SdoCotabatoDemoSeeder::class);

    expect(Tenant::query()->count())->toBe($schoolCount);
    expect(ScreeningSubmission::query()->count())->toBe($submissionCount);
    expect(GuidanceCase::query()->count())->toBe($caseCount);
    expect(SelfHelpResource::query()->count())->toBe($resourceCount);
});
