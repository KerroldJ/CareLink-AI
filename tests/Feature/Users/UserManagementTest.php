<?php

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('admin can list, create, update, and delete campus users across tenants', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campusA = Tenant::factory()->create(['name' => 'North Campus']);
    $campusB = Tenant::factory()->create(['name' => 'South Campus']);
    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 11']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'STEM-A']);

    $createResponse = $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Elena Cruz',
            'email' => 'Elena.Cruz@North.edu',
            'role' => UserRole::Principal->value,
            'tenant_id' => $campusA->id,
            'employee_id' => 'EMP-2026-001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $createResponse->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $createdPrincipal = User::query()->where('email', 'elena.cruz@north.edu')->first();
    expect($createdPrincipal)->not->toBeNull();
    expect($createdPrincipal->tenant_id)->toBe($campusA->id);
    expect($createdPrincipal->employee_id)->toBe('EMP-2026-001');
    expect($createdPrincipal->hasVerifiedEmail())->toBeTrue();
    expect($createdPrincipal->hasRole(UserRole::Principal->value))->toBeTrue();

    $updateResponse = $this->actingAs($admin)
        ->from(route('users.index'))
        ->put(route('users.update', $createdPrincipal), [
            'name' => 'Elena Cruz-Reyes',
            'email' => 'elena.cruz@north.edu',
            'role' => UserRole::Student->value,
            'tenant_id' => $campusB->id,
            'student_id_number' => '2026-0091',
            'grade_level_id' => $gradeB->id,
            'section_id' => $sectionB->id,
            'password' => '',
            'password_confirmation' => '',
        ]);

    $updateResponse->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $createdPrincipal->refresh();
    expect($createdPrincipal->name)->toBe('Elena Cruz-Reyes');
    expect($createdPrincipal->tenant_id)->toBe($campusB->id);
    expect($createdPrincipal->employee_id)->toBeNull();
    expect($createdPrincipal->student_id_number)->toBe('2026-0091');
    expect($createdPrincipal->grade_level_id)->toBe($gradeB->id);
    expect($createdPrincipal->section_id)->toBe($sectionB->id);
    expect($createdPrincipal->grade_level)->toBe('Grade 11');
    expect($createdPrincipal->section)->toBe('STEM-A');
    expect($createdPrincipal->hasRole(UserRole::Student->value))->toBeTrue();

    $deleteResponse = $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $createdPrincipal));

    $deleteResponse->assertSessionHasNoErrors()->assertRedirect(route('users.index'));
    $this->assertModelMissing($createdPrincipal);
});

test('admin creating a campus-scoped user requires a school campus', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $response = $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'No Campus Student',
            'email' => 'nocampus@school.edu',
            'role' => UserRole::Student->value,
            'tenant_id' => null,
            'student_id_number' => '2026-0001',
            'grade_level_id' => null,
            'section_id' => null,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertSessionHasErrors('tenant_id');
    expect(User::query()->where('email', 'nocampus@school.edu')->exists())->toBeFalse();
});

test('creating a student requires student id, valid campus grade, and matching section', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();
    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 10']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'Rizal']);

    $missingResponse = $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Missing Info Student',
            'email' => 'missing.student@school.edu',
            'role' => UserRole::Student->value,
            'tenant_id' => $campusA->id,
            'student_id_number' => '',
            'grade_level_id' => '',
            'section_id' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $missingResponse->assertSessionHasErrors(['student_id_number', 'grade_level_id', 'section_id']);

    // Cross-campus grade and section must be rejected
    $crossCampusResponse = $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Wrong Campus Grade Student',
            'email' => 'wrong.campus@school.edu',
            'role' => UserRole::Student->value,
            'tenant_id' => $campusA->id,
            'student_id_number' => '2026-7777',
            'grade_level_id' => $gradeB->id,
            'section_id' => $sectionB->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $crossCampusResponse->assertSessionHasErrors(['grade_level_id', 'section_id']);
    expect(User::query()->where('email', 'wrong.campus@school.edu')->exists())->toBeFalse();
});

test('creating a principal or guidance counselor requires an employee id', function (string $role) {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);
    $campus = Tenant::factory()->create();

    $response = $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Missing Employee ID Staff',
            'email' => "missing.{$role}@school.edu",
            'role' => $role,
            'tenant_id' => $campus->id,
            'employee_id' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertSessionHasErrors('employee_id');
    expect(User::query()->where('email', "missing.{$role}@school.edu")->exists())->toBeFalse();
})->with([
    'principal' => UserRole::Principal->value,
    'counselor' => UserRole::Counselor->value,
]);

test('admin cannot delete their own account from user management', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $this->actingAs($admin)
        ->delete(route('users.destroy', $admin))
        ->assertForbidden();

    $this->assertModelExists($admin);
});

test('principal only sees users belonging to their own school campus', function () {
    $campusA = Tenant::factory()->create(['name' => 'Campus Alpha']);
    $campusB = Tenant::factory()->create(['name' => 'Campus Beta']);

    $principalA = User::factory()->forTenant($campusA)->create(['name' => 'Alpha Principal']);
    $principalA->assignRole(UserRole::Principal->value);

    $studentA = User::factory()->forTenant($campusA)->create(['name' => 'Alpha Student']);
    $studentA->assignRole(UserRole::Student->value);

    $studentB = User::factory()->forTenant($campusB)->create(['name' => 'Beta Student']);
    $studentB->assignRole(UserRole::Student->value);

    $response = $this->actingAs($principalA)->get(route('users.index', [
        'tenant_id' => $campusB->id,
    ]));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('users/Index')
        ->where('canSelectCampus', false)
        ->has('users.data', 2)
        ->where('stats.total', 2)
        ->where('stats.students', 1),
    );
});

test('principal creates students locked to their own campus even if another tenant_id is submitted', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();
    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['name' => 'Grade 10']);
    $sectionA = Section::factory()->forGradeLevel($gradeA)->create(['name' => 'Narra']);

    $principalA = User::factory()->forTenant($campusA)->create();
    $principalA->assignRole(UserRole::Principal->value);

    $response = $this->actingAs($principalA)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Campus A Student',
            'email' => 'student.a@campus.edu',
            'role' => UserRole::Student->value,
            'tenant_id' => $campusB->id,
            'student_id_number' => '2026-1001',
            'grade_level_id' => $gradeA->id,
            'section_id' => $sectionA->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $student = User::query()->where('email', 'student.a@campus.edu')->first();
    expect($student)->not->toBeNull();
    expect($student->tenant_id)->toBe($campusA->id);
    expect($student->grade_level_id)->toBe($gradeA->id);
    expect($student->section_id)->toBe($sectionA->id);
    expect($student->grade_level)->toBe('Grade 10');
    expect($student->section)->toBe('Narra');
    expect($student->hasRole(UserRole::Student->value))->toBeTrue();
});

test('principal cannot assign admin or principal roles', function (string $disallowedRole) {
    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $response = $this->actingAs($principal)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Attempted Elevation',
            'email' => 'elevated@campus.edu',
            'role' => $disallowedRole,
            'tenant_id' => $campus->id,
            'employee_id' => 'EMP-999',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertSessionHasErrors('role');
    expect(User::query()->where('email', 'elevated@campus.edu')->exists())->toBeFalse();
})->with([
    'admin' => UserRole::Admin->value,
    'principal' => UserRole::Principal->value,
]);

test('principal receives 404 when attempting to update or delete a user from another campus', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $principalA = User::factory()->forTenant($campusA)->create();
    $principalA->assignRole(UserRole::Principal->value);

    $studentB = User::factory()->forTenant($campusB)->create();
    $studentB->assignRole(UserRole::Student->value);

    $this->actingAs($principalA)
        ->put(route('users.update', $studentB), [
            'name' => 'Cross Tenant Tamper',
            'email' => $studentB->email,
            'role' => UserRole::Student->value,
            'tenant_id' => $campusA->id,
        ])
        ->assertNotFound();

    $this->actingAs($principalA)
        ->delete(route('users.destroy', $studentB))
        ->assertNotFound();

    $this->assertModelExists($studentB);
});

test('principal cannot update or delete another principal in their own campus', function () {
    $campus = Tenant::factory()->create();

    $principalOne = User::factory()->forTenant($campus)->create();
    $principalOne->assignRole(UserRole::Principal->value);

    $principalTwo = User::factory()->forTenant($campus)->create();
    $principalTwo->assignRole(UserRole::Principal->value);

    $this->actingAs($principalOne)
        ->put(route('users.update', $principalTwo), [
            'name' => 'Demoted Principal',
            'email' => $principalTwo->email,
            'role' => UserRole::Counselor->value,
            'employee_id' => 'EMP-002',
        ])
        ->assertForbidden();

    $this->actingAs($principalOne)
        ->delete(route('users.destroy', $principalTwo))
        ->assertForbidden();

    $this->assertModelExists($principalTwo);
});

test('principal can create a class adviser with an employee id in their campus', function () {
    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $this->actingAs($principal)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Adviser Missing ID',
            'email' => 'adviser.missing@campus.edu',
            'role' => UserRole::Adviser->value,
            'tenant_id' => $campus->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertSessionHasErrors('employee_id');

    $this->actingAs($principal)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Maria Adviser',
            'email' => 'adviser.maria@campus.edu',
            'role' => UserRole::Adviser->value,
            'tenant_id' => $campus->id,
            'employee_id' => 'EMP-ADV-001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertSessionHasNoErrors();

    $adviser = User::query()->where('email', 'adviser.maria@campus.edu')->first();
    expect($adviser)->not->toBeNull();
    expect($adviser->tenant_id)->toBe($campus->id);
    expect($adviser->employee_id)->toBe('EMP-ADV-001');
    expect($adviser->hasRole(UserRole::Adviser->value))->toBeTrue();
});

test('counselors, advisers, and students cannot access user management', function (string $role) {
    $campus = Tenant::factory()->create();
    $actor = User::factory()->forTenant($campus)->create();
    $actor->assignRole($role);

    $otherStudent = User::factory()->forTenant($campus)->create();
    $otherStudent->assignRole(UserRole::Student->value);

    $this->actingAs($actor)->get(route('users.index'))->assertForbidden();

    $this->actingAs($actor)->post(route('users.store'), [
        'name' => 'Denied',
        'email' => 'denied@campus.edu',
        'role' => UserRole::Student->value,
        'tenant_id' => $campus->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertForbidden();

    $this->actingAs($actor)->delete(route('users.destroy', $otherStudent))->assertForbidden();
})->with([
    'counselor' => UserRole::Counselor->value,
    'adviser' => UserRole::Adviser->value,
    'student' => UserRole::Student->value,
]);

test('creating, updating, and deleting a user records audit log entries', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create(['name' => 'Osias High School']);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'New Principal',
            'email' => 'new.principal@osias.edu',
            'role' => UserRole::Principal->value,
            'tenant_id' => $campus->id,
            'employee_id' => 'EMP-OSIAS-001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertSessionHasNoErrors();

    $createdUser = User::query()->where('email', 'new.principal@osias.edu')->firstOrFail();

    $createLog = AuditLog::query()
        ->where('action', AuditAction::Created->value)
        ->where('auditable_id', (string) $createdUser->id)
        ->first();

    expect($createLog)->not->toBeNull();
    expect($createLog->user_id)->toBe($admin->id);
    expect($createLog->tenant_id)->toBe($campus->id);
    expect($createLog->description)->toContain('New Principal');

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->put(route('users.update', $createdUser), [
            'name' => 'Updated Principal',
            'email' => 'new.principal@osias.edu',
            'role' => UserRole::Principal->value,
            'tenant_id' => $campus->id,
            'employee_id' => 'EMP-OSIAS-001',
        ])
        ->assertSessionHasNoErrors();

    $updateLog = AuditLog::query()
        ->where('action', AuditAction::Updated->value)
        ->where('auditable_id', (string) $createdUser->id)
        ->first();

    expect($updateLog)->not->toBeNull();
    expect($updateLog->description)->toContain('Updated Principal');

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $createdUser))
        ->assertSessionHasNoErrors();

    $deleteLog = AuditLog::query()
        ->where('action', AuditAction::Deleted->value)
        ->where('auditable_id', (string) $createdUser->id)
        ->first();

    expect($deleteLog)->not->toBeNull();
    expect($deleteLog->description)->toContain('Updated Principal');
});

test('duplicate employee id within the same campus is rejected on create and update', function () {
    $campus = Tenant::factory()->create();

    $principal = User::factory()->forTenant($campus)->create([
        'employee_id' => '1234567',
    ]);
    $principal->assignRole(UserRole::Principal->value);

    $existingRegistrar = User::factory()->forTenant($campus)->create([
        'employee_id' => '7654321',
    ]);
    $existingRegistrar->assignRole(UserRole::Registrar->value);

    // Creating a user with a duplicate employee ID in the same campus fails
    $this->actingAs($principal)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Duplicate Staff',
            'email' => 'dup.staff@campus.edu',
            'role' => UserRole::Registrar->value,
            'tenant_id' => $campus->id,
            'employee_id' => '1234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertSessionHasErrors('employee_id');

    // Updating another user to a duplicate employee ID in the same campus fails
    $this->actingAs($principal)
        ->from(route('users.index'))
        ->put(route('users.update', $existingRegistrar), [
            'name' => $existingRegistrar->name,
            'email' => $existingRegistrar->email,
            'role' => UserRole::Registrar->value,
            'tenant_id' => $campus->id,
            'employee_id' => '1234567',
        ])
        ->assertSessionHasErrors('employee_id');

    // Updating a user while keeping their own employee ID succeeds
    $this->actingAs($principal)
        ->from(route('users.index'))
        ->put(route('users.update', $existingRegistrar), [
            'name' => 'Marie Jose Updated',
            'email' => $existingRegistrar->email,
            'role' => UserRole::Registrar->value,
            'tenant_id' => $campus->id,
            'employee_id' => '7654321',
        ])
        ->assertSessionHasNoErrors();
});

test('authorized manager can reset a managed user password and it is audited', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $principalA = User::factory()->forTenant($campusA)->create();
    $principalA->assignRole(UserRole::Principal->value);

    $registrarA = User::factory()->forTenant($campusA)->create();
    $registrarA->assignRole(UserRole::Registrar->value);

    $registrarB = User::factory()->forTenant($campusB)->create();
    $registrarB->assignRole(UserRole::Registrar->value);

    // Cross-campus reset is blocked
    $this->actingAs($principalA)
        ->put(route('users.reset-password', $registrarB), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
        ->assertNotFound();

    // Same-campus reset succeeds and records an audit log entry
    $this->actingAs($principalA)
        ->from(route('users.index'))
        ->put(route('users.reset-password', $registrarA), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
        ->assertSessionHasNoErrors();

    $registrarA->refresh();
    expect(Hash::check('NewPassword123!', $registrarA->password))->toBeTrue();

    $auditLog = AuditLog::query()
        ->where('action', AuditAction::Updated->value)
        ->where('auditable_id', (string) $registrarA->id)
        ->where('description', 'like', 'Reset password%')
        ->first();

    expect($auditLog)->not->toBeNull();
    expect($auditLog->user_id)->toBe($principalA->id);
});
