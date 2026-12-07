<?php

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('admin can list, create, update, and delete campus users across tenants', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campusA = Tenant::factory()->create(['name' => 'North Campus']);
    $campusB = Tenant::factory()->create(['name' => 'South Campus']);

    $createResponse = $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Elena Cruz',
            'email' => 'Elena.Cruz@North.edu',
            'role' => UserRole::Principal->value,
            'tenant_id' => $campusA->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $createResponse->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $createdPrincipal = User::query()->where('email', 'elena.cruz@north.edu')->first();
    expect($createdPrincipal)->not->toBeNull();
    expect($createdPrincipal->tenant_id)->toBe($campusA->id);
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
            'grade_level' => 'Grade 11 - STEM',
            'password' => '',
            'password_confirmation' => '',
        ]);

    $updateResponse->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $createdPrincipal->refresh();
    expect($createdPrincipal->name)->toBe('Elena Cruz-Reyes');
    expect($createdPrincipal->tenant_id)->toBe($campusB->id);
    expect($createdPrincipal->student_id_number)->toBe('2026-0091');
    expect($createdPrincipal->grade_level)->toBe('Grade 11 - STEM');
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
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertSessionHasErrors('tenant_id');
    expect(User::query()->where('email', 'nocampus@school.edu')->exists())->toBeFalse();
});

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
            'grade_level' => 'Grade 10 - Narra',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $student = User::query()->where('email', 'student.a@campus.edu')->first();
    expect($student)->not->toBeNull();
    expect($student->tenant_id)->toBe($campusA->id);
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
        ])
        ->assertForbidden();

    $this->actingAs($principalOne)
        ->delete(route('users.destroy', $principalTwo))
        ->assertForbidden();

    $this->assertModelExists($principalTwo);
});

test('counselors and students cannot access user management', function (string $role) {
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
    'student' => UserRole::Student->value,
]);
