<?php

use App\Enums\SchoolActivityType;
use App\Enums\UserRole;
use App\Models\ClassSchedule;
use App\Models\CounselorAvailability;
use App\Models\CounselorUnavailability;
use App\Models\GradeLevel;
use App\Models\LearnerProfile;
use App\Models\SchoolActivity;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('guidance associate has full learner profile and confidential tab access while principal is restricted from confidential notes', function () {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'Narra']);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $learner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $learner->assignRole(UserRole::Student->value);

    $this->actingAs($counselor)
        ->get(route('learner-records.show', $learner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('records/Show')
            ->where('canViewConfidentialNotes', true)
            ->where('canManageProfile', true),
        );

    $this->actingAs($principal)
        ->get(route('learner-records.show', $learner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('records/Show')
            ->where('canViewConfidentialNotes', false)
            ->where('confidentialNotes', null)
            ->where('canManageProfile', true),
        );

    $this->actingAs($counselor)
        ->put(route('learner-records.profile.update', $learner), [
            'lrn' => '120804109999',
            'birthdate' => '2010-05-12',
            'sex' => 'female',
            'guardian_name' => 'Rosa Reyes',
            'guardian_relationship' => 'Mother',
            'guardian_phone' => '+63 917 000 1234',
            'home_address' => 'Kabacan, Cotabato',
            'has_parental_consent' => true,
        ])
        ->assertSessionHasNoErrors();

    $profile = LearnerProfile::query()->where('user_id', $learner->id)->first();
    expect($profile)->not->toBeNull();
    expect($profile->lrn)->toBe('120804109999');
    expect($profile->parental_consent_signed_at)->not->toBeNull();
});

test('class adviser only views learners in their advisory section and cannot edit profiles or view confidential notes', function () {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);

    $adviser = User::factory()->forTenant($campus)->create();
    $adviser->assignRole(UserRole::Adviser->value);

    $mySection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $adviser->id,
    ]);
    $otherSection = Section::factory()->forGradeLevel($grade)->create(['name' => 'Molave']);

    $myLearner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $mySection->id,
    ]);
    $myLearner->assignRole(UserRole::Student->value);

    $otherLearner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $otherSection->id,
    ]);
    $otherLearner->assignRole(UserRole::Student->value);

    $this->actingAs($adviser)
        ->get(route('learner-records.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isAdviserScope', true)
            ->where('canViewConfidentialNotes', false)
            ->has('learners.data', 1)
            ->where('learners.data.0.id', $myLearner->id),
        );

    $this->actingAs($adviser)
        ->get(route('learner-records.show', $myLearner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewConfidentialNotes', false)
            ->where('confidentialNotes', null)
            ->where('canManageProfile', false),
        );

    $this->actingAs($adviser)->get(route('learner-records.show', $otherLearner))->assertNotFound();

    $this->actingAs($adviser)
        ->put(route('learner-records.profile.update', $myLearner), [
            'guardian_name' => 'Unauthorized Edit',
            'has_parental_consent' => false,
        ])
        ->assertForbidden();
});

test('division admin and learners cannot access individual learner records directory', function (string $role, bool $campusScoped) {
    $campus = Tenant::factory()->create();
    $actor = $campusScoped
        ? User::factory()->forTenant($campus)->create()
        : User::factory()->create();
    $actor->assignRole($role);

    $this->actingAs($actor)->get(route('learner-records.index'))->assertForbidden();
})->with([
    'division admin' => [UserRole::Admin->value, false],
    'learner' => [UserRole::Student->value, true],
]);

test('principal and guidance associate manage campus timetables and school activities with cross-campus isolation', function (string $role) {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $actorA = User::factory()->forTenant($campusA)->create();
    $actorA->assignRole($role);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create();
    $sectionA = Section::factory()->forGradeLevel($gradeA)->create();

    $gradeB = GradeLevel::factory()->forTenant($campusB)->create();
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create();
    $scheduleB = ClassSchedule::factory()->forSection($sectionB)->create();
    $activityB = SchoolActivity::factory()->forTenant($campusB)->create();

    $this->actingAs($actorA)
        ->post(route('class-schedules.store'), [
            'section_id' => $sectionA->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'subject_name' => 'Mathematics 10',
            'is_core_subject' => true,
        ])
        ->assertSessionHasNoErrors();

    expect(ClassSchedule::query()->where('tenant_id', $campusA->id)->where('subject_name', 'Mathematics 10')->exists())->toBeTrue();

    $this->actingAs($actorA)
        ->post(route('school-activities.store'), [
            'title' => 'Midterm Exam',
            'activity_type' => SchoolActivityType::Exam->value,
            'starts_at' => now()->addDays(5)->setTime(8, 0)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(5)->setTime(12, 0)->format('Y-m-d\TH:i'),
            'blocks_counseling' => true,
        ])
        ->assertSessionHasNoErrors();

    expect(SchoolActivity::query()->where('tenant_id', $campusA->id)->where('title', 'Midterm Exam')->exists())->toBeTrue();

    // Cross-campus probes return 404
    $this->actingAs($actorA)->delete(route('class-schedules.destroy', $scheduleB))->assertNotFound();
    $this->actingAs($actorA)->delete(route('school-activities.destroy', $activityB))->assertNotFound();
})->with([
    'principal' => UserRole::Principal->value,
    'guidance associate' => UserRole::Counselor->value,
]);

test('only guidance associates manage their own availability windows and blackout dates', function () {
    $campus = Tenant::factory()->create();

    $counselorOne = User::factory()->forTenant($campus)->create();
    $counselorOne->assignRole(UserRole::Counselor->value);

    $counselorTwo = User::factory()->forTenant($campus)->create();
    $counselorTwo->assignRole(UserRole::Counselor->value);

    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $this->actingAs($principal)->get(route('availability.index'))->assertForbidden();

    $this->actingAs($counselorOne)
        ->post(route('availability.store'), [
            'day_of_week' => 2,
            'start_time' => '09:00',
            'end_time' => '11:30',
            'slot_duration_minutes' => 45,
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    $slot = CounselorAvailability::query()->where('counselor_id', $counselorOne->id)->first();
    expect($slot)->not->toBeNull();

    $this->actingAs($counselorOne)
        ->post(route('unavailabilities.store'), [
            'starts_at' => now()->addDays(3)->setTime(13, 0)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(3)->setTime(15, 0)->format('Y-m-d\TH:i'),
            'reason' => 'Division Training',
        ])
        ->assertSessionHasNoErrors();

    $blackout = CounselorUnavailability::query()->where('counselor_id', $counselorOne->id)->first();
    expect($blackout)->not->toBeNull();

    // Another counselor cannot delete counselorOne's slot or blackout
    $this->actingAs($counselorTwo)->delete(route('availability.destroy', $slot))->assertNotFound();
    $this->actingAs($counselorTwo)->delete(route('unavailabilities.destroy', $blackout))->assertNotFound();

    // Owner can delete both
    $this->actingAs($counselorOne)->delete(route('availability.destroy', $slot))->assertSessionHasNoErrors();
    $this->actingAs($counselorOne)->delete(route('unavailabilities.destroy', $blackout))->assertSessionHasNoErrors();
});
