<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController       as AdminDashboard;
use App\Http\Controllers\Admin\UserController            as AdminUserController;
use App\Http\Controllers\Admin\ClassController           as AdminClassController;
use App\Http\Controllers\Admin\FeeController             as AdminFeeController;
use App\Http\Controllers\Admin\AttendanceController      as AdminAttendanceController;
use App\Http\Controllers\Admin\SalaryController          as AdminSalaryController;
use App\Http\Controllers\Admin\NoticeController          as AdminNoticeController;
use App\Http\Controllers\Admin\ExamController            as AdminExamController;
use App\Http\Controllers\Admin\LeaveController           as AdminLeaveController;
use App\Http\Controllers\Admin\DocumentController        as AdminDocumentController;
use App\Http\Controllers\Admin\SelfAttendanceController  as AdminSelfAttController;
use App\Http\Controllers\Admin\TimetableController       as AdminTimetableController;
use App\Http\Controllers\Admin\AcademicSessionController  as AdminAcademicSessionController;
use App\Http\Controllers\Admin\PromotionController        as AdminPromotionController;

Route::middleware(['auth', 'role:admin', 'account.ready'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

        Route::get('/users',              [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/export',       [AdminUserController::class, 'export'])->name('users.export');
        Route::post('/users/import',      [AdminUserController::class, 'import'])->name('users.import');
        Route::get('/users/create',       [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users',             [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit',  [AdminUserController::class, 'edit'])->name('users.edit');
        Route::patch('/users/{user}',     [AdminUserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/password', [AdminUserController::class, 'resetPassword'])->middleware('throttle:10,1')->name('users.password');
        Route::delete('/users/{user}',    [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Class & Section management
        Route::get('/school-profile', [\App\Http\Controllers\Admin\SchoolProfileController::class, 'edit'])->name('school.edit');
        Route::put('/school-profile', [\App\Http\Controllers\Admin\SchoolProfileController::class, 'update'])->name('school.update');
        Route::get('/classes',                                         [AdminClassController::class, 'index'])->name('classes.index');
        Route::post('/classes',                                        [AdminClassController::class, 'store'])->name('classes.store');
        Route::post('/classes/bulk',                                   [AdminClassController::class, 'bulkStore'])->name('classes.bulk');
        Route::get('/classes/{class}',                                 [AdminClassController::class, 'show'])->name('classes.show');
        Route::delete('/classes/{class}',                              [AdminClassController::class, 'destroy'])->name('classes.destroy');
        Route::post('/classes/{class}/sections',                       [AdminClassController::class, 'storeSection'])->name('classes.sections.store');
        Route::patch('/classes/{class}/class-teacher',                 [AdminClassController::class, 'assignClassTeacher'])->name('classes.class-teacher');
        Route::delete('/classes/{class}/sections/{section}',          [AdminClassController::class, 'destroySection'])->name('classes.sections.destroy');

        // Fee Management
        Route::get('/fees',                              [AdminFeeController::class, 'index'])->name('fees.index');
        Route::post('/fees',                             [AdminFeeController::class, 'store'])->name('fees.store');
        // Concessions - registered before /fees/{fee} so "concessions" isn't read as a fee id
        Route::get('/fees/upi',                          [\App\Http\Controllers\FeeUpiController::class, 'index'])->name('fees.upi.index');
        Route::post('/fees/upi/{upiRequest}/approve',    [\App\Http\Controllers\FeeUpiController::class, 'approve'])->name('fees.upi.approve');
        Route::post('/fees/upi/{upiRequest}/reject',     [\App\Http\Controllers\FeeUpiController::class, 'reject'])->name('fees.upi.reject');
        Route::get('/fees/upi/{upiRequest}/screenshot',  [\App\Http\Controllers\FeeUpiController::class, 'screenshot'])->name('fees.upi.screenshot');
        Route::get('/fees/concessions',                  [\App\Http\Controllers\Admin\FeeConcessionController::class, 'index'])->name('fees.concessions.index');
        Route::post('/fees/concessions',                 [\App\Http\Controllers\Admin\FeeConcessionController::class, 'store'])->name('fees.concessions.store');
        Route::delete('/fees/concessions/{concession}',  [\App\Http\Controllers\Admin\FeeConcessionController::class, 'destroy'])->name('fees.concessions.destroy');
        Route::get('/fees/{fee}',                        [AdminFeeController::class, 'show'])->name('fees.show');
        Route::delete('/fees/{fee}',                     [AdminFeeController::class, 'destroy'])->name('fees.destroy');
        Route::post('/fees/{fee}/generate',              [AdminFeeController::class, 'generate'])->name('fees.generate');
        Route::post('/fees/collections/{collection}/collect', [AdminFeeController::class, 'collect'])->name('fees.collect');
        Route::post('/fees/payments/{payment}/cancel',   [AdminFeeController::class, 'cancelPayment'])->name('fees.payments.cancel');
        Route::patch('/fees/{fee}/late-fine',            [AdminFeeController::class, 'updateLateFine'])->name('fees.late-fine');
        Route::post('/fees/collections/{collection}/waive-fine', [AdminFeeController::class, 'waiveFine'])->name('fees.waive-fine');

        // Reports (?export=1 downloads CSV)
        Route::get('/reports',                           [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/fee-defaulters',            [\App\Http\Controllers\Admin\ReportController::class, 'defaulters'])->name('reports.defaulters');
        Route::get('/reports/fee-collection',            [\App\Http\Controllers\Admin\ReportController::class, 'collections'])->name('reports.collections');
        Route::get('/reports/attendance',                [\App\Http\Controllers\Admin\ReportController::class, 'attendance'])->name('reports.attendance');

        // Attendance
        Route::get('/attendance',                        [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/mark',                   [AdminAttendanceController::class, 'mark'])->name('attendance.mark');
        Route::post('/attendance/save',                  [AdminAttendanceController::class, 'save'])->name('attendance.save');
        Route::get('/attendance/history',                [AdminAttendanceController::class, 'history'])->name('attendance.history');

        // Salary Management
        Route::get('/salaries',                          [AdminSalaryController::class, 'index'])->name('salaries.index');
        Route::post('/salaries/generate',                [AdminSalaryController::class, 'generate'])->name('salaries.generate');
        Route::post('/salaries/{salary}/pay',            [AdminSalaryController::class, 'pay'])->name('salaries.pay');
        Route::delete('/salaries/{salary}',              [AdminSalaryController::class, 'destroy'])->name('salaries.destroy');

        // Notice Board
        // Homework diary - what each class got on a day
        Route::get('/homework',                          [\App\Http\Controllers\Admin\HomeworkController::class, 'index'])->name('homework.index');
        Route::post('/homework',                         [\App\Http\Controllers\Admin\HomeworkController::class, 'store'])->name('homework.store');
        Route::put('/homework/{homework}',               [\App\Http\Controllers\Admin\HomeworkController::class, 'update'])->name('homework.update');
        Route::delete('/homework/{homework}',            [\App\Http\Controllers\Admin\HomeworkController::class, 'destroy'])->name('homework.destroy');

        // ID cards & certificates
        Route::get('/id-cards',                          [\App\Http\Controllers\Admin\IdCardController::class, 'index'])->name('id-cards.index');
        Route::get('/id-cards/print',                    [\App\Http\Controllers\Admin\IdCardController::class, 'print'])->name('id-cards.print');
        Route::post('/id-cards/photo/{user}',            [\App\Http\Controllers\Admin\IdCardController::class, 'photo'])->name('id-cards.photo');
        Route::get('/certificates/{user}',               [\App\Http\Controllers\Admin\IdCardController::class, 'certificate'])->name('certificates.show');

        // Admission enquiries
        Route::get('/enquiries',                         [\App\Http\Controllers\Admin\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::post('/enquiries',                        [\App\Http\Controllers\Admin\EnquiryController::class, 'store'])->name('enquiries.store');
        Route::put('/enquiries/{enquiry}',               [\App\Http\Controllers\Admin\EnquiryController::class, 'update'])->name('enquiries.update');
        Route::post('/enquiries/{enquiry}/note',         [\App\Http\Controllers\Admin\EnquiryController::class, 'note'])->name('enquiries.note');
        Route::delete('/enquiries/{enquiry}',            [\App\Http\Controllers\Admin\EnquiryController::class, 'destroy'])->name('enquiries.destroy');

        // Expense book
        Route::get('/expenses',                          [\App\Http\Controllers\Admin\ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses',                         [\App\Http\Controllers\Admin\ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}',             [\App\Http\Controllers\Admin\ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/expenses/{expense}/bill',           [\App\Http\Controllers\Admin\ExpenseController::class, 'bill'])->name('expenses.bill');

        Route::get('/notices',                           [AdminNoticeController::class, 'index'])->name('notices.index');
        Route::post('/notices',                          [AdminNoticeController::class, 'store'])->name('notices.store');
        Route::delete('/notices/{notice}',               [AdminNoticeController::class, 'destroy'])->name('notices.destroy');
        Route::post('/notices/{notice}/pin',             [AdminNoticeController::class, 'togglePin'])->name('notices.pin');

        // Exams & Results
        Route::get('/exams',                             [AdminExamController::class, 'index'])->name('exams.index');
        Route::post('/exams',                            [AdminExamController::class, 'store'])->name('exams.store');
        Route::get('/exams/{exam}',                      [AdminExamController::class, 'show'])->name('exams.show');
        Route::post('/exams/{exam}/results',             [AdminExamController::class, 'saveResults'])->name('exams.results');
        Route::delete('/exams/{exam}',                   [AdminExamController::class, 'destroy'])->name('exams.destroy');

        // Leave Management (Employee leaves)
        Route::get('/leaves',                            [AdminLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves/{leave}/review',            [AdminLeaveController::class, 'review'])->name('leaves.review');

        // Documents (staff)
        Route::get('/documents',                         [AdminDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents/{document}/verify',      [AdminDocumentController::class, 'verify'])->name('documents.verify');
        Route::get('/documents/{document}/view',         [AdminDocumentController::class, 'view'])->name('documents.view');

        // Selfie Attendance view
        Route::get('/self-attendance',                   [AdminSelfAttController::class, 'index'])->name('self_attendance.index');
        Route::get('/self-attendance/{attendance}/selfie',[AdminSelfAttController::class, 'selfie'])->name('self_attendance.selfie');

        // Timetable
        Route::get('/timetable',                         [AdminTimetableController::class, 'index'])->name('timetable.index');
        Route::post('/timetable',                        [AdminTimetableController::class, 'store'])->name('timetable.store');
        Route::delete('/timetable/{timetable}',          [AdminTimetableController::class, 'destroy'])->name('timetable.destroy');
        Route::delete('/timetable/clear/bulk',           [AdminTimetableController::class, 'bulkClear'])->name('timetable.clear');

        // Academic Sessions
        Route::get('/academic-sessions',                  [AdminAcademicSessionController::class, 'index'])->name('academic-sessions.index');
        Route::post('/academic-sessions',                 [AdminAcademicSessionController::class, 'store'])->name('academic-sessions.store');
        Route::post('/academic-sessions/reset',            [AdminAcademicSessionController::class, 'reset'])->name('academic-sessions.reset');
        Route::post('/academic-sessions/{academicSession}/switch', [AdminAcademicSessionController::class, 'switch'])->name('academic-sessions.switch');

        // Promotion
        Route::get('/promotion',                          [AdminPromotionController::class, 'index'])->name('promotion.index');
        Route::post('/promotion',                         [AdminPromotionController::class, 'store'])->name('promotion.store');
    });
