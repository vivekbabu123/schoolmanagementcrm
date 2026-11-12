<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Employee\SelfAttendanceController as EmployeeSelfAttController;
use App\Http\Controllers\Employee\LeaveController        as EmployeeLeaveController;
use App\Http\Controllers\Employee\DashboardController    as EmployeeDashboard;
use App\Http\Controllers\Employee\SalaryController       as EmployeeSalaryController;
use App\Http\Controllers\Employee\DocumentController     as EmployeeDocumentController;

Route::middleware(['auth', 'role:employee', 'account.ready'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {
        Route::get('/dashboard', [EmployeeDashboard::class, 'index'])->name('dashboard');

        // Leave Application
        Route::get('/leaves',            [EmployeeLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves',           [EmployeeLeaveController::class, 'store'])->name('leaves.store');
        Route::delete('/leaves/{leave}', [EmployeeLeaveController::class, 'destroy'])->name('leaves.destroy');

        // Selfie Attendance
        Route::get('/attendance',                        [EmployeeSelfAttController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/mark',                  [EmployeeSelfAttController::class, 'mark'])->name('attendance.mark');
        Route::get('/attendance/{attendance}/selfie',    [EmployeeSelfAttController::class, 'selfiePreview'])->name('attendance.selfie_preview');

        // Salary
        Route::get('/salaries',                          [EmployeeSalaryController::class, 'index'])->name('salaries.index');

        // Documents
        Route::get('/documents',                         [EmployeeDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents',                        [EmployeeDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}/view',         [EmployeeDocumentController::class, 'view'])->name('documents.view');
        Route::delete('/documents/{document}',           [EmployeeDocumentController::class, 'destroy'])->name('documents.destroy');
    });
