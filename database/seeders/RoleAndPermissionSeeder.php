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
     * Seed CareLink-AI roles and RA 12080-aligned privacy-segmented permissions idempotently.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Campus & Division Administration
            'tenants.view',
            'tenants.create',
            'tenants.update',
            'tenants.delete',

            // User Management
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            // Academic Structure & Timetables
            'academics.view',
            'academics.create',
            'academics.update',
            'academics.delete',
            'schedules.manage',

            // Module A: Learner Records & Strict Clinical Privacy Segmentation
            'records.view',
            'records.manage',
            'notes.confidential.view',
            'notes.confidential.create',
            'notes.confidential.update',

            // Module B: Well-Being Screenings & AI Triage
            'screenings.take',
            'screenings.manage',
            'screenings.triage',

            // Module C: Conflict-Free Appointments & Excuse Passes
            'appointments.view',
            'appointments.manage',
            'excuses.view',

            // Module D: Case Management, Severe Alerts, & Referrals
            'cases.manage',
            'alerts.severe.view',
            'referrals.create',
            'referrals.manage',

            // Module E: Analytics, Reports, & Self-Help Resources
            'analytics.division',
            'analytics.campus',
            'reports.export',
            'resources.view',
            'resources.manage',

            // Audit & Compliance
            'audit_logs.view',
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
                'screenings.manage',
                'alerts.severe.view',
                'analytics.division',
                'analytics.campus',
                'reports.export',
                'resources.view',
                'resources.manage',
                'audit_logs.view',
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
                'schedules.manage',
                'records.view',
                'records.manage',
                'appointments.view',
                'excuses.view',
                'alerts.severe.view',
                'referrals.create',
                'analytics.campus',
                'reports.export',
                'resources.view',
                'audit_logs.view',
            ],
            UserRole::Registrar->value => [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'academics.view',
                'academics.create',
                'academics.update',
                'academics.delete',
                'schedules.manage',
                'records.view',
                'records.manage',
                'resources.view',
                'audit_logs.view',
            ],
            UserRole::Counselor->value => [
                'academics.view',
                'academics.create',
                'academics.update',
                'academics.delete',
                'schedules.manage',
                'records.view',
                'records.manage',
                'notes.confidential.view',
                'notes.confidential.create',
                'notes.confidential.update',
                'screenings.manage',
                'screenings.triage',
                'appointments.view',
                'appointments.manage',
                'excuses.view',
                'cases.manage',
                'alerts.severe.view',
                'referrals.create',
                'referrals.manage',
                'analytics.campus',
                'reports.export',
                'resources.view',
                'resources.manage',
                'audit_logs.view',
            ],
            UserRole::Adviser->value => [
                'records.view',
                'excuses.view',
                'referrals.create',
                'resources.view',
            ],
            UserRole::Student->value => [
                'screenings.take',
                'appointments.view',
                'excuses.view',
                'referrals.create',
                'resources.view',
            ],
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
