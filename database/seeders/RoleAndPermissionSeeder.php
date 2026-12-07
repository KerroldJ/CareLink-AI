<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Seed CareLink-AI roles and permissions idempotently.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'tenants.view',
            'tenants.create',
            'tenants.update',
            'tenants.delete',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'academics.view',
            'academics.create',
            'academics.update',
            'academics.delete',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $rolePermissions = [
            UserRole::Admin->value => [
                'tenants.view',
                'tenants.create',
                'tenants.update',
                'tenants.delete',
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
            ],
            UserRole::Principal->value => [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'academics.view',
                'academics.create',
                'academics.update',
                'academics.delete',
            ],
            UserRole::Counselor->value => [
                'academics.view',
                'academics.create',
                'academics.update',
                'academics.delete',
            ],
            UserRole::Student->value => [],
        ];

        foreach ($rolePermissions as $roleName => $assignedPermissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($assignedPermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
