<?php

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
    $this->seed(RoleAndPermissionSeeder::class);
});

test('registration screen renders without exposing a public campus directory', function () {
    Tenant::factory()->create(['is_active' => true]);

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->missing('campuses')
            ->where('initialCode', ''),
        );
});

test('campus lookup resolves only the single matching active campus enrollment code', function () {
    $campusA = Tenant::factory()->create([
        'name' => 'Osias High School',
        'code' => 'OSH',
        'enrollment_code' => 'OSH-ABC123',
        'is_active' => true,
        'allow_student_registration' => true,
    ]);
    $pausedCampus = Tenant::factory()->create([
        'enrollment_code' => 'PAUSED-111',
        'is_active' => true,
        'allow_student_registration' => false,
    ]);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['name' => 'Grade 7']);
    Section::factory()->forGradeLevel($gradeA)->create(['name' => 'Waling Waling']);

    $this->getJson(route('register.campus-lookup', ['code' => 'osh-abc123']))
        ->assertOk()
        ->assertJsonPath('campus.id', $campusA->id)
        ->assertJsonPath('campus.name', 'Osias High School')
        ->assertJsonCount(1, 'gradeLevels')
        ->assertJsonCount(1, 'gradeLevels.0.sections');

    $this->getJson(route('register.campus-lookup', ['code' => $pausedCampus->enrollment_code]))
        ->assertNotFound();

    $this->getJson(route('register.campus-lookup', ['code' => 'INVALID-CODE']))
        ->assertNotFound();
});

test('students self-register via campus enrollment code as pending approval and cannot access dashboard until approved', function () {
    $campus = Tenant::factory()->create([
        'enrollment_code' => 'OSH-999AAA',
        'is_active' => true,
        'allow_student_registration' => true,
    ]);
    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'Narra']);

    $registrar = User::factory()->forTenant($campus)->create();
    $registrar->assignRole(UserRole::Registrar->value);

    $response = $this->post(route('register.store'), [
        'enrollment_code' => 'osh-999aaa',
        'student_id_number' => '2026-10001',
        'name' => 'Maria Learner',
        'email' => 'maria.learner@example.com',
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'role' => UserRole::Admin->value,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'maria.learner@example.com')->firstOrFail();

    expect($user->tenant_id)->toBe($campus->id);
    expect($user->is_approved)->toBeFalse();
    expect($user->hasRole(UserRole::Student->value))->toBeTrue();
    expect($user->hasRole(UserRole::Admin->value))->toBeFalse();
    expect($user->roles)->toHaveCount(1);

    // Pending student is redirected to /pending-approval instead of /dashboard
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('pending-approval'));

    $this->actingAs($user)
        ->get(route('pending-approval'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/PendingApproval')
            ->where('learner.name', 'Maria Learner'),
        );

    // Registrar approves the pending learner
    $this->actingAs($registrar)
        ->from(route('users.index'))
        ->post(route('users.approve', $user))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->is_approved)->toBeTrue();
    expect($user->approved_by)->toBe($registrar->id);

    $approvalLog = AuditLog::query()
        ->where('action', AuditAction::Updated->value)
        ->where('auditable_id', (string) $user->id)
        ->where('description', 'like', 'Approved self-registered learner%')
        ->first();

    expect($approvalLog)->not->toBeNull();

    // Now approved, the student can access the dashboard
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('student registration rejects invalid campus enrollment codes and mismatched sections', function () {
    $campusA = Tenant::factory()->create(['enrollment_code' => 'CAMPUSA-111']);
    $campusB = Tenant::factory()->create(['enrollment_code' => 'CAMPUSB-222']);

    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 10']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'Molave']);

    // Invalid code is rejected
    $this->from(route('register'))
        ->post(route('register.store'), [
            'enrollment_code' => 'WRONG-CODE',
            'student_id_number' => '2026-20001',
            'name' => 'Wrong Campus',
            'email' => 'wrong@example.com',
            'grade_level_id' => $gradeB->id,
            'section_id' => $sectionB->id,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors('enrollment_code');

    // Valid code for Campus A with a grade/section belonging to Campus B is rejected
    $this->from(route('register'))
        ->post(route('register.store'), [
            'enrollment_code' => $campusA->enrollment_code,
            'student_id_number' => '2026-20002',
            'name' => 'Cross Campus Student',
            'email' => 'cross@example.com',
            'grade_level_id' => $gradeB->id,
            'section_id' => $sectionB->id,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors(['grade_level_id', 'section_id']);

    $this->assertGuest();
});

test('registrar can regenerate enrollment code and toggle student registration for their campus', function () {
    $campus = Tenant::factory()->create([
        'code' => 'OSH',
        'enrollment_code' => 'OSH-OLD123',
        'allow_student_registration' => true,
    ]);
    $registrar = User::factory()->forTenant($campus)->create();
    $registrar->assignRole(UserRole::Registrar->value);

    $this->actingAs($registrar)
        ->from(route('users.index'))
        ->post(route('tenants.enrollment-code.regenerate', $campus))
        ->assertSessionHasNoErrors();

    $campus->refresh();
    expect($campus->enrollment_code)->not->toBe('OSH-OLD123');
    expect($campus->enrollment_code)->toStartWith('OSH-');

    $this->actingAs($registrar)
        ->from(route('users.index'))
        ->patch(route('tenants.student-registration.toggle', $campus))
        ->assertSessionHasNoErrors();

    $campus->refresh();
    expect($campus->allow_student_registration)->toBeFalse();
});
