<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SuperAdmin\DashboardController  as SuperAdminDashboard;
use App\Http\Controllers\SuperAdmin\InstituteController;
use App\Http\Controllers\SuperAdmin\UserController       as SuperAdminUserController;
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
use App\Http\Controllers\Teacher\VideoController         as TeacherVideoController;
use App\Http\Controllers\Teacher\DocumentController      as TeacherDocumentController;
use App\Http\Controllers\Teacher\SelfAttendanceController as TeacherSelfAttController;
use App\Http\Controllers\Student\DocumentController      as StudentDocumentController;
use App\Http\Controllers\Student\SelfAttendanceController as StudentSelfAttController;
use App\Http\Controllers\Employee\SelfAttendanceController as EmployeeSelfAttController;
use App\Http\Controllers\Teacher\LeaveController         as TeacherLeaveController;
use App\Http\Controllers\Student\LeaveController         as StudentLeaveController;
use App\Http\Controllers\Employee\LeaveController        as EmployeeLeaveController;
use App\Http\Controllers\Teacher\MaterialController      as TeacherMaterialController;
use App\Http\Controllers\Student\MaterialController      as StudentMaterialController;
use App\Http\Controllers\Student\VideoController         as StudentVideoController;
use App\Http\Controllers\Teacher\DashboardController     as TeacherDashboard;
use App\Http\Controllers\Student\DashboardController     as StudentDashboard;
use App\Http\Controllers\Employee\DashboardController    as EmployeeDashboard;
use App\Http\Controllers\Guardian\DashboardController    as GuardianDashboard;
use App\Http\Controllers\Teacher\NoticeController        as TeacherNoticeController;
use App\Http\Controllers\Teacher\TaskController          as TeacherTaskController;
use App\Http\Controllers\Guardian\TaskController         as GuardianTaskController;
use App\Http\Controllers\Teacher\QuizController          as TeacherQuizController;
use App\Http\Controllers\Student\FeeController           as StudentFeeController;
use App\Http\Controllers\Student\ExamController          as StudentExamController;
use App\Http\Controllers\Student\NoticeController        as StudentNoticeController;
use App\Http\Controllers\Student\QuizController          as StudentQuizController;
use App\Http\Controllers\Employee\SalaryController       as EmployeeSalaryController;
use App\Http\Controllers\Employee\DocumentController     as EmployeeDocumentController;
use App\Http\Controllers\Guardian\ChildController        as GuardianChildController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\TimetableController       as AdminTimetableController;
use App\Http\Controllers\Teacher\TimetableController     as TeacherTimetableController;
use App\Http\Controllers\Student\TimetableController     as StudentTimetableController;


Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');


Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',  [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


Route::get('/register',  [RegisterController::class, 'showForm'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->name('register.store');


Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboard::class, 'index'])->name('dashboard');

        Route::resource('institutes', InstituteController::class)->except(['create', 'store']);

        Route::post('institutes/{institute}/users',
            [SuperAdminUserController::class, 'store'])->name('institutes.users.store');

        Route::delete('institutes/{institute}/users/{user}',
            [SuperAdminUserController::class, 'destroy'])->name('institutes.users.destroy');
    });


Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

        Route::get('/users',              [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/export',       [AdminUserController::class, 'export'])->name('users.export');
        Route::post('/users/import',      [AdminUserController::class, 'import'])->name('users.import');
        Route::get('/users/create',       [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users',             [AdminUserController::class, 'store'])->name('users.store');
        Route::delete('/users/{user}',    [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Class & Section management
        Route::get('/classes',                                         [AdminClassController::class, 'index'])->name('classes.index');
        Route::get('/classes/create',                                  [AdminClassController::class, 'create'])->name('classes.create');
        Route::post('/classes',                                        [AdminClassController::class, 'store'])->name('classes.store');
        Route::get('/classes/{class}',                                 [AdminClassController::class, 'show'])->name('classes.show');
        Route::delete('/classes/{class}',                              [AdminClassController::class, 'destroy'])->name('classes.destroy');
        Route::post('/classes/{class}/sections',                       [AdminClassController::class, 'storeSection'])->name('classes.sections.store');
        Route::delete('/classes/{class}/sections/{section}',          [AdminClassController::class, 'destroySection'])->name('classes.sections.destroy');

        // Fee Management
        Route::get('/fees',                              [AdminFeeController::class, 'index'])->name('fees.index');
        Route::post('/fees',                             [AdminFeeController::class, 'store'])->name('fees.store');
        Route::get('/fees/{fee}',                        [AdminFeeController::class, 'show'])->name('fees.show');
        Route::delete('/fees/{fee}',                     [AdminFeeController::class, 'destroy'])->name('fees.destroy');
        Route::post('/fees/{fee}/generate',              [AdminFeeController::class, 'generate'])->name('fees.generate');
        Route::post('/fees/collections/{collection}/collect', [AdminFeeController::class, 'collect'])->name('fees.collect');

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
    });


// ── PROFILE (all authenticated users) ────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
    Route::patch('/profile',        [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password',[ProfileController::class, 'password'])->name('profile.password');
});

//  Teacher 
Route::middleware(['auth', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::get('/dashboard', [TeacherDashboard::class, 'index'])->name('dashboard');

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


Route::middleware(['auth', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboard::class, 'index'])->name('dashboard');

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


Route::middleware(['auth', 'role:employee'])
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


Route::middleware(['auth', 'role:parent'])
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




