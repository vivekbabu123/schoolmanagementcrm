@extends('layouts.app')
@section('title', 'Teacher Dashboard')
@section('page_title', 'Dashboard')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Welcome back, {{ $user->name }}</h1>
        <p class="page-header-sub">{{ now()->format('l, d F Y') }} &bull; {{ $institute->name }}</p>
    </div>
    @if(!$stats['marked_today'])
        <a href="{{ route('teacher.attendance.index') }}" class="btn-add-new">
            <i class="bi bi-camera me-1"></i> Mark Today's Attendance
        </a>
    @else
        <span class="badge-leave-approved fs-small"><i class="bi bi-check-circle-fill me-1"></i>Attendance Marked</span>
    @endif
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

{{-- Stats Row --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-blue"><i class="bi bi-people-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['total_students'] }}</div><div class="stat-chip-lbl">Total Students</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-green"><i class="bi bi-file-earmark-pdf-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['my_materials'] }}</div><div class="stat-chip-lbl">My Materials</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-amber"><i class="bi bi-calendar-minus-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['pending_leaves'] }}</div><div class="stat-chip-lbl">Pending Leaves</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-green"><i class="bi bi-calendar-check-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['attendance_month'] }}</div><div class="stat-chip-lbl">{{ now()->format('M') }} Present</div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Quick Actions --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-lightning-fill me-2 text-army"></i>Quick Actions</span>
            </div>
            <div class="dash-chart-body p-3">
                <div class="d-grid gap-2">
                    <a href="{{ route('teacher.quizzes.create') }}" class="mod-btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>Create Quiz
                    </a>
                    <a href="{{ route('teacher.notices.index') }}" class="btn-export">
                        <i class="bi bi-megaphone me-2"></i>Notice Board
                    </a>
                    <a href="{{ route('teacher.timetable.index') }}" class="btn-export">
                        <i class="bi bi-calendar3 me-2"></i>My Timetable
                    </a>
                    <a href="{{ route('teacher.materials.index') }}" class="btn-export">
                        <i class="bi bi-upload me-2"></i>Upload Material
                    </a>
                    <a href="{{ route('teacher.leaves.index') }}" class="btn-export">
                        <i class="bi bi-calendar-minus me-2"></i>Student Leaves
                        @if($stats['pending_leaves'] > 0)
                            <span class="sidebar-badge ms-auto">{{ $stats['pending_leaves'] }}</span>
                        @endif
                    </a>
                    <a href="{{ route('teacher.attendance.index') }}" class="btn-export">
                        <i class="bi bi-camera me-2"></i>My Attendance
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Materials --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-file-earmark-pdf me-2 text-army"></i>Recent Materials</span>
                <a href="{{ route('teacher.materials.index') }}" class="dash-list-link">View All</a>
            </div>
            <div class="dash-list-body">
                @forelse($recentMaterials as $mat)
                <div class="dash-list-row">
                    <i class="bi {{ $mat->fileIcon() }} {{ $mat->fileIconColor() }} fs-5 flex-shrink-0"></i>
                    <div class="flex-1 overflow-hidden">
                        <div class="tbl-name text-truncate">{{ $mat->title }}</div>
                        <div class="tbl-sub-text">{{ $mat->eduClass->name ?? 'All Classes' }}</div>
                    </div>
                    <span class="mat-type-chip mat-type-{{ $mat->file_type }}">{{ strtoupper($mat->file_type) }}</span>
                </div>
                @empty
                <div class="dash-empty-inline">No materials uploaded yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Pending Leave Requests --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-calendar-minus me-2 text-army"></i>Leave Requests</span>
                <a href="{{ route('teacher.leaves.index') }}" class="dash-list-link">Review All</a>
            </div>
            <div class="dash-list-body">
                @forelse($pendingLeaves as $lv)
                <div class="dash-list-row">
                    <div class="tbl-avatar tbl-avatar-army flex-shrink-0">{{ strtoupper(substr($lv->applicant->name??'?',0,1)) }}</div>
                    <div class="flex-1 overflow-hidden">
                        <div class="tbl-name">{{ $lv->applicant->name ?? '—' }}</div>
                        <div class="tbl-sub-text">{{ \Carbon\Carbon::parse($lv->from_date)->format('d M') }} – {{ \Carbon\Carbon::parse($lv->to_date)->format('d M') }} &bull; {{ $lv->total_days }}d</div>
                    </div>
                    <span class="badge-leave-pending">Pending</span>
                </div>
                @empty
                <div class="dash-empty-inline"><i class="bi bi-check-circle-fill text-success me-1"></i>No pending requests.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection
