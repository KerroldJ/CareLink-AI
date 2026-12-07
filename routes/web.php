<?php

use App\Http\Controllers\ActiveTenantController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeLevelController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\TenantController;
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

    Route::resource('users', UserController::class)
        ->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
