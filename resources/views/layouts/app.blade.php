<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — {{ config('app.brand') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}?v={{ filemtime(public_path('assets/css/theme.css')) }}">

    {{-- Apply saved dark mode / mini sidebar before first paint (no flash) --}}
    <script>
        (function () {
            var root = document.documentElement;
            if (localStorage.getItem('panel-theme') === 'dark') {
                root.setAttribute('data-theme', 'dark');
                root.setAttribute('data-bs-theme', 'dark');
            }
            if (localStorage.getItem('panel-sidebar') === 'mini') {
                root.classList.add('sidebar-mini');
            }
        })();
    </script>
</head>
<body class="panel-body" data-org-name="{{ auth()->user()->institute?->name ?? config('app.brand') }}">

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="d-flex" id="wrapper">

    {{-- ── SIDEBAR ──────────────────────────────────────────────── --}}
    <div class="sidebar d-flex flex-column position-sticky top-0 vh-100" id="sidebar">

        {{-- Brand --}}
        <div class="sidebar-brand px-3 d-flex align-items-center">
            <div class="d-flex align-items-center gap-2 w-100">
                @php $brandSchool = auth()->user()->institute; @endphp
                @if($brandSchool?->logo)
                    <img src="{{ $brandSchool->logoUrl() }}" alt="" class="nav-logo-img">
                @else
                    <div class="nav-logo-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                @endif
                <div class="sidebar-brand-text">
                    {{-- A school sees its own name; the platform name is for the SuperAdmin. --}}
                    <div class="sidebar-brand-name {{ $brandSchool ? 'is-school' : '' }}" title="{{ $brandSchool?->name }}">{{ $brandSchool?->name ?? config('app.brand') }}</div>
                    @if(auth()->user()->institute)
                        <div class="sidebar-type-label">{{ auth()->user()->institute->typeLabel() }}</div>
                    @elseif(auth()->user()->isSuperAdmin())
                        <div class="sidebar-type-label">Super Admin</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-grow-1 py-2 overflow-y-auto">
            <ul class="nav flex-column">

                {{-- ── SUPER ADMIN ── --}}
                @if(auth()->user()->isSuperAdmin())
                    <li class="sidebar-section-label">Main</li>
                    <li class="nav-item">
                        <a href="{{ route('superadmin.dashboard') }}"
                           class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="sidebar-section-label">Management</li>
                    <li class="nav-item">
                        <a href="{{ route('superadmin.institutes.index') }}"
                           class="nav-link {{ request()->routeIs('superadmin.institutes.*') ? 'active' : '' }}">
                            <i class="bi bi-building me-2"></i> Institutes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('superadmin.plans.index') }}"
                           class="nav-link {{ request()->routeIs('superadmin.plans.*') ? 'active' : '' }}">
                            <i class="bi bi-gem me-2"></i> Plans
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('superadmin.sessions.index') }}"
                           class="nav-link {{ request()->routeIs('superadmin.sessions.*') ? 'active' : '' }}">
                            <i class="bi bi-broadcast me-2"></i> Live sessions
                        </a>
                    </li>
                    <li class="sidebar-section-label">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('profile.index') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-circle me-2"></i> My Profile
                        </a>
                    </li>

                {{-- ── ADMIN ── --}}
                @elseif(auth()->user()->isAdmin())
                    <li class="sidebar-section-label">Main</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}"
                           class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="sidebar-section-label sidebar-step"><span class="sidebar-step-num">1</span>School setup</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.school.edit') }}"
                           class="nav-link {{ request()->routeIs('admin.school.*') ? 'active' : '' }}">
                            <i class="bi bi-building-gear me-2"></i> School Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.academic-sessions.index') }}"
                           class="nav-link {{ request()->routeIs('admin.academic-sessions.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-range me-2"></i> Academic Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.classes.index') }}"
                           class="nav-link {{ request()->routeIs('admin.classes.*') ? 'active' : '' }}">
                            <i class="bi bi-collection me-2"></i> Classes
                        </a>
                    </li>
                    @module('timetable')
                    <li class="nav-item">
                        <a href="{{ route('admin.timetable.index') }}"
                           class="nav-link {{ request()->routeIs('admin.timetable.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar3 me-2"></i> Timetable
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label sidebar-step"><span class="sidebar-step-num">2</span>People</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index', ['role' => 'teacher']) }}"
                           class="nav-link {{ request()->routeIs('admin.users.index', 'admin.users.create') && request('role') === 'teacher' ? 'active' : '' }}">
                            <i class="bi bi-person-workspace me-2"></i> Teachers
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index', ['role' => 'student']) }}"
                           class="nav-link {{ request()->routeIs('admin.users.index', 'admin.users.create') && request('role') === 'student' ? 'active' : '' }}">
                            <i class="bi bi-mortarboard me-2"></i> Students
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index', ['role' => 'parent']) }}"
                           class="nav-link {{ request()->routeIs('admin.users.index', 'admin.users.create') && request('role') === 'parent' ? 'active' : '' }}">
                            <i class="bi bi-people-fill me-2"></i> Parents
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index', ['role' => 'employee']) }}"
                           class="nav-link {{ request()->routeIs('admin.users.index', 'admin.users.create') && request('role') === 'employee' ? 'active' : '' }}">
                            <i class="bi bi-briefcase me-2"></i> Employees
                        </a>
                    </li>
                    @module('enquiries')
                    <li class="nav-item">
                        <a href="{{ route('admin.enquiries.index') }}"
                           class="nav-link {{ request()->routeIs('admin.enquiries.*') ? 'active' : '' }}">
                            <i class="bi bi-person-lines-fill me-2"></i> Enquiries
                            @if($sidebarDueEnquiries > 0)
                                <span class="sidebar-badge">{{ $sidebarDueEnquiries }}</span>
                            @endif
                        </a>
                    </li>
                    @endmodule
                    @module('id_cards')
                    <li class="nav-item">
                        <a href="{{ route('admin.id-cards.index') }}"
                           class="nav-link {{ request()->routeIs('admin.id-cards.*', 'admin.certificates.*') ? 'active' : '' }}">
                            <i class="bi bi-person-vcard me-2"></i> ID Cards & Certificates
                        </a>
                    </li>
                    @endmodule
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index') }}"
                           class="nav-link {{ request()->routeIs('admin.users.*') && ! (request()->routeIs('admin.users.index', 'admin.users.create') && in_array(request('role'), ['teacher', 'student', 'employee', 'parent'], true)) ? 'active' : '' }}">
                            <i class="bi bi-people me-2"></i> All Users
                        </a>
                    </li>
                    @module('documents')
                    <li class="nav-item">
                        <a href="{{ route('admin.documents.index') }}"
                           class="nav-link {{ request()->routeIs('admin.documents.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-check me-2"></i> Staff Documents
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label sidebar-step"><span class="sidebar-step-num">3</span>Daily work</li>
                    @module('attendance')
                    <li class="nav-item">
                        <a href="{{ route('admin.attendance.index') }}"
                           class="nav-link {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-check me-2"></i> Attendance
                        </a>
                    </li>
                    @endmodule
                    @module('selfie_attendance')
                    <li class="nav-item">
                        <a href="{{ route('admin.self_attendance.index') }}"
                           class="nav-link {{ request()->routeIs('admin.self_attendance.*') ? 'active' : '' }}">
                            <i class="bi bi-camera me-2"></i> Selfie Attendance
                        </a>
                    </li>
                    @endmodule
                    @module('leaves')
                    <li class="nav-item">
                        <a href="{{ route('admin.leaves.index') }}"
                           class="nav-link {{ request()->routeIs('admin.leaves.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-minus me-2"></i> Leave Requests
                            @if($sidebarPendingLeaves > 0)
                                <span class="sidebar-badge">{{ $sidebarPendingLeaves }}</span>
                            @endif
                        </a>
                    </li>
                    @endmodule
                    @module('homework')
                    <li class="nav-item">
                        <a href="{{ route('admin.homework.index') }}"
                           class="nav-link {{ request()->routeIs('admin.homework.*') ? 'active' : '' }}">
                            <i class="bi bi-journal-check me-2"></i> Homework
                        </a>
                    </li>
                    @endmodule
                    @module('notices')
                    <li class="nav-item">
                        <a href="{{ route('admin.notices.index') }}"
                           class="nav-link {{ request()->routeIs('admin.notices.*') ? 'active' : '' }}">
                            <i class="bi bi-megaphone me-2"></i> Notice Board
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label sidebar-step"><span class="sidebar-step-num">4</span>Exams & results</li>
                    @module('exams')
                    <li class="nav-item">
                        <a href="{{ route('admin.exams.index') }}"
                           class="nav-link {{ request()->routeIs('admin.exams.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check me-2"></i> Exams
                        </a>
                    </li>
                    @endmodule
                    <li class="nav-item">
                        <a href="{{ route('admin.promotion.index') }}"
                           class="nav-link {{ request()->routeIs('admin.promotion.*') ? 'active' : '' }}">
                            <i class="bi bi-arrow-up-right-circle me-2"></i> Promote Students
                        </a>
                    </li>
                    <li class="sidebar-section-label sidebar-step"><span class="sidebar-step-num">5</span>Fees & salary</li>
                    @module('fees')
                    <li class="nav-item">
                        <a href="{{ route('admin.fees.index') }}"
                           class="nav-link {{ request()->routeIs('admin.fees.*') ? 'active' : '' }}">
                            <i class="bi bi-cash-coin me-2"></i> Fees
                        </a>
                    </li>
                    @if($sidebarPendingUpi > 0 || auth()->user()->institute?->upi_id)
                    <li class="nav-item">
                        <a href="{{ route('admin.fees.upi.index') }}"
                           class="nav-link {{ request()->routeIs('admin.fees.upi.*') ? 'active' : '' }}">
                            <i class="bi bi-qr-code me-2"></i> UPI Payments
                            @if($sidebarPendingUpi > 0)
                                <span class="sidebar-badge">{{ $sidebarPendingUpi }}</span>
                            @endif
                        </a>
                    </li>
                    @endif
                    @endmodule
                    @module('salaries')
                    <li class="nav-item">
                        <a href="{{ route('admin.salaries.index') }}"
                           class="nav-link {{ request()->routeIs('admin.salaries.*') ? 'active' : '' }}">
                            <i class="bi bi-wallet2 me-2"></i> Salaries
                        </a>
                    </li>
                    @endmodule
                    @module('expenses')
                    <li class="nav-item">
                        <a href="{{ route('admin.expenses.index') }}"
                           class="nav-link {{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}">
                            <i class="bi bi-wallet me-2"></i> Expense Book
                        </a>
                    </li>
                    @endmodule
                    @module('reports')
                    <li class="nav-item">
                        <a href="{{ route('admin.reports.index') }}"
                           class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line me-2"></i> Reports
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('profile.index') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-circle me-2"></i> My Profile
                        </a>
                    </li>

                {{-- ── TEACHER ── --}}
                @elseif(auth()->user()->isTeacher())
                    <li class="sidebar-section-label">Main</li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.dashboard') }}"
                           class="nav-link {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="sidebar-section-label">Teaching</li>
                    @module('homework')
                    <li class="nav-item">
                        <a href="{{ route('teacher.homework.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.homework.*') ? 'active' : '' }}">
                            <i class="bi bi-journal-check me-2"></i> Homework
                        </a>
                    </li>
                    @endmodule
                    @module('learning')
                    <li class="nav-item">
                        <a href="{{ route('teacher.videos.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.videos.*') ? 'active' : '' }}">
                            <i class="bi bi-camera-video me-2"></i> Video Lectures
                        </a>
                    </li>
                    @endmodule
                    @module('learning')
                    <li class="nav-item">
                        <a href="{{ route('teacher.materials.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.materials.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-pdf me-2"></i> Study Materials
                        </a>
                    </li>
                    @endmodule
                    @module('documents')
                    <li class="nav-item">
                        <a href="{{ route('teacher.documents.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.documents.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-check me-2"></i> My Documents
                        </a>
                    </li>
                    @endmodule
                    @module('attendance')
                    <li class="nav-item">
                        <a href="{{ route('teacher.class-attendance.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.class-attendance.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-check me-2"></i> Class Attendance
                        </a>
                    </li>
                    @endmodule
                    @module('selfie_attendance')
                    <li class="nav-item">
                        <a href="{{ route('teacher.attendance.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.attendance.*') ? 'active' : '' }}">
                            <i class="bi bi-camera me-2"></i> My Attendance (Selfie)
                        </a>
                    </li>
                    @endmodule
                    @module('leaves')
                    <li class="nav-item">
                        <a href="{{ route('teacher.leaves.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.leaves.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-minus me-2"></i> Leave Requests
                            @if($sidebarPendingLeaves > 0)
                                <span class="sidebar-badge">{{ $sidebarPendingLeaves }}</span>
                            @endif
                        </a>
                    </li>
                    @endmodule
                    @module('quizzes')
                    <li class="nav-item">
                        <a href="{{ route('teacher.quizzes.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.quizzes.*') ? 'active' : '' }}">
                            <i class="bi bi-patch-question me-2"></i> Quizzes
                        </a>
                    </li>
                    @endmodule
                    @module('timetable')
                    <li class="nav-item">
                        <a href="{{ route('teacher.timetable.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.timetable.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar3 me-2"></i> My Timetable
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Communication</li>
                    @module('notices')
                    <li class="nav-item">
                        <a href="{{ route('teacher.notices.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.notices.*') ? 'active' : '' }}">
                            <i class="bi bi-megaphone me-2"></i> Notice Board
                        </a>
                    </li>
                    @endmodule
                    @module('parent_tasks')
                    <li class="nav-item">
                        <a href="{{ route('teacher.tasks.index') }}"
                           class="nav-link {{ request()->routeIs('teacher.tasks.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-plus me-2"></i> Parent Tasks
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('profile.index') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-circle me-2"></i> My Profile
                        </a>
                    </li>

                {{-- ── STUDENT ── --}}
                @elseif(auth()->user()->isStudent())
                    <li class="sidebar-section-label">Main</li>
                    <li class="nav-item">
                        <a href="{{ route('student.dashboard') }}"
                           class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="sidebar-section-label">Learning</li>
                    @module('homework')
                    <li class="nav-item">
                        <a href="{{ route('student.homework.index') }}"
                           class="nav-link {{ request()->routeIs('student.homework.*') ? 'active' : '' }}">
                            <i class="bi bi-journal-check me-2"></i> Homework
                        </a>
                    </li>
                    @endmodule
                    @module('learning')
                    <li class="nav-item">
                        <a href="{{ route('student.videos.index') }}"
                           class="nav-link {{ request()->routeIs('student.videos.*') ? 'active' : '' }}">
                            <i class="bi bi-camera-video me-2"></i> Video Lectures
                        </a>
                    </li>
                    @endmodule
                    @module('learning')
                    <li class="nav-item">
                        <a href="{{ route('student.materials.index') }}"
                           class="nav-link {{ request()->routeIs('student.materials.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-pdf me-2"></i> Study Material
                        </a>
                    </li>
                    @endmodule
                    @module('documents')
                    <li class="nav-item">
                        <a href="{{ route('student.documents.index') }}"
                           class="nav-link {{ request()->routeIs('student.documents.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-check me-2"></i> My Documents
                        </a>
                    </li>
                    @endmodule
                    @module('selfie_attendance')
                    <li class="nav-item">
                        <a href="{{ route('student.attendance.index') }}"
                           class="nav-link {{ request()->routeIs('student.attendance.*') ? 'active' : '' }}">
                            <i class="bi bi-camera me-2"></i> Mark Attendance
                        </a>
                    </li>
                    @endmodule
                    @module('leaves')
                    <li class="nav-item">
                        <a href="{{ route('student.leaves.index') }}"
                           class="nav-link {{ request()->routeIs('student.leaves.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-minus me-2"></i> Leave
                        </a>
                    </li>
                    @endmodule
                    @module('quizzes')
                    <li class="nav-item">
                        <a href="{{ route('student.quizzes.index') }}"
                           class="nav-link {{ request()->routeIs('student.quizzes.*') ? 'active' : '' }}">
                            <i class="bi bi-patch-question me-2"></i> Quizzes
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Finance</li>
                    @module('fees')
                    <li class="nav-item">
                        <a href="{{ route('student.fees.index') }}"
                           class="nav-link {{ request()->routeIs('student.fees.*') ? 'active' : '' }}">
                            <i class="bi bi-cash-coin me-2"></i> My Fees
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Academic</li>
                    @module('timetable')
                    <li class="nav-item">
                        <a href="{{ route('student.timetable.index') }}"
                           class="nav-link {{ request()->routeIs('student.timetable.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar3 me-2"></i> My Timetable
                        </a>
                    </li>
                    @endmodule
                    @module('exams')
                    <li class="nav-item">
                        <a href="{{ route('student.exams.index') }}"
                           class="nav-link {{ request()->routeIs('student.exams.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check me-2"></i> Exam Results
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Communication</li>
                    @module('notices')
                    <li class="nav-item">
                        <a href="{{ route('student.notices.index') }}"
                           class="nav-link {{ request()->routeIs('student.notices.*') ? 'active' : '' }}">
                            <i class="bi bi-megaphone me-2"></i> Notice Board
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('profile.index') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-circle me-2"></i> My Profile
                        </a>
                    </li>

                {{-- ── EMPLOYEE ── --}}
                @elseif(auth()->user()->isEmployee())
                    <li class="sidebar-section-label">Main</li>
                    <li class="nav-item">
                        <a href="{{ route('employee.dashboard') }}"
                           class="nav-link {{ request()->routeIs('employee.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="sidebar-section-label">My Account</li>
                    @module('selfie_attendance')
                    <li class="nav-item">
                        <a href="{{ route('employee.attendance.index') }}"
                           class="nav-link {{ request()->routeIs('employee.attendance.*') ? 'active' : '' }}">
                            <i class="bi bi-camera me-2"></i> Mark Attendance
                        </a>
                    </li>
                    @endmodule
                    @module('leaves')
                    <li class="nav-item">
                        <a href="{{ route('employee.leaves.index') }}"
                           class="nav-link {{ request()->routeIs('employee.leaves.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-minus me-2"></i> Leave
                        </a>
                    </li>
                    @endmodule
                    @module('salaries')
                    <li class="nav-item">
                        <a href="{{ route('employee.salaries.index') }}"
                           class="nav-link {{ request()->routeIs('employee.salaries.*') ? 'active' : '' }}">
                            <i class="bi bi-wallet2 me-2"></i> My Salary
                        </a>
                    </li>
                    @endmodule
                    @module('documents')
                    <li class="nav-item">
                        <a href="{{ route('employee.documents.index') }}"
                           class="nav-link {{ request()->routeIs('employee.documents.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-check me-2"></i> My Documents
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('profile.index') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-circle me-2"></i> My Profile
                        </a>
                    </li>

                {{-- ── GUARDIAN (PARENT) ── --}}
                @elseif(auth()->user()->isGuardian())
                    <li class="sidebar-section-label">Main</li>
                    <li class="nav-item">
                        <a href="{{ route('guardian.dashboard') }}"
                           class="nav-link {{ request()->routeIs('guardian.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="sidebar-section-label">My Child</li>
                    <li class="nav-item">
                        <a href="{{ route('guardian.dashboard') }}"
                           class="nav-link {{ request()->routeIs('guardian.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-mortarboard me-2"></i> Child Overview
                        </a>
                    </li>
                    @module('homework')
                    <li class="nav-item">
                        <a href="{{ route('guardian.homework.index') }}"
                           class="nav-link {{ request()->routeIs('guardian.homework.*') ? 'active' : '' }}">
                            <i class="bi bi-journal-check me-2"></i> Homework
                        </a>
                    </li>
                    @endmodule
                    @module('notices')
                    <li class="nav-item">
                        <a href="{{ route('guardian.notices') }}"
                           class="nav-link {{ request()->routeIs('guardian.notices') ? 'active' : '' }}">
                            <i class="bi bi-megaphone me-2"></i> Notice Board
                        </a>
                    </li>
                    @endmodule
                    @module('parent_tasks')
                    <li class="nav-item">
                        <a href="{{ route('guardian.tasks.index') }}"
                           class="nav-link {{ request()->routeIs('guardian.tasks.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check me-2"></i> Tasks
                            @if($sidebarPendingTasks > 0)
                                <span class="sidebar-badge">{{ $sidebarPendingTasks }}</span>
                            @endif
                        </a>
                    </li>
                    @endmodule
                    <li class="sidebar-section-label">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('profile.index') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-circle me-2"></i> My Profile
                        </a>
                    </li>
                @endif

            </ul>
        </nav>

        {{-- User info --}}
        <div class="sidebar-user px-3 py-3">
            <div class="d-flex align-items-center gap-2">
                <div class="avatar-circle bg-{{ auth()->user()->role->avatarColor() }}">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="sidebar-user-text overflow-hidden">
                    <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                    <div class="sidebar-user-role">{{ auth()->user()->roleLabel() }}</div>
                </div>
            </div>
        </div>
    </div>
    {{-- ── END SIDEBAR ──────────────────────────────────────────── --}}

    {{-- ── PAGE CONTENT ─────────────────────────────────────────── --}}
    <div class="flex-grow-1 d-flex flex-column" id="page-content">

        {{-- Topbar --}}
        <nav class="topbar d-flex align-items-center px-4 sticky-top">
            <button type="button" class="topbar-icon-btn d-lg-none me-3" id="sidebarToggle" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
            <button type="button" class="topbar-icon-btn d-none d-lg-inline-flex me-3" id="sidebarCollapse" aria-label="Collapse menu" title="Collapse menu">
                <i class="bi bi-list"></i>
            </button>

            <div class="d-none d-md-block">
                <span class="topbar-page-title">@yield('page_title', 'Dashboard')</span>
            </div>

            <div class="ms-auto d-flex align-items-center gap-3">
                <button type="button" class="topbar-icon-btn" id="themeToggle" aria-label="Toggle dark mode" title="Light / Dark">
                    <i class="bi bi-moon-stars theme-icon-light"></i>
                    <i class="bi bi-sun theme-icon-dark"></i>
                </button>

                @if(auth()->user()->institute)
                    <span class="{{ auth()->user()->institute->typeBadgeClass() }} d-none d-md-inline-block">
                        <i class="bi {{ auth()->user()->institute->typeIcon() }} me-1"></i>
                        {{ auth()->user()->institute->name }}
                    </span>
                @endif

                @if(auth()->user()->isAdmin() && $sidebarCurrentSession)
                    <div class="dropdown">
                        <button class="btn btn-sm dropdown-toggle d-flex align-items-center gap-1 {{ $sidebarViewingSession ? 'btn-warning' : 'btn-outline-secondary' }}"
                                data-bs-toggle="dropdown">
                            <i class="bi bi-calendar-range"></i>
                            <span class="d-none d-md-inline">
                                {{ $sidebarViewingSession ? 'Viewing '.$sidebarViewingSession->label : $sidebarCurrentSession->label }}
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">Academic Session</h6></li>
                            @if($sidebarViewingSession)
                                <li>
                                    <div class="px-3 py-1 small text-muted">
                                        Browsing historical data. New records still go into {{ $sidebarCurrentSession->label }}.
                                    </div>
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('admin.academic-sessions.reset') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">
                                            <i class="bi bi-arrow-counterclockwise me-2"></i>Back to current ({{ $sidebarCurrentSession->label }})
                                        </button>
                                    </form>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            @endif
                            @foreach($sidebarAllSessions as $s)
                                <li>
                                    <form method="POST" action="{{ route('admin.academic-sessions.switch', $s) }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between"
                                                {{ ($sidebarViewingSession?->id ?? $sidebarCurrentSession->id) === $s->id ? 'disabled' : '' }}>
                                            {{ $s->label }}
                                            @if($s->is_current)<span class="badge bg-success ms-2">Current</span>@endif
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a href="{{ route('admin.academic-sessions.index') }}" class="dropdown-item">
                                    <i class="bi bi-gear me-2"></i>Manage Sessions
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <div class="dropdown">
                    <button class="topbar-user-btn dropdown-toggle" data-bs-toggle="dropdown">
                        <span class="topbar-user-info d-none d-md-flex">
                            <span class="topbar-user-name">{{ auth()->user()->name }}</span>
                            <span class="topbar-user-role">{{ auth()->user()->roleLabel() }}</span>
                        </span>
                        <i class="bi bi-chevron-down topbar-user-caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                        <li>
                            <div class="px-3 py-2">
                                <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                                <div class="text-muted text-xs">{{ auth()->user()->email }}</div>
                                <div class="text-muted text-xs">Login ID: {{ auth()->user()->username }}</div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profile.index') }}">
                                <i class="bi bi-person-circle me-2"></i>My Profile
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        {{-- Main content --}}
        <main class="flex-grow-1 p-3 p-md-4">
            {{-- Sent back here from a module the institute's plan doesn't include --}}
            @if(session('module_locked'))
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-lock"></i><div>{{ session('module_locked') }}</div>
                </div>
            @endif

            {{-- Plan ending soon: warn the admin on every page for the last 15 days --}}
            @php $planDays = auth()->user()->isAdmin() ? auth()->user()->institute?->planDaysLeft() : null; @endphp
            @if($planDays !== null && $planDays >= 0 && $planDays <= 15)
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-hourglass-split"></i>
                    <div>
                        Your <strong>{{ auth()->user()->institute->plan?->name }}</strong> plan
                        {{ $planDays === 0 ? 'ends today' : 'ends in '.$planDays.' day(s)' }}
                        ({{ auth()->user()->institute->plan_expires_at->format('d M Y') }}).
                        After that, nobody at your institute can use the dashboard until it is renewed.
                        @if(config('app.support_phone')) Call <strong>{{ config('app.support_phone') }}</strong> to renew. @endif
                    </div>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="panel-footer">© {{ date('Y') }} {{ auth()->user()->institute?->name ?? config('app.brand') }}. All rights reserved.</footer>

    </div>
    {{-- ── END PAGE CONTENT ─────────────────────────────────────── --}}

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/table-tools.js') }}?v={{ filemtime(public_path('assets/js/table-tools.js')) }}"></script>
@stack('scripts')
<script>
    const sidebar   = document.getElementById('sidebar');
    const backdrop  = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');

    function openSidebar()  { sidebar.classList.add('sidebar-open');    backdrop.classList.add('show'); }
    function closeSidebar() { sidebar.classList.remove('sidebar-open'); backdrop.classList.remove('show'); }

    if (toggleBtn) toggleBtn.addEventListener('click', () => {
        sidebar.classList.contains('sidebar-open') ? closeSidebar() : openSidebar();
    });
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Desktop: collapse sidebar to icons only (remembered per browser)
    const collapseBtn = document.getElementById('sidebarCollapse');
    if (collapseBtn) collapseBtn.addEventListener('click', () => {
        const mini = document.documentElement.classList.toggle('sidebar-mini');
        localStorage.setItem('panel-sidebar', mini ? 'mini' : 'full');
    });

    // Light / dark mode (remembered per browser)
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) themeBtn.addEventListener('click', () => {
        const root = document.documentElement;
        const dark = root.getAttribute('data-theme') !== 'dark';
        root.setAttribute('data-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        localStorage.setItem('panel-theme', dark ? 'dark' : 'light');
        document.dispatchEvent(new CustomEvent('panel-theme-change', { detail: { dark } }));
    });
</script>
</body>
</html>
