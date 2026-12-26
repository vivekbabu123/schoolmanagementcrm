<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Student\DocumentController      as StudentDocumentController;
use App\Http\Controllers\Student\SelfAttendanceController as StudentSelfAttController;
use App\Http\Controllers\Student\LeaveController         as StudentLeaveController;
use App\Http\Controllers\Student\MaterialController      as StudentMaterialController;
use App\Http\Controllers\Student\VideoController         as StudentVideoController;
use App\Http\Controllers\Student\DashboardController     as StudentDashboard;
use App\Http\Controllers\Student\FeeController           as StudentFeeController;
use App\Http\Controllers\Student\ExamController          as StudentExamController;
use App\Http\Controllers\Student\NoticeController        as StudentNoticeController;
use App\Http\Controllers\Student\QuizController          as StudentQuizController;
use App\Http\Controllers\Student\TimetableController     as StudentTimetableController;

Route::middleware(['auth', 'role:student', 'account.ready'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboard::class, 'index'])->name('dashboard');

        // Homework diary
        Route::get('/homework', [\App\Http\Controllers\Student\HomeworkController::class, 'index'])->name('homework.index');

        // Video Lectures
        Route::get('/videos',                            [StudentVideoController::class, 'index'])->name('videos.index');

        // Study Materials (view-only, no download)
        Route::get('/materials',                         [StudentMaterialController::class, 'index'])->name('materials.index');
        Route::get('/materials/{material}/view',         [StudentMaterialController::class, 'view'])->name('materials.view');

        // Leave Application
        Route::get('/leaves',                            [StudentLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves',                           [StudentLeaveController::class, 'store'])->name('leaves.store');
        Route::delete('/leaves/{leave}',                 [StudentLeaveController::class, 'destroy'])->name('leaves.destroy');

        // Documents (own)
        Route::get('/documents',                         [StudentDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents',                        [StudentDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}/view',         [StudentDocumentController::class, 'view'])->name('documents.view');
        Route::delete('/documents/{document}',           [StudentDocumentController::class, 'destroy'])->name('documents.destroy');

        // Selfie Attendance
        Route::get('/attendance',                            [StudentSelfAttController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/mark',                      [StudentSelfAttController::class, 'mark'])->name('attendance.mark');
        Route::get('/attendance/{attendance}/selfie',        [StudentSelfAttController::class, 'selfiePreview'])->name('attendance.selfie_preview');

        // Fees
        Route::get('/fees',                                  [StudentFeeController::class, 'index'])->name('fees.index');
        Route::post('/fees/upi',                             [\App\Http\Controllers\FeeUpiController::class, 'submit'])->name('fees.upi');

        // Exam Results
        Route::get('/exams',                                 [StudentExamController::class, 'index'])->name('exams.index');

        // Notice Board
        Route::get('/notices',                               [StudentNoticeController::class, 'index'])->name('notices.index');

        // Quizzes
        Route::get('/quizzes',                               [StudentQuizController::class, 'index'])->name('quizzes.index');
        Route::get('/quizzes/{quiz}/attempt',                [StudentQuizController::class, 'attempt'])->name('quizzes.attempt');
        Route::post('/quizzes/{quiz}/submit',                [StudentQuizController::class, 'submit'])->name('quizzes.submit');
        Route::get('/quiz-results/{attempt}',                [StudentQuizController::class, 'result'])->name('quizzes.result');

        // Timetable
        Route::get('/timetable',                             [StudentTimetableController::class, 'index'])->name('timetable.index');
    });
