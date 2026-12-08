<?php

use App\Enums\SchoolLevel;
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

test('full school delegation chain works from principal to registrar to class adviser', function () {
    $campus = Tenant::factory()->create(['name' => 'Kidapawan NHS']);

    $principal = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-P1']);
    $principal->assignRole(UserRole::Principal->value);

    // 1. Principal creates the School Registrar
    $this->actingAs($principal)
        ->post(route('users.store'), [
            'name' => 'Elena Registrar',
            'email' => 'registrar@kidapawan.edu.ph',
            'role' => UserRole::Registrar->value,
            'employee_id' => 'EMP-REG-01',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasNoErrors();

    $registrar = User::query()->where('email', 'registrar@kidapawan.edu.ph')->firstOrFail();
    expect($registrar->isRegistrar())->toBeTrue();
    expect($registrar->tenant_id)->toBe($campus->id);

    // 2. Registrar visits dashboard, creates Grade Level, creates Class Adviser, and creates Section with Adviser
    $this->actingAs($registrar)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', UserRole::Registrar->value),
        );

    $this->actingAs($registrar)
        ->post(route('grade-levels.store'), [
            'name' => '1st Year BSIT',
            'school_level' => SchoolLevel::College->value,
            'sort_order' => 13,
        ])
        ->assertSessionHasNoErrors();

    $gradeLevel = GradeLevel::query()
        ->where('tenant_id', $campus->id)
        ->where('name', '1st Year BSIT')
        ->firstOrFail();

    $this->actingAs($registrar)
        ->post(route('users.store'), [
            'name' => 'Prof. Marco Adviser',
            'email' => 'marco.adviser@kidapawan.edu.ph',
            'role' => UserRole::Adviser->value,
            'employee_id' => 'EMP-ADV-01',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasNoErrors();

    $adviser = User::query()->where('email', 'marco.adviser@kidapawan.edu.ph')->firstOrFail();
    expect($adviser->isAdviser())->toBeTrue();

    $this->actingAs($registrar)
        ->post(route('sections.store'), [
            'grade_level_id' => $gradeLevel->id,
            'adviser_id' => $adviser->id,
            'name' => 'BSIT-1A',
        ])
        ->assertSessionHasNoErrors();

    $section = Section::query()
        ->where('grade_level_id', $gradeLevel->id)
        ->where('name', 'BSIT-1A')
        ->firstOrFail();
    expect($section->adviser_id)->toBe($adviser->id);
});

test('school registrar cannot manage admin, principal, counselor, or other registrar accounts and has zero clinical access', function () {
    $campus = Tenant::factory()->create();

    $registrar = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-R1']);
    $registrar->assignRole(UserRole::Registrar->value);

    $principal = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-P1']);
    $principal->assignRole(UserRole::Principal->value);

    $counselor = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-C1']);
    $counselor->assignRole(UserRole::Counselor->value);

    // Registrar cannot create restricted staff roles
    foreach ([UserRole::Admin, UserRole::Principal, UserRole::Registrar, UserRole::Counselor] as $restrictedRole) {
        $this->actingAs($registrar)
            ->post(route('users.store'), [
                'name' => 'Blocked Account',
                'email' => "{$restrictedRole->value}@blocked.edu.ph",
                'role' => $restrictedRole->value,
                'employee_id' => 'EMP-BLK',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('role');
    }

    // Registrar cannot update or delete a principal or counselor
    $this->actingAs($registrar)
        ->put(route('users.update', $counselor), [
            'name' => 'Hijacked Counselor',
            'email' => $counselor->email,
            'role' => UserRole::Adviser->value,
            'employee_id' => 'EMP-C1',
        ])
        ->assertForbidden();

    $this->actingAs($registrar)
        ->delete(route('users.destroy', $principal))
        ->assertForbidden();

    // RA 12080 strict boundary: Registrar cannot access clinical triage, cases, severe alerts, or analytics
    $this->actingAs($registrar)->get(route('triage.index'))->assertForbidden();
    $this->actingAs($registrar)->get(route('cases.index'))->assertForbidden();
    $this->actingAs($registrar)->get(route('alerts.index'))->assertForbidden();
    $this->actingAs($registrar)->get(route('analytics.index'))->assertForbidden();
});

test('class adviser enrolls learners strictly into their assigned section and learners stay in the class when the adviser changes', function () {
    $campus = Tenant::factory()->create();

    $registrar = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-R1']);
    $registrar->assignRole(UserRole::Registrar->value);

    $oldAdviser = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-A1']);
    $oldAdviser->assignRole(UserRole::Adviser->value);

    $newAdviser = User::factory()->forTenant($campus)->create(['employee_id' => 'EMP-A2']);
    $newAdviser->assignRole(UserRole::Adviser->value);

    $grade = GradeLevel::factory()->forTenant($campus)->create([
        'name' => 'Grade 10',
        'school_level' => SchoolLevel::JuniorHigh->value,
    ]);

    $narraSection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $oldAdviser->id,
    ]);

    $otherSection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Molave',
        'adviser_id' => $newAdviser->id,
    ]);

    // Old adviser cannot enroll a student into a section they do not advise
    $this->actingAs($oldAdviser)
        ->post(route('learner-records.students.store'), [
            'name' => 'Wrong Section Student',
            'email' => 'wrong.section@student.edu.ph',
            'student_id_number' => '2026-99001',
            'section_id' => $otherSection->id,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors('section_id');

    // Old adviser enrolls a student into their assigned Narra section
    $this->actingAs($oldAdviser)
        ->post(route('learner-records.students.store'), [
            'name' => 'Juan Persistent',
            'email' => 'juan.persistent@student.edu.ph',
            'student_id_number' => '2026-10001',
            'section_id' => $narraSection->id,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasNoErrors();

    $learner = User::query()->where('email', 'juan.persistent@student.edu.ph')->firstOrFail();
    expect($learner->isStudent())->toBeTrue();
    expect($learner->tenant_id)->toBe($campus->id);
    expect($learner->grade_level_id)->toBe($grade->id);
    expect($learner->section_id)->toBe($narraSection->id);
    expect($learner->grade_level)->toBe('Grade 10');
    expect($learner->section)->toBe('Narra');

    // Duplicate campus student ID is rejected so advisers cannot recreate an existing transferee
    $this->actingAs($oldAdviser)
        ->post(route('learner-records.students.store'), [
            'name' => 'Duplicate ID Student',
            'email' => 'duplicate.id@student.edu.ph',
            'student_id_number' => '2026-10001',
            'section_id' => $narraSection->id,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors('student_id_number');

    // School policy changes the adviser of Grade 10 - Narra from oldAdviser to newAdviser
    $this->actingAs($registrar)
        ->put(route('sections.update', $narraSection), [
            'name' => 'Narra',
            'adviser_id' => $newAdviser->id,
        ])
        ->assertSessionHasNoErrors();

    // Student stays permanently in Grade 10 - Narra
    $learner->refresh();
    expect($learner->section_id)->toBe($narraSection->id);
    expect($learner->grade_level_id)->toBe($grade->id);

    // New adviser immediately sees the student in Learner Records and can open their profile
    $this->actingAs($newAdviser)
        ->get(route('learner-records.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('records/Index')
            ->where('learners.data.0.id', $learner->id)
            ->where('learners.data.0.section', 'Narra'),
        );

    $this->actingAs($newAdviser)
        ->get(route('learner-records.show', $learner))
        ->assertOk();

    // Previous adviser loses access to Narra's student once reassigned
    $this->actingAs($oldAdviser)
        ->get(route('learner-records.show', $learner))
        ->assertNotFound();
});
