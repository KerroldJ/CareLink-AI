<?php

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('admin dashboard shows global campus and user metrics', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $activeCampus = Tenant::factory()->create(['name' => 'North Campus', 'is_active' => true]);
    $inactiveCampus = Tenant::factory()->create(['name' => 'South Campus', 'is_active' => false]);

    $principal = User::factory()->forTenant($activeCampus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $counselor = User::factory()->forTenant($activeCampus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $grade = GradeLevel::factory()->forTenant($activeCampus)->create(['name' => 'Grade 10']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'Narra']);

    $student = User::factory()->forTenant($activeCampus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $student->assignRole(UserRole::Student->value);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', UserRole::Admin->value)
            ->where('stats.campuses_total', 2)
            ->where('stats.campuses_active', 1)
            ->where('stats.campuses_inactive', 1)
            ->where('stats.principals', 1)
            ->where('stats.counselors', 1)
            ->where('stats.students', 1)
            ->where('stats.assigned_students', 1)
            ->has('campusesOverview', 2)
            ->where('campusesOverview.0.id', $activeCampus->id)
            ->where('campusesOverview.1.id', $inactiveCampus->id),
        );
});

test('principal and guidance counselor dashboards are strictly scoped to their own campus', function (string $role) {
    $campusA = Tenant::factory()->create(['name' => 'Campus A']);
    $campusB = Tenant::factory()->create(['name' => 'Campus B']);

    $actor = User::factory()->forTenant($campusA)->create();
    $actor->assignRole($role);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['name' => 'Grade 9']);
    $sectionA = Section::factory()->forGradeLevel($gradeA)->create(['name' => 'Rizal']);

    $studentA = User::factory()->forTenant($campusA)->create([
        'grade_level_id' => $gradeA->id,
        'section_id' => $sectionA->id,
        'grade_level' => 'Grade 9',
        'section' => 'Rizal',
    ]);
    $studentA->assignRole(UserRole::Student->value);

    // Other campus records that must never leak into Campus A's dashboard
    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 12']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'Bonifacio']);
    $studentB = User::factory()->forTenant($campusB)->create([
        'grade_level_id' => $gradeB->id,
        'section_id' => $sectionB->id,
        'grade_level' => 'Grade 12',
        'section' => 'Bonifacio',
    ]);
    $studentB->assignRole(UserRole::Student->value);

    $this->actingAs($actor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', $role)
            ->where('campus.id', $campusA->id)
            ->where('stats.students', 1)
            ->where('stats.assigned_students', 1)
            ->where('stats.grade_levels', 1)
            ->where('stats.sections', 1)
            ->has('academicOverview', 1)
            ->where('academicOverview.0.id', $gradeA->id)
            ->where('academicOverview.0.sections.0.id', $sectionA->id),
        );
})->with([
    'principal' => UserRole::Principal->value,
    'guidance counselor' => UserRole::Counselor->value,
]);

test('class adviser dashboard only shows learners in their assigned advisory section', function () {
    $campus = Tenant::factory()->create(['name' => 'Kabacan NHS']);

    $adviser = User::factory()->forTenant($campus)->create();
    $adviser->assignRole(UserRole::Adviser->value);

    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);
    $advisorySection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $adviser->id,
    ]);
    $otherSection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Molave',
    ]);

    $myLearner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $advisorySection->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $myLearner->assignRole(UserRole::Student->value);

    $otherLearner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $otherSection->id,
        'grade_level' => 'Grade 10',
        'section' => 'Molave',
    ]);
    $otherLearner->assignRole(UserRole::Student->value);

    $this->actingAs($adviser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', UserRole::Adviser->value)
            ->where('stats.sections', 1)
            ->where('stats.students', 1)
            ->has('recentUsers', 1)
            ->where('recentUsers.0.id', $myLearner->id),
        );
});
