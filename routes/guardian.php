<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Guardian\DashboardController    as GuardianDashboard;
use App\Http\Controllers\Guardian\TaskController         as GuardianTaskController;
use App\Http\Controllers\Guardian\ChildController        as GuardianChildController;

Route::middleware(['auth', 'role:parent', 'account.ready'])
    ->prefix('guardian')
    ->name('guardian.')
    ->group(function () {
        Route::get('/dashboard',                              [GuardianDashboard::class,  'index'])->name('dashboard');
        Route::get('/notices',                               [GuardianChildController::class, 'notices'])->name('notices');
        Route::get('/tasks',                                 [GuardianTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks/{task}/complete',                [GuardianTaskController::class, 'complete'])->name('tasks.complete');
        Route::get('/child/{child}/attendance',              [GuardianChildController::class, 'attendance'])->name('child.attendance');
        Route::get('/child/{child}/fees',                    [GuardianChildController::class, 'fees'])->name('child.fees');
        Route::get('/child/{child}/results',                 [GuardianChildController::class, 'results'])->name('child.results');
    });
