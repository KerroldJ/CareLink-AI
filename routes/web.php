<?php

use App\Http\Controllers\ActiveTenantController;
use App\Http\Controllers\ClassScheduleController;
use App\Http\Controllers\CounselorAvailabilityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeLevelController;
use App\Http\Controllers\LearnerRecordController;
use App\Http\Controllers\SchoolActivityController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SevereCaseAlertController;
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

Route::middleware(['auth', 'verified'])->group(function () {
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

    Route::resource('users', UserController::class)
        ->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
