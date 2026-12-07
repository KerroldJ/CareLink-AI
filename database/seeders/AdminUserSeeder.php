<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default CareLink-AI administrator account and role.
     */
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $adminRole = Role::firstOrCreate([
            'name' => UserRole::Admin->value,
            'guard_name' => 'web',
        ]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@carelink.edu'],
            [
                'tenant_id' => null,
                'name' => 'CareLink Admin',
                'password' => 'password',
            ],
        );

        if ($admin->email_verified_at === null) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        $admin->syncRoles([$adminRole]);
    }
}
