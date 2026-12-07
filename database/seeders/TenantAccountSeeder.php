<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TenantAccountSeeder extends Seeder
{
    /**
     * Seed a default school campus tenant with grade levels, sections, and verified campus accounts.
     */
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $tenant = Tenant::query()->firstOrCreate(
            ['slug' => 'carelink-main-campus'],
            [
                'name' => 'CareLink Main Campus',
                'code' => 'CL-MAIN',
                'address' => '123 CareLink Avenue, Central District',
                'contact_email' => 'main@carelink.edu',
                'contact_phone' => '+63 900 123 4567',
                'is_active' => true,
            ],
        );

        $gradeTen = GradeLevel::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Grade 10',
            ],
            [
                'sort_order' => 10,
            ],
        );

        $gradeEleven = GradeLevel::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Grade 11',
            ],
            [
                'sort_order' => 11,
            ],
        );

        $narraSection = Section::query()->firstOrCreate([
            'tenant_id' => $tenant->getKey(),
            'grade_level_id' => $gradeTen->getKey(),
            'name' => 'Narra',
        ]);

        Section::query()->firstOrCreate([
            'tenant_id' => $tenant->getKey(),
            'grade_level_id' => $gradeTen->getKey(),
            'name' => 'Molave',
        ]);

        Section::query()->firstOrCreate([
            'tenant_id' => $tenant->getKey(),
            'grade_level_id' => $gradeEleven->getKey(),
            'name' => 'STEM-A',
        ]);

        $this->seedCampusUser(
            email: 'principal@carelink.edu',
            role: UserRole::Principal,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Campus Principal',
                'employee_id' => 'EMP-2026-0001',
                'password' => 'password',
            ],
        );

        $this->seedCampusUser(
            email: 'counselor@carelink.edu',
            role: UserRole::Counselor,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Guidance Counselor',
                'employee_id' => 'EMP-2026-0002',
                'password' => 'password',
            ],
        );

        $this->seedCampusUser(
            email: 'student@carelink.edu',
            role: UserRole::Student,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Sample Student',
                'student_id_number' => '2026-00001',
                'grade_level_id' => $gradeTen->getKey(),
                'section_id' => $narraSection->getKey(),
                'grade_level' => $gradeTen->name,
                'section' => $narraSection->name,
                'password' => 'password',
            ],
        );
    }

    /**
     * Seed a verified campus-scoped user account and assign its role idempotently.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function seedCampusUser(string $email, UserRole $role, array $attributes): void
    {
        $roleModel = Role::firstOrCreate([
            'name' => $role->value,
            'guard_name' => 'web',
        ]);

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            $attributes,
        );

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->syncRoles([$roleModel]);
    }
}
