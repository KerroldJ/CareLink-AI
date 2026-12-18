<?php

use App\Enums\UserRole;
use App\Http\Controllers\ImpersonationController;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('admin can impersonate a campus principal and leave impersonation', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $startResponse = $this->actingAs($admin)->post(route('impersonation.store', $principal));

    $startResponse->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($principal);
    $startResponse->assertSessionHas(ImpersonationController::SESSION_KEY, $admin->id);

    $dashboardResponse = $this->get(route('dashboard'));

    $dashboardResponse->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.id', $principal->id)
        ->where('impersonation.isImpersonating', true)
        ->where('impersonation.impersonator.id', $admin->id)
        ->where('impersonation.impersonator.name', $admin->name)
        ->where('tenancy.currentTenant.id', $campus->id),
    );

    $leaveResponse = $this->delete(route('impersonation.destroy'));

    $leaveResponse->assertRedirect(route('users.index'));
    $this->assertAuthenticatedAs($admin);
    $leaveResponse->assertSessionMissing(ImpersonationController::SESSION_KEY);
});

test('admin can leave impersonation even when the impersonated user is unverified', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();
    $unverifiedPrincipal = User::factory()->unverified()->forTenant($campus)->create();
    $unverifiedPrincipal->assignRole(UserRole::Principal->value);

    $this->actingAs($admin)
        ->post(route('impersonation.store', $unverifiedPrincipal))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($unverifiedPrincipal);

    $this->delete(route('impersonation.destroy'))
        ->assertRedirect(route('users.index'));

    $this->assertAuthenticatedAs($admin);
});

test('guests cannot start or stop impersonation', function () {
    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $this->post(route('impersonation.store', $principal))
        ->assertRedirect(route('login'));

    $this->delete(route('impersonation.destroy'))
        ->assertRedirect(route('login'));
});

test('non-admin users cannot impersonate another user', function () {
    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $this->actingAs($principal)
        ->post(route('impersonation.store', $counselor))
        ->assertForbidden();

    $this->assertAuthenticatedAs($principal);
});

test('admin cannot impersonate themselves or another admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole(UserRole::Admin->value);

    $this->actingAs($admin)
        ->post(route('impersonation.store', $admin))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('impersonation.store', $otherAdmin))
        ->assertForbidden();

    $this->assertAuthenticatedAs($admin);
});

test('impersonating user cannot start nested impersonation', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $counselor = User::factory()->forTenant($campus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $this->actingAs($admin)
        ->post(route('impersonation.store', $principal))
        ->assertRedirect(route('dashboard'));

    $this->post(route('impersonation.store', $counselor))
        ->assertForbidden();

    $this->assertAuthenticatedAs($principal);
});

test('leaving impersonation without an active impersonation session is forbidden', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $this->actingAs($admin)
        ->delete(route('impersonation.destroy'))
        ->assertForbidden();
});
