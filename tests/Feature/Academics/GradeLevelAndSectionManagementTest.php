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

test('principal and guidance counselor can create, rename, and delete grade levels and sections within their campus', function (string $role) {
    $campusA = Tenant::factory()->create(['name' => 'North Campus']);
    $campusB = Tenant::factory()->create(['name' => 'South Campus']);

    $actor = User::factory()->forTenant($campusA)->create();
    $actor->assignRole($role);

    // Same grade name already exists in another campus and should not conflict
    GradeLevel::factory()->forTenant($campusB)->create([
        'name' => 'Grade 10',
        'sort_order' => 10,
    ]);

    $this->actingAs($actor)
        ->from(route('grade-levels.index'))
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusA->id,
            'name' => 'Grade 10',
            'sort_order' => 10,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('grade-levels.index'));

    $gradeA = GradeLevel::query()
        ->where('tenant_id', $campusA->id)
        ->where('name', 'Grade 10')
        ->first();

    expect($gradeA)->not->toBeNull();

    // Duplicate grade name inside the same campus is rejected
    $this->actingAs($actor)
        ->from(route('grade-levels.index'))
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusA->id,
            'name' => 'Grade 10',
            'sort_order' => 10,
        ])
        ->assertSessionHasErrors('name');

    // Add a section under Grade 10
    $this->actingAs($actor)
        ->from(route('grade-levels.index'))
        ->post(route('sections.store'), [
            'grade_level_id' => $gradeA->id,
            'name' => 'Narra',
        ])
        ->assertSessionHasNoErrors();

    $section = Section::query()
        ->where('grade_level_id', $gradeA->id)
        ->where('name', 'Narra')
        ->first();

    expect($section)->not->toBeNull();
    expect($section->tenant_id)->toBe($campusA->id);

    // Rename grade & section and verify index response
    $this->actingAs($actor)
        ->put(route('grade-levels.update', $gradeA), [
            'name' => 'Grade 10 - JHS',
            'sort_order' => 10,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($actor)
        ->put(route('sections.update', $section), [
            'name' => 'Molave',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($actor)
        ->get(route('grade-levels.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academics/Index')
            ->where('canSelectCampus', false)
            ->has('gradeLevels', 1)
            ->where('gradeLevels.0.name', 'Grade 10 - JHS')
            ->where('gradeLevels.0.sections.0.name', 'Molave'),
        );

    // Delete empty section and grade level
    $this->actingAs($actor)->delete(route('sections.destroy', $section))->assertSessionHasNoErrors();
    $this->assertModelMissing($section);

    $this->actingAs($actor)->delete(route('grade-levels.destroy', $gradeA))->assertSessionHasNoErrors();
    $this->assertModelMissing($gradeA);
})->with([
    'principal' => UserRole::Principal->value,
    'guidance counselor' => UserRole::Counselor->value,
]);

test('renaming a grade level or section syncs assigned student labels and prevents deleting assigned ones', function () {
    $campus = Tenant::factory()->create();
    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 11']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'STEM-A']);

    $student = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 11',
        'section' => 'STEM-A',
    ]);
    $student->assignRole(UserRole::Student->value);

    $this->actingAs($counselor)->put(route('grade-levels.update', $grade), [
        'name' => 'Grade 11 Senior',
        'sort_order' => 11,
    ])->assertSessionHasNoErrors();

    $this->actingAs($counselor)->put(route('sections.update', $section), [
        'name' => 'STEM-Alpha',
    ])->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->grade_level)->toBe('Grade 11 Senior');
    expect($student->section)->toBe('STEM-Alpha');

    $this->actingAs($counselor)
        ->from(route('grade-levels.index'))
        ->delete(route('sections.destroy', $section))
        ->assertSessionHasErrors('section');
    $this->assertModelExists($section);

    $this->actingAs($counselor)
        ->from(route('grade-levels.index'))
        ->delete(route('grade-levels.destroy', $grade))
        ->assertSessionHasErrors('grade_level');
    $this->assertModelExists($grade);
});

test('principal and guidance counselor manage grades and sections strictly within their own school campus', function (string $role) {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $actorA = User::factory()->forTenant($campusA)->create();
    $actorA->assignRole($role);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['name' => 'Grade 8']);
    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 9']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'Rizal']);

    // Actor only sees own campus grades
    $this->actingAs($actorA)
        ->get(route('grade-levels.index', ['tenant_id' => $campusB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSelectCampus', false)
            ->has('gradeLevels', 1)
            ->where('gradeLevels.0.id', $gradeA->id),
        );

    // Creating a grade locks tenant_id to actor's campus even if another tenant_id is passed
    $this->actingAs($actorA)
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusB->id,
            'name' => 'Grade 7',
            'sort_order' => 7,
        ])
        ->assertSessionHasNoErrors();

    $createdGrade = GradeLevel::query()->where('name', 'Grade 7')->first();
    expect($createdGrade?->tenant_id)->toBe($campusA->id);

    // Actor cannot create section under another campus's grade
    $this->actingAs($actorA)
        ->from(route('grade-levels.index'))
        ->post(route('sections.store'), [
            'grade_level_id' => $gradeB->id,
            'name' => 'Unauthorized Section',
        ])
        ->assertSessionHasErrors('grade_level_id');

    // Cross-campus update/delete probes return 404
    $this->actingAs($actorA)
        ->put(route('grade-levels.update', $gradeB), [
            'name' => 'Tampered',
            'sort_order' => 1,
        ])
        ->assertNotFound();

    $this->actingAs($actorA)
        ->delete(route('grade-levels.destroy', $gradeB))
        ->assertNotFound();

    $this->actingAs($actorA)
        ->put(route('sections.update', $sectionB), [
            'name' => 'Tampered Section',
        ])
        ->assertNotFound();

    $this->actingAs($actorA)
        ->delete(route('sections.destroy', $sectionB))
        ->assertNotFound();
})->with([
    'principal' => UserRole::Principal->value,
    'guidance counselor' => UserRole::Counselor->value,
]);

test('admins and students cannot access grade and section management', function (string $role, bool $campusScoped) {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create();
    $section = Section::factory()->forGradeLevel($grade)->create();

    $user = $campusScoped
        ? User::factory()->forTenant($campus)->create()
        : User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.permissions', fn ($permissions) => ! collect($permissions)->contains('academics.view')),
        );

    $this->actingAs($user)->get(route('grade-levels.index'))->assertForbidden();

    $this->actingAs($user)->post(route('grade-levels.store'), [
        'tenant_id' => $campus->id,
        'name' => 'Denied Grade',
    ])->assertForbidden();

    $this->actingAs($user)->put(route('grade-levels.update', $grade), [
        'name' => 'Denied Update',
        'sort_order' => 1,
    ])->assertForbidden();

    $this->actingAs($user)->delete(route('grade-levels.destroy', $grade))->assertForbidden();

    $this->actingAs($user)->post(route('sections.store'), [
        'grade_level_id' => $grade->id,
        'name' => 'Denied Section',
    ])->assertForbidden();

    $this->actingAs($user)->put(route('sections.update', $section), [
        'name' => 'Denied Section Update',
    ])->assertForbidden();

    $this->actingAs($user)->delete(route('sections.destroy', $section))->assertForbidden();
})->with([
    'admin' => [UserRole::Admin->value, false],
    'student' => [UserRole::Student->value, true],
]);
