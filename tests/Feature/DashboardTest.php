<?php

use App\Enums\AppointmentMode;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PriorityLevel;
use App\Enums\ReferralDirection;
use App\Enums\ReferralStatus;
use App\Enums\SchoolActivityType;
use App\Enums\UserRole;
use App\Models\ClassSchedule;
use App\Models\GradeLevel;
use App\Models\GuidanceAppointment;
use App\Models\GuidanceReferral;
use App\Models\SchoolActivity;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('admin dashboard shows global campus and user metrics', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $activeCampus = Tenant::factory()->create(['name' => 'North Campus', 'is_active' => true]);
    $inactiveCampus = Tenant::factory()->create(['name' => 'South Campus', 'is_active' => false]);

    $principal = User::factory()->forTenant($activeCampus)->create();
    $principal->assignRole(UserRole::Principal->value);

    $counselor = User::factory()->forTenant($activeCampus)->create();
    $counselor->assignRole(UserRole::Counselor->value);

    $grade = GradeLevel::factory()->forTenant($activeCampus)->create(['name' => 'Grade 10']);
    $section = Section::factory()->forGradeLevel($grade)->create(['name' => 'Narra']);

    $student = User::factory()->forTenant($activeCampus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $student->assignRole(UserRole::Student->value);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', UserRole::Admin->value)
            ->where('stats.campuses_total', 2)
            ->where('stats.campuses_active', 1)
            ->where('stats.campuses_inactive', 1)
            ->where('stats.principals', 1)
            ->where('stats.counselors', 1)
            ->where('stats.students', 1)
            ->where('stats.assigned_students', 1)
            ->has('campusesOverview', 2)
            ->where('campusesOverview.0.id', $activeCampus->id)
            ->where('campusesOverview.1.id', $inactiveCampus->id)
            ->has('adminCharts.roleDistribution', 6)
            ->has('adminCharts.campusBreakdown', 2)
            ->has('adminCharts.activityTrend.labels', 7)
            ->has('adminCharts.activityTrend.screenings', 7)
            ->has('adminCharts.activityTrend.cases', 7)
            ->has('adminCharts.activityTrend.appointments', 7),
        );
});

test('principal and guidance counselor dashboards are strictly scoped to their own campus', function (string $role) {
    $campusA = Tenant::factory()->create(['name' => 'Campus A']);
    $campusB = Tenant::factory()->create(['name' => 'Campus B']);

    $actor = User::factory()->forTenant($campusA)->create();
    $actor->assignRole($role);

    $gradeA = GradeLevel::factory()->forTenant($campusA)->create(['name' => 'Grade 9']);
    $sectionA = Section::factory()->forGradeLevel($gradeA)->create(['name' => 'Rizal']);

    $studentA = User::factory()->forTenant($campusA)->create([
        'grade_level_id' => $gradeA->id,
        'section_id' => $sectionA->id,
        'grade_level' => 'Grade 9',
        'section' => 'Rizal',
    ]);
    $studentA->assignRole(UserRole::Student->value);

    // Other campus records that must never leak into Campus A's dashboard
    $gradeB = GradeLevel::factory()->forTenant($campusB)->create(['name' => 'Grade 12']);
    $sectionB = Section::factory()->forGradeLevel($gradeB)->create(['name' => 'Bonifacio']);
    $studentB = User::factory()->forTenant($campusB)->create([
        'grade_level_id' => $gradeB->id,
        'section_id' => $sectionB->id,
        'grade_level' => 'Grade 12',
        'section' => 'Bonifacio',
    ]);
    $studentB->assignRole(UserRole::Student->value);

    $this->actingAs($actor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', $role)
            ->where('campus.id', $campusA->id)
            ->where('stats.students', 1)
            ->where('stats.assigned_students', 1)
            ->where('stats.grade_levels', 1)
            ->where('stats.sections', 1)
            ->has('academicOverview', 1)
            ->where('academicOverview.0.id', $gradeA->id)
            ->where('academicOverview.0.sections.0.id', $sectionA->id)
            ->has('tenantCharts.gradeEnrollment', 1)
            ->where('tenantCharts.gradeEnrollment.0.name', 'Grade 9')
            ->where('tenantCharts.gradeEnrollment.0.students', 1)
            ->has('tenantCharts.roleDistribution', 5)
            ->has('tenantCharts.activityTrend.labels', 7),
        );
})->with([
    'principal' => UserRole::Principal->value,
    'guidance counselor' => UserRole::Counselor->value,
]);

test('class adviser dashboard only shows learners in their assigned advisory section', function () {
    $campus = Tenant::factory()->create(['name' => 'Kabacan NHS']);

    $adviser = User::factory()->forTenant($campus)->create();
    $adviser->assignRole(UserRole::Adviser->value);

    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);
    $advisorySection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $adviser->id,
    ]);
    $otherSection = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Molave',
    ]);

    $myLearner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $advisorySection->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $myLearner->assignRole(UserRole::Student->value);

    $otherLearner = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $otherSection->id,
        'grade_level' => 'Grade 10',
        'section' => 'Molave',
    ]);
    $otherLearner->assignRole(UserRole::Student->value);

    $this->actingAs($adviser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', UserRole::Adviser->value)
            ->where('stats.sections', 1)
            ->where('stats.students', 1)
            ->has('recentUsers', 1)
            ->where('recentUsers.0.id', $myLearner->id),
        );
});

test('student dashboard returns scoped learner ERP hub data', function () {
    $campus = Tenant::factory()->create(['name' => 'Main Campus']);
    $otherCampus = Tenant::factory()->create(['name' => 'Other Campus']);

    $adviser = User::factory()->forTenant($campus)->create(['name' => 'Ms. Santos']);
    $adviser->assignRole(UserRole::Adviser->value);

    $counselor = User::factory()->forTenant($campus)->create(['name' => 'Counselor Reyes']);
    $counselor->assignRole(UserRole::Counselor->value);

    $grade = GradeLevel::factory()->forTenant($campus)->create(['name' => 'Grade 10']);
    $section = Section::factory()->forGradeLevel($grade)->create([
        'name' => 'Narra',
        'adviser_id' => $adviser->id,
    ]);
    $otherSection = Section::factory()->forGradeLevel($grade)->create(['name' => 'Molave']);

    $student = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $section->id,
        'grade_level' => 'Grade 10',
        'section' => 'Narra',
    ]);
    $student->assignRole(UserRole::Student->value);

    $otherStudent = User::factory()->forTenant($campus)->create([
        'grade_level_id' => $grade->id,
        'section_id' => $otherSection->id,
    ]);
    $otherStudent->assignRole(UserRole::Student->value);

    $targetDay = now()->dayOfWeekIso <= 5 ? now()->dayOfWeekIso : 1;

    ClassSchedule::factory()->create([
        'tenant_id' => $campus->id,
        'section_id' => $section->id,
        'day_of_week' => $targetDay,
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
        'subject_name' => 'Mathematics',
        'teacher_name' => 'Mr. Cruz',
        'is_core_subject' => true,
    ]);

    ClassSchedule::factory()->create([
        'tenant_id' => $campus->id,
        'section_id' => $otherSection->id,
        'day_of_week' => $targetDay,
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
        'subject_name' => 'Other Section Subject',
    ]);

    GuidanceAppointment::query()->create([
        'tenant_id' => $campus->id,
        'learner_id' => $student->id,
        'counselor_id' => $counselor->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(45),
        'status' => AppointmentStatus::Scheduled,
        'appointment_type' => AppointmentType::Initial,
        'mode' => AppointmentMode::InPerson,
        'location' => 'Guidance Office',
        'excuse_pass_code' => 'EXC-TEST-01',
    ]);

    GuidanceReferral::query()->create([
        'tenant_id' => $campus->id,
        'learner_id' => $student->id,
        'direction' => ReferralDirection::Inbound,
        'referred_by_id' => $student->id,
        'observable_reason' => 'Requesting academic stress support.',
        'urgency' => PriorityLevel::Moderate,
        'status' => ReferralStatus::Pending,
    ]);

    GuidanceReferral::query()->create([
        'tenant_id' => $campus->id,
        'learner_id' => $otherStudent->id,
        'direction' => ReferralDirection::Inbound,
        'referred_by_id' => $otherStudent->id,
        'observable_reason' => 'Other learner request.',
        'urgency' => PriorityLevel::Low,
        'status' => ReferralStatus::Pending,
    ]);

    SchoolActivity::factory()->create([
        'tenant_id' => $campus->id,
        'grade_level_id' => $grade->id,
        'section_id' => null,
        'title' => 'Quarterly Examination',
        'activity_type' => SchoolActivityType::Exam,
        'starts_at' => now()->addDays(2),
        'ends_at' => now()->addDays(2)->addHours(2),
        'blocks_counseling' => true,
    ]);

    SchoolActivity::factory()->create([
        'tenant_id' => $otherCampus->id,
        'title' => 'Other Campus Assembly',
        'activity_type' => SchoolActivityType::Assembly,
        'starts_at' => now()->addDays(2),
        'ends_at' => now()->addDays(2)->addHours(1),
    ]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', UserRole::Student->value)
            ->where('learnerHub.metrics.upcoming_appointments', 1)
            ->where('learnerHub.metrics.active_referrals', 1)
            ->where('learnerHub.metrics.today_classes_count', 1)
            ->where('learnerHub.placement.adviser_name', 'Ms. Santos')
            ->has('learnerHub.todaySchedule.items', 1)
            ->where('learnerHub.todaySchedule.items.0.subject_name', 'Mathematics')
            ->has('learnerHub.upcomingAppointments', 1)
            ->where('learnerHub.upcomingAppointments.0.excuse_pass_code', 'EXC-TEST-01')
            ->has('learnerHub.recentReferrals', 1)
            ->has('learnerHub.upcomingActivities', 1)
            ->where('learnerHub.upcomingActivities.0.title', 'Quarterly Examination'),
        );
});
