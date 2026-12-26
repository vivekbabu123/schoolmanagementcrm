@extends('layouts.app')
@section('title', 'Student Dashboard')
@section('page_title', 'Dashboard')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Welcome back, {{ $user->name }}</h1>
        <p class="page-header-sub">{{ now()->format('l, d F Y') }} &bull; {{ $institute->name }}</p>
    </div>
    @if(!$stats['marked_today'])
        <a href="{{ route('student.attendance.index') }}" class="btn-add-new">
            <i class="bi bi-camera me-1"></i> Mark Today's Attendance
        </a>
    @else
        <span class="badge-leave-approved"><i class="bi bi-check-circle-fill me-1"></i>Attendance Marked</span>
    @endif
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-green"><i class="bi bi-calendar-check-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['attendance_month'] }}</div><div class="stat-chip-lbl">{{ now()->format('M') }} Present</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-blue"><i class="bi bi-bar-chart-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['attendance_pct'] !== null ? $stats['attendance_pct'].'%' : '—' }}</div><div class="stat-chip-lbl">Attendance Rate</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-amber"><i class="bi bi-file-earmark-pdf-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['materials_count'] }}</div><div class="stat-chip-lbl">Study Materials</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-red"><i class="bi bi-calendar-minus-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['pending_leaves'] }}</div><div class="stat-chip-lbl">Pending Leaves</div></div>
        </div>
    </div>
</div>

@module('homework')
<div class="row g-3 mb-3">
    <div class="col-12">
        @include('homework._today_card', ['items' => $homework, 'link' => route('student.homework.index')])
    </div>
</div>
@endmodule

<div class="row g-3">
    {{-- Quick Actions --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-lightning-fill me-2 text-army"></i>Quick Actions</span>
            </div>
            <div class="dash-chart-body p-3">
                <div class="d-grid gap-2">
                    <a href="{{ route('student.fees.index') }}" class="mod-btn-primary">
                        <i class="bi bi-receipt me-2"></i>My Fees
                    </a>
                    <a href="{{ route('student.exams.index') }}" class="btn-export">
                        <i class="bi bi-bar-chart-fill me-2"></i>Exam Results
                    </a>
                    <a href="{{ route('student.quizzes.index') }}" class="btn-export">
                        <i class="bi bi-patch-question-fill me-2"></i>My Quizzes
                    </a>
                    <a href="{{ route('student.notices.index') }}" class="btn-export">
                        <i class="bi bi-megaphone me-2"></i>Notice Board
                    </a>
                    <a href="{{ route('student.materials.index') }}" class="btn-export">
                        <i class="bi bi-file-earmark-pdf me-2"></i>Study Materials
                    </a>
                    <a href="{{ route('student.attendance.index') }}" class="btn-export">
                        <i class="bi bi-camera me-2"></i>Mark Attendance
                    </a>
                    <a href="{{ route('student.timetable.index') }}" class="btn-export">
                        <i class="bi bi-calendar3 me-2"></i>My Timetable
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Study Materials --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-file-earmark-pdf me-2 text-army"></i>Study Materials</span>
                <a href="{{ route('student.materials.index') }}" class="dash-list-link">View All</a>
            </div>
            <div class="dash-list-body">
                @forelse($recentMaterials as $mat)
                <div class="dash-list-row">
                    <i class="bi {{ $mat->fileIcon() }} {{ $mat->fileIconColor() }} fs-5 flex-shrink-0"></i>
                    <div class="flex-1 overflow-hidden">
                        <div class="tbl-name text-truncate">{{ $mat->title }}</div>
                        <div class="tbl-sub-text">{{ $mat->subject ?? $mat->eduClass->name ?? 'General' }}</div>
                    </div>
                    <a href="{{ route('student.materials.view', $mat) }}" class="att-thumb-btn">View</a>
                </div>
                @empty
                <div class="dash-empty-inline">No materials available yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- My Leave Applications --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-calendar-minus me-2 text-army"></i>My Leaves</span>
                <a href="{{ route('student.leaves.index') }}" class="dash-list-link">All Leaves</a>
            </div>
            <div class="dash-list-body">
                @forelse($myLeaves as $lv)
                <div class="dash-list-row">
                    <div class="flex-1">
                        <div class="tbl-name">{{ ucfirst($lv->leave_type) }} Leave</div>
                        <div class="tbl-sub-text">{{ \Carbon\Carbon::parse($lv->from_date)->format('d M') }} – {{ \Carbon\Carbon::parse($lv->to_date)->format('d M') }} &bull; {{ $lv->total_days }}d</div>
                    </div>
                    <span class="badge-leave-{{ $lv->status }}">{{ ucfirst($lv->status) }}</span>
                </div>
                @empty
                <div class="dash-empty-inline">No leave applications yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection
