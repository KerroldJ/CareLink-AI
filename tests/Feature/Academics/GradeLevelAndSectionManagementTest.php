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

test('admin can create, rename, and delete grade levels and sections per campus', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campusA = Tenant::factory()->create(['name' => 'North Campus']);
    $campusB = Tenant::factory()->create(['name' => 'South Campus']);

    $this->actingAs($admin)
        ->from(route('grade-levels.index'))
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusA->id,
            'name' => 'Grade 10',
            'sort_order' => 10,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('grade-levels.index'));

    // Same grade name is allowed in a different school campus
    $this->actingAs($admin)
        ->from(route('grade-levels.index'))
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusB->id,
            'name' => 'Grade 10',
            'sort_order' => 10,
        ])
        ->assertSessionHasNoErrors();

    $gradeA = GradeLevel::query()
        ->where('tenant_id', $campusA->id)
        ->where('name', 'Grade 10')
        ->first();

    expect($gradeA)->not->toBeNull();

    // Duplicate grade name inside the same campus is rejected
    $this->actingAs($admin)
        ->from(route('grade-levels.index'))
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusA->id,
            'name' => 'Grade 10',
            'sort_order' => 10,
        ])
        ->assertSessionHasErrors('name');

    // Add a section under Grade 10
    $this->actingAs($admin)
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
    $this->actingAs($admin)
        ->put(route('grade-levels.update', $gradeA), [
            'name' => 'Grade 10 - JHS',
            'sort_order' => 10,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->put(route('sections.update', $section), [
            'name' => 'Molave',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->get(route('grade-levels.index', ['tenant_id' => $campusA->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academics/Index')
            ->has('gradeLevels', 1)
            ->where('gradeLevels.0.name', 'Grade 10 - JHS')
            ->where('gradeLevels.0.sections.0.name', 'Molave'),
        );

    // Delete empty section and grade level
    $this->actingAs($admin)->delete(route('sections.destroy', $section))->assertSessionHasNoErrors();
    $this->assertModelMissing($section);

    $this->actingAs($admin)->delete(route('grade-levels.destroy', $gradeA))->assertSessionHasNoErrors();
    $this->assertModelMissing($gradeA);
});

test('renaming a grade level or section syncs assigned student labels and prevents deleting assigned ones', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 11']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'STEM-A']);

    $student = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 11',
        'section' => 'STEM-A',
    ]);
    $student->assignRole(UserRole::Student->value);

    $this->actingAs($admin)->put(route('grade-levels.update', $grade), [
        'name' => 'Grade 11 Senior',
        'sort_order' => 11,
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->put(route('sections.update', $section), [
        'name' => 'STEM-Alpha',
    ])->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->grade_level)->toBe('Grade 11 Senior');
    expect($student->section)->toBe('STEM-Alpha');

    $this->actingAs($admin)
        ->from(route('grade-levels.index'))
        ->delete(route('sections.destroy', $section))
        ->assertSessionHasErrors('section');
    $this->assertModelExists($section);

    $this->actingAs($admin)
        ->from(route('grade-levels.index'))
        ->delete(route('grade-levels.destroy', $grade))
        ->assertSessionHasErrors('grade_level');
    $this->assertModelExists($grade);
});

test('principal manages grades and sections strictly within their own school campus', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $principalA = User::factory()->forTenant($campusA)->create();
    $principalA->assignRole(UserRole::Principal->value);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['name' => 'Grade 8']);
    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 9']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'Rizal']);

    // Principal only sees own campus grades
    $this->actingAs($principalA)
        ->get(route('grade-levels.index', ['tenant_id' => $campusB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSelectCampus', false)
            ->has('gradeLevels', 1)
            ->where('gradeLevels.0.id', $gradeA->id),
        );

    // Creating a grade locks tenant_id to principal's campus even if another tenant_id is passed
    $this->actingAs($principalA)
        ->post(route('grade-levels.store'), [
            'tenant_id' => $campusB->id,
            'name' => 'Grade 7',
            'sort_order' => 7,
        ])
        ->assertSessionHasNoErrors();

    $createdGrade = GradeLevel::query()->where('name', 'Grade 7')->first();
    expect($createdGrade?->tenant_id)->toBe($campusA->id);

    // Principal cannot create section under another campus's grade
    $this->actingAs($principalA)
        ->from(route('grade-levels.index'))
        ->post(route('sections.store'), [
            'grade_level_id' => $gradeB->id,
            'name' => 'Unauthorized Section',
        ])
        ->assertSessionHasErrors('grade_level_id');

    // Cross-campus update/delete probes return 404
    $this->actingAs($principalA)
        ->put(route('grade-levels.update', $gradeB), [
            'name' => 'Tampered',
            'sort_order' => 1,
        ])
        ->assertNotFound();

    $this->actingAs($principalA)
        ->delete(route('grade-levels.destroy', $gradeB))
        ->assertNotFound();

    $this->actingAs($principalA)
        ->put(route('sections.update', $sectionB), [
            'name' => 'Tampered Section',
        ])
        ->assertNotFound();

    $this->actingAs($principalA)
        ->delete(route('sections.destroy', $sectionB))
        ->assertNotFound();
});

test('counselors and students cannot access grade and section management', function (string $role) {
    $campus = Tenant::factory()->create();
    $grade = GradeLevel::factory()->forTenant($campus)->create();

    $user = User::factory()->forTenant($campus)->create();
    $user->assignRole($role);

    $this->actingAs($user)->get(route('grade-levels.index'))->assertForbidden();

    $this->actingAs($user)->post(route('grade-levels.store'), [
        'tenant_id' => $campus->id,
        'name' => 'Denied Grade',
    ])->assertForbidden();

    $this->actingAs($user)->post(route('sections.store'), [
        'grade_level_id' => $grade->id,
        'name' => 'Denied Section',
    ])->assertForbidden();
})->with([
    'counselor' => UserRole::Counselor->value,
    'student' => UserRole::Student->value,
]);
