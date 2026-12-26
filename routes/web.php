<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EmailVerificationController;


Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');


Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',  [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/homework/{homework}/attachment', [App\Http\Controllers\HomeworkAttachmentController::class, 'show'])
    ->middleware(['auth', 'account.ready'])->name('homework.attachment');
Route::get('/users/{user}/photo', [App\Http\Controllers\Admin\IdCardController::class, 'showPhoto'])
    ->middleware(['auth', 'account.ready'])->name('user.photo');
// Public admission enquiry form, one per school
Route::get('/admission-enquiry/{institute:slug}',  [App\Http\Controllers\Admin\EnquiryController::class, 'publicForm'])->name('enquiry-form.show');
Route::post('/admission-enquiry/{institute:slug}', [App\Http\Controllers\Admin\EnquiryController::class, 'publicStore'])
    ->middleware('throttle:5,10')->name('enquiry-form.store');
Route::get('/institutes/{institute}/logo', [App\Http\Controllers\Admin\SchoolProfileController::class, 'logo'])->name('institute.logo');


// ── FORGOT / RESET PASSWORD (guest) ──────────────────────────────
Route::get('/forgot-password',        [App\Http\Controllers\PasswordResetController::class, 'request'])->name('password.request');
Route::post('/forgot-password',       [App\Http\Controllers\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [App\Http\Controllers\PasswordResetController::class, 'edit'])->name('password.reset');
Route::post('/reset-password',        [App\Http\Controllers\PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');


Route::get('/register',  [RegisterController::class, 'showForm'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');


// ── EMAIL VERIFICATION ────────────────────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:3,1')->name('verification.send');
    Route::post('/email/verify-otp', [EmailVerificationController::class, 'verifyOtp'])
        ->middleware('throttle:5,1')->name('verification.verify-otp');
});


// ── PLAN EXPIRED (see EnsurePlanActive) ──────────────────────────
Route::get('/plan-expired', App\Http\Controllers\PlanExpiredController::class)->middleware('auth')->name('plan.expired');


// ── FIRST-LOGIN PASSWORD CHANGE (see EnsurePasswordChanged) ───────
Route::middleware(['auth'])->group(function () {
    Route::get('/set-password',  [App\Http\Controllers\ForcePasswordChangeController::class, 'show'])->name('password.force');
    Route::post('/set-password', [App\Http\Controllers\ForcePasswordChangeController::class, 'update'])->middleware('throttle:10,1')->name('password.force.update');
});


// ── PROFILE (all authenticated users) ────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
    Route::patch('/profile',        [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password',[ProfileController::class, 'password'])->name('profile.password');
});


// ── FEE RECEIPTS (admin / student / guardian - FeePaymentPolicy decides) ──
Route::middleware(['auth', 'account.ready'])->group(function () {
    Route::get('/fee-receipts/{payment}', [App\Http\Controllers\FeeReceiptController::class, 'show'])->name('fee-receipts.show');
    // admin / student / guardian - UserPolicy::viewReportCard decides
    Route::get('/report-cards/{student}', [App\Http\Controllers\ReportCardController::class, 'show'])->name('report-cards.show');
});


// ── Role-specific route groups, split out for readability ────────
require __DIR__.'/superadmin.php';
require __DIR__.'/admin.php';
require __DIR__.'/teacher.php';
require __DIR__.'/student.php';
require __DIR__.'/employee.php';
require __DIR__.'/guardian.php';
