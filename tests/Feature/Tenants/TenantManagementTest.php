<?php

use App\Enums\UserRole;
use App\Http\Middleware\ResolveCurrentTenant;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('admin can view school campuses with member counts and filters', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $northCampus = Tenant::factory()->create([
        'name' => 'North High Campus',
        'code' => 'CL-NORTH',
        'is_active' => true,
    ]);
    $southCampus = Tenant::factory()->inactive()->create([
        'name' => 'South Science Campus',
        'code' => 'CL-SOUTH',
    ]);

    $principal = User::factory()->forTenant($northCampus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $student = User::factory()->forTenant($northCampus)->create();
    $student->assignRole(UserRole::Student->value);

    $response = $this->actingAs($admin)->get(route('tenants.index', [
        'search' => 'North',
        'status' => 'active',
    ]));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('tenants/Index')
        ->has('tenants.data', 1)
        ->where('tenants.data.0.id', $northCampus->id)
        ->where('tenants.data.0.principals_count', 1)
        ->where('tenants.data.0.principals.0.name', $principal->name)
        ->where('tenants.data.0.students_count', 1)
        ->where('stats.total', 2)
        ->where('stats.active', 1)
        ->where('stats.principals', 1)
        ->where('stats.students', 1),
    );
});

test('admin can create, update, and delete an empty school campus', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $createResponse = $this->actingAs($admin)->post(route('tenants.store'), [
        'name' => 'East Valley Campus',
        'code' => 'cl-east',
        'slug' => '',
        'address' => '123 Guidance Ave',
        'contact_email' => 'Guidance@East.edu',
        'contact_phone' => '0917-555-0100',
        'is_active' => true,
    ]);

    $createResponse->assertSessionHasNoErrors()->assertRedirect(route('tenants.index'));

    $tenant = Tenant::query()->where('code', 'CL-EAST')->first();
    expect($tenant)->not->toBeNull();
    expect($tenant->slug)->toBe('east-valley-campus');
    expect($tenant->contact_email)->toBe('guidance@east.edu');
    expect($tenant->is_active)->toBeTrue();

    $updateResponse = $this->actingAs($admin)
        ->from(route('tenants.index'))
        ->put(route('tenants.update', $tenant), [
            'name' => 'East Valley Senior Campus',
            'code' => 'CL-EAST-2',
            'slug' => 'east-valley-senior',
            'address' => '456 Wellness Blvd',
            'contact_email' => 'office@east.edu',
            'contact_phone' => '0917-555-0199',
            'is_active' => false,
        ]);

    $updateResponse->assertSessionHasNoErrors()->assertRedirect(route('tenants.index'));

    $tenant->refresh();
    expect($tenant->name)->toBe('East Valley Senior Campus');
    expect($tenant->code)->toBe('CL-EAST-2');
    expect($tenant->is_active)->toBeFalse();

    $deleteResponse = $this->actingAs($admin)
        ->from(route('tenants.index'))
        ->delete(route('tenants.destroy', $tenant));

    $deleteResponse->assertSessionHasNoErrors()->assertRedirect(route('tenants.index'));
    $this->assertModelMissing($tenant);
});

test('admin cannot delete a school campus that still has assigned users', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();
    $student = User::factory()->forTenant($campus)->create();
    $student->assignRole(UserRole::Student->value);

    $response = $this->actingAs($admin)
        ->from(route('tenants.index'))
        ->delete(route('tenants.destroy', $campus));

    $response->assertSessionHasErrors('tenant')->assertRedirect(route('tenants.index'));
    $this->assertModelExists($campus);
});

test('creating a school campus auto-generates a unique campus code when omitted', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $this->actingAs($admin)->post(route('tenants.store'), [
        'name' => 'CareLink North High Campus',
        'code' => '',
        'slug' => '',
        'is_active' => true,
    ])->assertSessionHasNoErrors()->assertRedirect(route('tenants.index'));

    $this->actingAs($admin)->post(route('tenants.store'), [
        'name' => 'North Annex Campus',
        'code' => '',
        'slug' => '',
        'is_active' => true,
    ])->assertSessionHasNoErrors()->assertRedirect(route('tenants.index'));

    $first = Tenant::query()->where('name', 'CareLink North High Campus')->first();
    $second = Tenant::query()->where('name', 'North Annex Campus')->first();

    expect($first?->code)->toBe('CL-NORTH');
    expect($second?->code)->toBe('CL-NORTH-2');
});

test('creating a school campus validates required and unique fields', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    Tenant::factory()->create([
        'code' => 'CL-DUP',
        'slug' => 'duplicate-campus',
    ]);

    $response = $this->actingAs($admin)
        ->from(route('tenants.index'))
        ->post(route('tenants.store'), [
            'name' => '',
            'code' => 'cl-dup',
            'slug' => 'duplicate-campus',
        ]);

    $response->assertSessionHasErrors(['name', 'code', 'slug']);
});

test('non-admin roles cannot access school campus management', function (string $role) {
    $campus = Tenant::factory()->create();
    $user = User::factory()->forTenant($campus)->create();
    $user->assignRole($role);

    $this->actingAs($user)->get(route('tenants.index'))->assertForbidden();

    $this->actingAs($user)->post(route('tenants.store'), [
        'name' => 'Unauthorized Campus',
        'code' => 'CL-NOPE',
    ])->assertForbidden();

    $this->actingAs($user)->put(route('tenants.update', $campus), [
        'name' => 'Changed',
        'code' => $campus->code,
        'slug' => $campus->slug,
        'is_active' => true,
    ])->assertForbidden();

    $this->actingAs($user)->delete(route('tenants.destroy', $campus))->assertForbidden();
})->with([
    'principal' => UserRole::Principal->value,
    'counselor' => UserRole::Counselor->value,
    'student' => UserRole::Student->value,
]);

test('admin can switch active campus context and reset to all campuses', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();

    $switchResponse = $this->actingAs($admin)
        ->from(route('dashboard'))
        ->put(route('active-tenant.update'), [
            'tenant_id' => $campus->id,
        ]);

    $switchResponse
        ->assertSessionHas(ResolveCurrentTenant::SESSION_KEY, $campus->id)
        ->assertRedirect(route('dashboard'));

    $resetResponse = $this->actingAs($admin)
        ->from(route('dashboard'))
        ->put(route('active-tenant.update'), [
            'tenant_id' => null,
        ]);

    $resetResponse
        ->assertSessionMissing(ResolveCurrentTenant::SESSION_KEY)
        ->assertRedirect(route('dashboard'));
});

test('non-admin users cannot switch active campus context', function () {
    $campusA = Tenant::factory()->create();
    $campusB = Tenant::factory()->create();

    $principal = User::factory()->forTenant($campusA)->create();
    $principal->assignRole(UserRole::Principal->value);

    $this->actingAs($principal)
        ->put(route('active-tenant.update'), [
            'tenant_id' => $campusB->id,
        ])
        ->assertForbidden();
});
