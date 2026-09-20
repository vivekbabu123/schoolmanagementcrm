@extends('layouts.app')
@section('title', 'Employee Dashboard')
@section('page_title', 'Dashboard')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Welcome back, {{ $user->name }}</h1>
        <p class="page-header-sub">{{ now()->format('l, d F Y') }} &bull; {{ $institute->name }}</p>
    </div>
    @if(!$stats['marked_today'])
        <a href="{{ route('employee.attendance.index') }}" class="btn-add-new">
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
            <div><div class="stat-chip-val">{{ $stats['attendance_pct'] }}%</div><div class="stat-chip-lbl">Attendance Rate</div></div>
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
            <div class="stat-chip-icon chip-icon-green"><i class="bi bi-file-earmark-check-fill"></i></div>
            <div><div class="stat-chip-val">{{ $stats['documents_count'] }}</div><div class="stat-chip-lbl">My Documents</div></div>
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
                    <a href="{{ route('employee.salaries.index') }}" class="mod-btn-primary">
                        <i class="bi bi-wallet2 me-2"></i>My Salary
                    </a>
                    <a href="{{ route('employee.documents.index') }}" class="btn-export">
                        <i class="bi bi-file-earmark-check me-2"></i>My Documents
                    </a>
                    <a href="{{ route('employee.attendance.index') }}" class="btn-export">
                        <i class="bi bi-camera me-2"></i>Mark Attendance
                    </a>
                    <a href="{{ route('employee.leaves.index') }}" class="btn-export">
                        <i class="bi bi-calendar-minus me-2"></i>Apply for Leave
                    </a>
                </div>
            </div>
        </div>

        {{-- Last Salary --}}
        @if($lastSalary)
        <div class="dash-chart-card mt-3">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-wallet2 me-2 text-army"></i>Last Salary</span>
            </div>
            <div class="dash-chart-body p-3">
                <div class="dash-list-row">
                    <div class="flex-1">
                        <div class="tbl-name">{{ $lastSalary->monthLabel() }} {{ $lastSalary->year }}</div>
                        <div class="tbl-sub-text">Paid on {{ $lastSalary->paid_date?->format('d M Y') ?? '—' }}</div>
                    </div>
                    <div class="fw-bold text-army">₹{{ number_format($lastSalary->net_salary, 0) }}</div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- My Leave Applications --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-calendar-minus me-2 text-army"></i>My Leaves</span>
                <a href="{{ route('employee.leaves.index') }}" class="dash-list-link">All Leaves</a>
            </div>
            <div class="dash-list-body">
                @forelse($recentLeaves as $lv)
                <div class="dash-list-row">
                    <div class="flex-1">
                        <div class="tbl-name">{{ ucfirst($lv->leave_type) }} Leave</div>
                        <div class="tbl-sub-text">
                            {{ \Carbon\Carbon::parse($lv->from_date)->format('d M') }} –
                            {{ \Carbon\Carbon::parse($lv->to_date)->format('d M') }}
                            &bull; {{ $lv->total_days }}d
                        </div>
                    </div>
                    <span class="badge-leave-{{ $lv->status }}">{{ ucfirst($lv->status) }}</span>
                </div>
                @empty
                <div class="dash-empty-inline">No leave applications yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Profile Card --}}
    <div class="col-12 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-person-circle me-2 text-army"></i>My Profile</span>
            </div>
            <div class="dash-chart-body p-3">
                <div class="text-center mb-3">
                    <div class="tbl-avatar tbl-avatar-army tbl-avatar-profile mx-auto mb-2">
                        {{ strtoupper(substr($user->name,0,1)) }}
                    </div>
                    <div class="fw-bold">{{ $user->name }}</div>
                    <div class="tbl-sub-text">{{ $user->email }}</div>
                </div>
                <div class="dash-list-row border-top pt-2">
                    <span class="tbl-sub-text">Organisation</span>
                    <span class="tbl-name">{{ $institute->name }}</span>
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Institute Type</span>
                    <span class="tbl-name">{{ $institute->typeLabel() }}</span>
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Status</span>
                    <span class="badge-leave-approved"><i class="bi bi-circle-fill me-1 status-dot-inline"></i>Active</span>
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Joined</span>
                    <span class="tbl-name">{{ $user->created_at->format('d M Y') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
