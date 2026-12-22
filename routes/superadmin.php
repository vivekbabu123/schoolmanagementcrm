<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuperAdmin\DashboardController  as SuperAdminDashboard;
use App\Http\Controllers\SuperAdmin\InstituteController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\UserController       as SuperAdminUserController;

Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboard::class, 'index'])->name('dashboard');

        Route::resource('institutes', InstituteController::class)->except(['create', 'store']);

        Route::post('institutes/{institute}/toggle-status',
            [InstituteController::class, 'toggleStatus'])->name('institutes.toggle-status');

        Route::patch('institutes/{institute}/plan',
            [InstituteController::class, 'updatePlan'])->name('institutes.plan');

        Route::patch('plans/modules', [PlanController::class, 'updateModules'])->name('plans.modules');
        Route::resource('plans', PlanController::class)->except(['create', 'show']);

        Route::post('institutes/{institute}/approve',
            [InstituteController::class, 'approve'])->name('institutes.approve');

        Route::post('institutes/{institute}/users',
            [SuperAdminUserController::class, 'store'])->name('institutes.users.store');

        Route::put('institutes/{institute}/users/{user}/password',
            [SuperAdminUserController::class, 'updatePassword'])->name('institutes.users.password');

        Route::delete('institutes/{institute}/users/{user}',
            [SuperAdminUserController::class, 'destroy'])->name('institutes.users.destroy');
    });
