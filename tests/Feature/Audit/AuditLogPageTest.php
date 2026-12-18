<?php

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('admin can view audit logs across campuses and filter by role, action, campus, and search', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $northCampus = Tenant::factory()->create(['name' => 'North High']);
    $southCampus = Tenant::factory()->create(['name' => 'South High']);

    $principal = User::factory()->forTenant($northCampus)->create(['name' => 'Principal North']);
    $principal->assignRole(UserRole::Principal->value);

    $counselor = User::factory()->forTenant($northCampus)->create(['name' => 'Guidance North']);
    $counselor->assignRole(UserRole::Counselor->value);

    $registrar = User::factory()->forTenant($southCampus)->create(['name' => 'Registrar South']);
    $registrar->assignRole(UserRole::Registrar->value);

    AuditLog::factory()->create([
        'tenant_id' => $northCampus->id,
        'user_id' => $principal->id,
        'action' => AuditAction::Created->value,
        'description' => 'Created section Grade 10 Rizal',
    ]);

    AuditLog::factory()->create([
        'tenant_id' => $northCampus->id,
        'user_id' => $counselor->id,
        'action' => AuditAction::Updated->value,
        'description' => 'Updated guidance case notes',
    ]);

    AuditLog::factory()->create([
        'tenant_id' => $southCampus->id,
        'user_id' => $registrar->id,
        'action' => AuditAction::Deleted->value,
        'description' => 'Removed duplicate learner record',
    ]);

    $this->actingAs($admin)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit-logs/Index')
            ->where('canFilterByCampus', true)
            ->has('logs.data', 3)
            ->where('stats.total', 3)
            ->where('stats.created', 1)
            ->where('stats.updated', 1)
            ->where('stats.deleted', 1),
        );

    $this->actingAs($admin)
        ->get(route('audit-logs.index', [
            'role' => UserRole::Counselor->value,
            'action' => AuditAction::Updated->value,
            'tenant_id' => $northCampus->id,
            'search' => 'guidance case',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit-logs/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.user.name', 'Guidance North')
            ->where('logs.data.0.action', AuditAction::Updated->value),
        );
});

test('principal, counselor, and registrar can view audit logs scoped strictly to their own campus', function (UserRole $role) {
    $ownCampus = Tenant::factory()->create(['name' => 'Own Campus']);
    $otherCampus = Tenant::factory()->create(['name' => 'Other Campus']);

    $actor = User::factory()->forTenant($ownCampus)->create();
    $actor->assignRole($role->value);

    $otherUser = User::factory()->forTenant($otherCampus)->create();
    $otherUser->assignRole(UserRole::Principal->value);

    AuditLog::factory()->create([
        'tenant_id' => $ownCampus->id,
        'user_id' => $actor->id,
        'action' => AuditAction::Created->value,
        'description' => 'Own campus event',
    ]);

    AuditLog::factory()->create([
        'tenant_id' => $otherCampus->id,
        'user_id' => $otherUser->id,
        'action' => AuditAction::Created->value,
        'description' => 'Other campus secret event',
    ]);

    $this->actingAs($actor)
        ->get(route('audit-logs.index', ['tenant_id' => $otherCampus->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit-logs/Index')
            ->where('canFilterByCampus', false)
            ->has('logs.data', 1)
            ->where('logs.data.0.description', 'Own campus event')
            ->where('stats.total', 1),
        );
})->with([
    'principal' => [UserRole::Principal],
    'guidance counselor' => [UserRole::Counselor],
    'school registrar' => [UserRole::Registrar],
]);

test('adviser and student cannot access audit logs', function (UserRole $role) {
    $campus = Tenant::factory()->create();
    $user = User::factory()->forTenant($campus)->create();
    $user->assignRole($role->value);

    $this->actingAs($user)
        ->get(route('audit-logs.index'))
        ->assertForbidden();
})->with([
    'adviser' => [UserRole::Adviser],
    'student' => [UserRole::Student],
]);

test('guests are redirected to login when visiting audit logs', function () {
    $this->get(route('audit-logs.index'))
        ->assertRedirect(route('login'));
});
