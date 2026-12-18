<?php

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('audit log resolves separate audit schema for postgresql and plain table for sqlite', function () {
    expect(AuditLog::qualifiedTableName('pgsql'))->toBe('audit.audit_logs');
    expect(AuditLog::qualifiedTableName('sqlite'))->toBe('audit_logs');
});

test('audit log service records created, updated diff, deleted, and viewed events', function () {
    $service = app(AuditLogService::class);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create([
        'name' => 'Alpha Campus',
        'code' => 'CL-ALPHA',
        'is_active' => true,
    ]);

    $createdLog = $service->logCreated($campus, actor: $admin);

    expect($createdLog->action)->toBe(AuditAction::Created->value);
    expect($createdLog->user_id)->toBe($admin->id);
    expect($createdLog->tenant_id)->toBe($campus->id);
    expect($createdLog->auditable_type)->toBe($campus->getMorphClass());
    expect($createdLog->auditable_id)->toBe((string) $campus->id);
    expect($createdLog->old_values)->toBeNull();
    expect($createdLog->new_values)->toMatchArray([
        'name' => 'Alpha Campus',
        'code' => 'CL-ALPHA',
    ]);

    $before = $campus->getAttributes();
    $campus->update(['name' => 'Alpha Integrated Campus']);

    $updatedLog = $service->logUpdated($campus, $before, actor: $admin);

    expect($updatedLog->action)->toBe(AuditAction::Updated->value);
    expect($updatedLog->old_values)->toBe(['name' => 'Alpha Campus']);
    expect($updatedLog->new_values)->toBe(['name' => 'Alpha Integrated Campus']);

    $viewedLog = $service->logViewed($campus, actor: $admin);

    expect($viewedLog->action)->toBe(AuditAction::Viewed->value);
    expect($viewedLog->old_values)->toBeNull();
    expect($viewedLog->new_values)->toBeNull();

    $snapshot = $campus->getAttributes();
    $campus->delete();

    $deletedLog = $service->logDeleted($campus, $snapshot, actor: $admin);

    expect($deletedLog->action)->toBe(AuditAction::Deleted->value);
    expect($deletedLog->old_values)->toMatchArray(['name' => 'Alpha Integrated Campus']);
    expect($deletedLog->new_values)->toBeNull();
});

test('audit log service redacts sensitive user attributes', function () {
    $service = app(AuditLogService::class);
    $campus = Tenant::factory()->create();

    $user = User::factory()->forTenant($campus)->create([
        'name' => 'Secret Test User',
    ]);

    $log = $service->logCreated($user, actor: $user);

    expect($log->new_values)
        ->toHaveKey('name', 'Secret Test User')
        ->not->toHaveKey('password')
        ->not->toHaveKey('remember_token')
        ->not->toHaveKey('two_factor_secret')
        ->not->toHaveKey('two_factor_recovery_codes');
});

test('tenant CRUD operations automatically write audit logs', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $this->actingAs($admin)->post(route('tenants.store'), [
        'name' => 'Audited Campus',
        'code' => 'CL-AUDIT',
        'slug' => 'audited-campus',
        'school_level' => 'integrated',
        'is_active' => true,
    ])->assertRedirect(route('tenants.index'));

    $tenant = Tenant::query()->where('code', 'CL-AUDIT')->firstOrFail();

    $this->actingAs($admin)->put(route('tenants.update', $tenant), [
        'name' => 'Audited Campus Updated',
        'code' => 'CL-AUDIT',
        'slug' => 'audited-campus',
        'school_level' => 'integrated',
        'is_active' => false,
    ])->assertRedirect();

    $this->actingAs($admin)->delete(route('tenants.destroy', $tenant))
        ->assertRedirect();

    $logs = AuditLog::query()
        ->forModel($tenant)
        ->orderBy('id')
        ->get();

    expect($logs->pluck('action')->all())->toBe([
        AuditAction::Created->value,
        AuditAction::Updated->value,
        AuditAction::Deleted->value,
    ]);

    expect($logs[1]->old_values)->toMatchArray([
        'name' => 'Audited Campus',
        'is_active' => true,
    ]);
    expect($logs[1]->new_values)->toMatchArray([
        'name' => 'Audited Campus Updated',
        'is_active' => false,
    ]);
});

test('impersonation logs start and stop events and captures impersonator_id on subsequent audit logs', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $campus = Tenant::factory()->create();
    $principal = User::factory()->forTenant($campus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $this->actingAs($admin)
        ->post(route('impersonation.store', $principal))
        ->assertRedirect(route('dashboard'));

    $startLog = AuditLog::query()
        ->withAction(AuditAction::ImpersonationStarted)
        ->first();

    expect($startLog)->not->toBeNull();
    expect($startLog->user_id)->toBe($admin->id);
    expect($startLog->auditable_id)->toBe((string) $principal->id);

    $inSessionLog = app(AuditLogService::class)->logViewed($campus);
    expect($inSessionLog->user_id)->toBe($principal->id);
    expect($inSessionLog->impersonator_id)->toBe($admin->id);

    $this->delete(route('impersonation.destroy'))
        ->assertRedirect(route('users.index'));

    $stopLog = AuditLog::query()
        ->withAction(AuditAction::ImpersonationStopped)
        ->first();

    expect($stopLog)->not->toBeNull();
    expect($stopLog->user_id)->toBe($admin->id);
    expect($stopLog->auditable_id)->toBe((string) $principal->id);
});
