<?php

namespace Database\Seeders;

use App\Enums\SchoolActivityType;
use App\Enums\SchoolLevel;
use App\Enums\UserRole;
use App\Models\ClassSchedule;
use App\Models\CounselorAvailability;
use App\Models\GradeLevel;
use App\Models\LearnerProfile;
use App\Models\SchoolActivity;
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
                'school_id_code' => '304401',
                'address' => 'Poblacion, Kabacan, Cotabato',
                'municipality' => 'Kabacan',
                'district' => 'Kabacan North',
                'school_level' => SchoolLevel::Integrated->value,
                'latitude' => 7.1101,
                'longitude' => 124.8286,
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
                'school_level' => SchoolLevel::JuniorHigh->value,
                'sort_order' => 10,
            ],
        );

        $gradeEleven = GradeLevel::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Grade 11',
            ],
            [
                'school_level' => SchoolLevel::SeniorHigh->value,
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
            email: 'registrar@carelink.edu',
            role: UserRole::Registrar,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'School Registrar',
                'employee_id' => 'EMP-2026-0004',
                'password' => 'password',
            ],
        );

        $counselor = $this->seedCampusUser(
            email: 'counselor@carelink.edu',
            role: UserRole::Counselor,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Guidance Associate',
                'employee_id' => 'EMP-2026-0002',
                'password' => 'password',
            ],
        );

        $adviser = $this->seedCampusUser(
            email: 'adviser@carelink.edu',
            role: UserRole::Adviser,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Class Adviser',
                'employee_id' => 'EMP-2026-0003',
                'password' => 'password',
            ],
        );

        if ($narraSection->adviser_id === null) {
            $narraSection->forceFill(['adviser_id' => $adviser->getKey()])->save();
        }

        $learner = $this->seedCampusUser(
            email: 'student@carelink.edu',
            role: UserRole::Student,
            attributes: [
                'tenant_id' => $tenant->getKey(),
                'name' => 'Sample Learner',
                'student_id_number' => '2026-00001',
                'grade_level_id' => $gradeTen->getKey(),
                'section_id' => $narraSection->getKey(),
                'grade_level' => $gradeTen->name,
                'section' => $narraSection->name,
                'password' => 'password',
            ],
        );

        LearnerProfile::query()->firstOrCreate(
            ['user_id' => $learner->getKey()],
            [
                'tenant_id' => $tenant->getKey(),
                'lrn' => '120804100001',
                'birthdate' => '2010-06-15',
                'sex' => 'female',
                'guardian_name' => 'Elena Santos',
                'guardian_relationship' => 'Mother',
                'guardian_phone' => '+63 917 555 0101',
                'home_address' => 'Poblacion, Kabacan, Cotabato',
                'parental_consent_signed_at' => now(),
            ],
        );

        // Seed Monday-Friday class timetable for Grade 10 Narra (Core vs Flexible periods)
        $samplePeriods = [
            ['start_time' => '08:00:00', 'end_time' => '09:00:00', 'subject_name' => 'Mathematics 10', 'is_core_subject' => true],
            ['start_time' => '09:00:00', 'end_time' => '10:00:00', 'subject_name' => 'Science 10', 'is_core_subject' => true],
            ['start_time' => '10:15:00', 'end_time' => '11:15:00', 'subject_name' => 'English 10', 'is_core_subject' => true],
            ['start_time' => '13:00:00', 'end_time' => '14:00:00', 'subject_name' => 'MAPEH 10', 'is_core_subject' => false],
            ['start_time' => '14:00:00', 'end_time' => '15:00:00', 'subject_name' => 'Homeroom Guidance', 'is_core_subject' => false],
        ];

        for ($day = 1; $day <= 5; $day++) {
            foreach ($samplePeriods as $period) {
                ClassSchedule::query()->firstOrCreate(
                    [
                        'tenant_id' => $tenant->getKey(),
                        'section_id' => $narraSection->getKey(),
                        'day_of_week' => $day,
                        'start_time' => $period['start_time'],
                    ],
                    [
                        'end_time' => $period['end_time'],
                        'subject_name' => $period['subject_name'],
                        'teacher_name' => 'Campus Faculty',
                        'is_core_subject' => $period['is_core_subject'],
                    ],
                );
            }

            CounselorAvailability::query()->firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'counselor_id' => $counselor->getKey(),
                    'day_of_week' => $day,
                    'start_time' => '08:00:00',
                ],
                [
                    'end_time' => '12:00:00',
                    'slot_duration_minutes' => 45,
                    'is_active' => true,
                ],
            );

            CounselorAvailability::query()->firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'counselor_id' => $counselor->getKey(),
                    'day_of_week' => $day,
                    'start_time' => '13:00:00',
                ],
                [
                    'end_time' => '16:30:00',
                    'slot_duration_minutes' => 45,
                    'is_active' => true,
                ],
            );
        }

        SchoolActivity::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->getKey(),
                'title' => 'Quarterly Campus Examination Week',
            ],
            [
                'activity_type' => SchoolActivityType::Exam->value,
                'description' => 'All scheduled classes hold quarterly examinations.',
                'starts_at' => now()->addDays(10)->setTime(7, 30),
                'ends_at' => now()->addDays(11)->setTime(16, 0),
                'blocks_counseling' => true,
            ],
        );
    }

    /**
     * Seed a verified campus-scoped user account and assign its role idempotently.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function seedCampusUser(string $email, UserRole $role, array $attributes): User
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

        return $user;
    }
}
