<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Teacher\VideoController         as TeacherVideoController;
use App\Http\Controllers\Teacher\DocumentController      as TeacherDocumentController;
use App\Http\Controllers\Teacher\SelfAttendanceController as TeacherSelfAttController;
use App\Http\Controllers\Teacher\LeaveController         as TeacherLeaveController;
use App\Http\Controllers\Teacher\MaterialController      as TeacherMaterialController;
use App\Http\Controllers\Teacher\DashboardController     as TeacherDashboard;
use App\Http\Controllers\Teacher\NoticeController        as TeacherNoticeController;
use App\Http\Controllers\Teacher\TaskController          as TeacherTaskController;
use App\Http\Controllers\Teacher\QuizController          as TeacherQuizController;
use App\Http\Controllers\Teacher\TimetableController     as TeacherTimetableController;

Route::middleware(['auth', 'role:teacher', 'account.ready'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::get('/dashboard', [TeacherDashboard::class, 'index'])->name('dashboard');

        // Daily student attendance by the class teacher
        Route::get('/class-attendance',       [\App\Http\Controllers\Teacher\ClassAttendanceController::class, 'index'])->name('class-attendance.index');
        Route::get('/class-attendance/mark',  [\App\Http\Controllers\Teacher\ClassAttendanceController::class, 'mark'])->name('class-attendance.mark');
        Route::post('/class-attendance',      [\App\Http\Controllers\Teacher\ClassAttendanceController::class, 'save'])->name('class-attendance.save');

        // Video Lectures
        Route::get('/videos',                            [TeacherVideoController::class, 'index'])->name('videos.index');
        Route::post('/videos',                           [TeacherVideoController::class, 'store'])->name('videos.store');
        Route::delete('/videos/{video}',                 [TeacherVideoController::class, 'destroy'])->name('videos.destroy');
        Route::post('/videos/{video}/toggle',            [TeacherVideoController::class, 'togglePublish'])->name('videos.toggle');

        // Study Materials
        Route::get('/materials',                         [TeacherMaterialController::class, 'index'])->name('materials.index');
        Route::post('/materials',                        [TeacherMaterialController::class, 'store'])->name('materials.store');
        Route::delete('/materials/{material}',           [TeacherMaterialController::class, 'destroy'])->name('materials.destroy');

        // Leave Review (Student leaves)
        Route::get('/leaves',                            [TeacherLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves/{leave}/review',            [TeacherLeaveController::class, 'review'])->name('leaves.review');

        // Documents (own)
        Route::get('/documents',                         [TeacherDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents',                        [TeacherDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}/view',         [TeacherDocumentController::class, 'view'])->name('documents.view');
        Route::delete('/documents/{document}',           [TeacherDocumentController::class, 'destroy'])->name('documents.destroy');

        // Selfie Attendance
        Route::get('/attendance',                            [TeacherSelfAttController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/mark',                      [TeacherSelfAttController::class, 'mark'])->name('attendance.mark');
        Route::get('/attendance/{attendance}/selfie',        [TeacherSelfAttController::class, 'selfiePreview'])->name('attendance.selfie_preview');

        // Homework diary
        Route::get('/homework',                              [\App\Http\Controllers\Teacher\HomeworkController::class, 'index'])->name('homework.index');
        Route::post('/homework',                             [\App\Http\Controllers\Teacher\HomeworkController::class, 'store'])->name('homework.store');
        Route::put('/homework/{homework}',                   [\App\Http\Controllers\Teacher\HomeworkController::class, 'update'])->name('homework.update');
        Route::delete('/homework/{homework}',                [\App\Http\Controllers\Teacher\HomeworkController::class, 'destroy'])->name('homework.destroy');

        // Notice Board
        Route::get('/notices',                               [TeacherNoticeController::class, 'index'])->name('notices.index');

        // Parent Tasks (visible to parent only, hidden from student)
        Route::get('/tasks',                                 [TeacherTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks',                                [TeacherTaskController::class, 'store'])->name('tasks.store');
        Route::delete('/tasks/{task}',                       [TeacherTaskController::class, 'destroy'])->name('tasks.destroy');

        // Quizzes
        Route::get('/quizzes',                               [TeacherQuizController::class, 'index'])->name('quizzes.index');
        Route::get('/quizzes/create',                        [TeacherQuizController::class, 'create'])->name('quizzes.create');
        Route::post('/quizzes',                              [TeacherQuizController::class, 'store'])->name('quizzes.store');
        Route::get('/quizzes/{quiz}',                        [TeacherQuizController::class, 'show'])->name('quizzes.show');
        Route::post('/quizzes/{quiz}/toggle',                [TeacherQuizController::class, 'toggle'])->name('quizzes.toggle');
        Route::delete('/quizzes/{quiz}',                     [TeacherQuizController::class, 'destroy'])->name('quizzes.destroy');

        // Timetable
        Route::get('/timetable',                             [TeacherTimetableController::class, 'index'])->name('timetable.index');
    });
