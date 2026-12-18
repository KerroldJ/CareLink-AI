<?php

use App\Http\Controllers\ActiveTenantController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ClassScheduleController;
use App\Http\Controllers\CounselorAvailabilityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExcusePassController;
use App\Http\Controllers\GradeLevelController;
use App\Http\Controllers\GuidanceAppointmentController;
use App\Http\Controllers\GuidanceCaseController;
use App\Http\Controllers\GuidanceReferralController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LearnerRecordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SchoolActivityController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SelfHelpResourceController;
use App\Http\Controllers\SevereCaseAlertController;
use App\Http\Controllers\StudentRegistrationController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TriageQueueController;
use App\Http\Controllers\UserController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    if (Auth::check()) {
        return to_route('dashboard');
    }

    return to_route('login');
})->name('home');

Route::get('register/campus-lookup', [StudentRegistrationController::class, 'lookupCampus'])
    ->middleware(['guest', 'throttle:30,1'])
    ->name('register.campus-lookup');

Route::middleware(['auth'])->group(function () {
    Route::get('pending-approval', [StudentRegistrationController::class, 'pendingApproval'])
        ->name('pending-approval');

    Route::delete('impersonation', [ImpersonationController::class, 'destroy'])
        ->name('impersonation.destroy');
});

Route::middleware(['auth', 'approved', 'verified'])->group(function () {
    Route::post('impersonation/{user}', [ImpersonationController::class, 'store'])
        ->name('impersonation.store');

    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::put('active-tenant', [ActiveTenantController::class, 'update'])
        ->name('active-tenant.update');

    Route::resource('tenants', TenantController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('grade-levels', GradeLevelController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('sections', SectionController::class)
        ->only(['store', 'update', 'destroy']);

    Route::get('schedules', [ClassScheduleController::class, 'index'])
        ->name('schedules.index');
    Route::resource('class-schedules', ClassScheduleController::class)
        ->only(['store', 'update', 'destroy']);
    Route::resource('school-activities', SchoolActivityController::class)
        ->only(['store', 'update', 'destroy']);

    Route::get('learner-records', [LearnerRecordController::class, 'index'])
        ->name('learner-records.index');
    Route::post('learner-records/students', [LearnerRecordController::class, 'storeLearner'])
        ->name('learner-records.students.store');
    Route::get('learner-records/{learner}', [LearnerRecordController::class, 'show'])
        ->name('learner-records.show');
    Route::put('learner-records/{learner}/profile', [LearnerRecordController::class, 'updateProfile'])
        ->name('learner-records.profile.update');

    Route::get('availability', [CounselorAvailabilityController::class, 'index'])
        ->name('availability.index');
    Route::post('availability', [CounselorAvailabilityController::class, 'store'])
        ->name('availability.store');
    Route::put('availability/{availability}', [CounselorAvailabilityController::class, 'update'])
        ->name('availability.update');
    Route::delete('availability/{availability}', [CounselorAvailabilityController::class, 'destroy'])
        ->name('availability.destroy');
    Route::post('unavailabilities', [CounselorAvailabilityController::class, 'storeUnavailability'])
        ->name('unavailabilities.store');
    Route::delete('unavailabilities/{unavailability}', [CounselorAvailabilityController::class, 'destroyUnavailability'])
        ->name('unavailabilities.destroy');

    Route::get('screenings/check-in', [ScreeningController::class, 'checkIn'])
        ->name('screenings.check-in');
    Route::post('screenings', [ScreeningController::class, 'store'])
        ->name('screenings.store');

    Route::get('triage', [TriageQueueController::class, 'index'])
        ->name('triage.index');
    Route::post('triage/{submission}/review', [TriageQueueController::class, 'markReviewed'])
        ->name('triage.review');

    Route::get('alerts', [SevereCaseAlertController::class, 'index'])
        ->name('alerts.index');
    Route::post('alerts/{alert}/acknowledge', [SevereCaseAlertController::class, 'acknowledge'])
        ->name('alerts.acknowledge');

    Route::get('appointments', [GuidanceAppointmentController::class, 'index'])
        ->name('appointments.index');
    Route::post('appointments/suggest', [GuidanceAppointmentController::class, 'suggest'])
        ->name('appointments.suggest');
    Route::post('appointments', [GuidanceAppointmentController::class, 'store'])
        ->name('appointments.store');
    Route::patch('appointments/{appointment}/status', [GuidanceAppointmentController::class, 'updateStatus'])
        ->name('appointments.status.update');

    Route::get('excuse-passes', [ExcusePassController::class, 'index'])
        ->name('excuse-passes.index');

    Route::get('cases', [GuidanceCaseController::class, 'index'])
        ->name('cases.index');
    Route::post('cases', [GuidanceCaseController::class, 'store'])
        ->name('cases.store');
    Route::get('cases/{guidance_case}', [GuidanceCaseController::class, 'show'])
        ->name('cases.show');
    Route::patch('cases/{guidance_case}/status', [GuidanceCaseController::class, 'transitionStatus'])
        ->name('cases.status.update');
    Route::post('cases/{guidance_case}/sessions', [GuidanceCaseController::class, 'storeSession'])
        ->name('cases.sessions.store');
    Route::post('cases/{guidance_case}/interventions', [GuidanceCaseController::class, 'storeIntervention'])
        ->name('cases.interventions.store');
    Route::patch('cases/{guidance_case}/interventions/{intervention}', [GuidanceCaseController::class, 'updateIntervention'])
        ->name('cases.interventions.update');

    Route::get('referrals', [GuidanceReferralController::class, 'index'])
        ->name('referrals.index');
    Route::post('referrals', [GuidanceReferralController::class, 'store'])
        ->name('referrals.store');
    Route::patch('referrals/{referral}/status', [GuidanceReferralController::class, 'updateStatus'])
        ->name('referrals.status.update');

    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');

    Route::get('analytics', [AnalyticsController::class, 'index'])
        ->name('analytics.index');
    Route::get('analytics/export/csv', [ReportExportController::class, 'exportCsv'])
        ->name('analytics.export.csv');
    Route::get('analytics/export/pdf', [ReportExportController::class, 'exportPdf'])
        ->name('analytics.export.pdf');

    Route::get('resources', [SelfHelpResourceController::class, 'index'])
        ->name('resources.index');
    Route::post('resources', [SelfHelpResourceController::class, 'store'])
        ->name('resources.store');
    Route::put('resources/{resource}', [SelfHelpResourceController::class, 'update'])
        ->name('resources.update');
    Route::delete('resources/{resource}', [SelfHelpResourceController::class, 'destroy'])
        ->name('resources.destroy');

    Route::get('audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index');

    Route::resource('users', UserController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    Route::put('users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->name('users.reset-password');
    Route::post('users/{user}/approve', [UserController::class, 'approve'])
        ->name('users.approve');
    Route::post('tenants/{tenant}/enrollment-code/regenerate', [UserController::class, 'regenerateEnrollmentCode'])
        ->name('tenants.enrollment-code.regenerate');
    Route::patch('tenants/{tenant}/student-registration', [UserController::class, 'toggleStudentRegistration'])
        ->name('tenants.student-registration.toggle');
});

require __DIR__.'/settings.php';
