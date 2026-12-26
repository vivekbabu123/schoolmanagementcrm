@extends('layouts.app')
@section('title', 'Parent Dashboard')
@section('page_title', 'Parent Dashboard')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Welcome, {{ $user->name }}</h1>
        <p class="page-header-sub">{{ $institute?->name ?? 'Institute' }} — Parent / Guardian Portal</p>
    </div>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

@if($children->isEmpty())
    <div class="dash-chart-card p-5 text-center">
        <i class="bi bi-person-plus fs-1 text-muted d-block mb-3"></i>
        <h6 class="fw-semibold mb-2">No Child Linked Yet</h6>
        <p class="text-muted small">Please contact the institute admin to link your child's account.</p>
    </div>
@else

{{-- Child Stats --}}
@if($child && $childStats)
@if($children->count() > 1)
    <p class="text-muted small mb-2"><i class="bi bi-info-circle me-1"></i>Summary for <strong>{{ $child->name }}</strong>. Each child's details are in their card below.</p>
@endif
<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-calendar-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $childStats['attendance_month'] }}</div><div class="mod-summary-lbl">{{ now()->format('M') }} Present</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-bar-chart-fill"></i></div>
        <div><div class="mod-summary-val">{{ $childStats['attendance_pct'] !== null ? $childStats['attendance_pct'].'%' : '—' }}</div><div class="mod-summary-lbl">Attendance Rate</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-cash-coin"></i></div>
        <div><div class="mod-summary-val">{{ $childStats['pending_fees'] }}</div><div class="mod-summary-lbl">Pending Fees</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-clipboard2-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $childStats['total_results'] }}</div><div class="mod-summary-lbl">Exam Results</div></div>
    </div>
</div>
@endif

<div class="row g-3">
    {{-- Child Info Card --}}
    @foreach($children as $ch)
    <div class="col-md-4">
        <div class="dash-chart-card h-100">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-mortarboard me-2 text-army"></i>{{ $ch->name }}</span>
            </div>
            <div class="dash-chart-body p-3">
                <div class="text-center mb-3">
                    <div class="tbl-avatar tbl-avatar-army tbl-avatar-profile mx-auto mb-2">
                        {{ strtoupper(substr($ch->name,0,1)) }}
                    </div>
                    <div class="fw-bold">{{ $ch->name }}</div>
                    <div class="tbl-sub-text">{{ $ch->email }}</div>
                </div>
                <div class="dash-list-row border-top pt-2">
                    <span class="tbl-sub-text">Class</span>
                    <span class="tbl-name">{{ $ch->eduClass?->name ?? '—' }}</span>
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Section</span>
                    <span class="tbl-name">{{ $ch->section?->name ?? '—' }}</span>
                </div>
                @php $a = $attendance[$ch->id]; $S = \App\Support\StudentAttendance::class; @endphp
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Today</span>
                    @if($a['today'])
                        <span class="badge {{ $S::STATUS_BADGES[$a['today']] ?? '' }}">{{ $S::STATUS_LABELS[$a['today']] ?? ucfirst($a['today']) }}</span>
                    @else
                        <span class="tbl-sub-text">Not marked yet</span>
                    @endif
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">{{ now()->format('M') }} attendance</span>
                    <span class="tbl-name {{ $a['month']['pct'] !== null && $a['month']['pct'] < 75 ? 'text-danger' : '' }}">
                        {{ $a['month']['pct'] !== null ? $a['month']['pct'].'%' : ($a['month']['attended'] ? $a['month']['attended'].' day(s)' : '—') }}
                    </span>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <a href="{{ route('guardian.child.attendance', $ch->id) }}" class="mod-btn-primary">
                        <i class="bi bi-calendar-check me-2"></i>View Attendance
                    </a>
                    <a href="{{ route('guardian.child.fees', $ch->id) }}" class="btn-export">
                        <i class="bi bi-cash-coin me-2"></i>Fee Status
                    </a>
                    <a href="{{ route('guardian.child.results', $ch->id) }}" class="btn-export">
                        <i class="bi bi-bar-chart me-2"></i>Exam Results
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endforeach

    @module('homework')
    @foreach($children as $ch)
        <div class="col-md-{{ $children->count() > 1 ? 6 : 4 }}">
            @include('homework._today_card', [
                'items' => $homework[$ch->id] ?? collect(),
                'link'  => route('guardian.homework.index', ['child' => $ch->id]),
                'title' => ($children->count() > 1 ? $ch->name.' - ' : '')."Today's Homework",
            ])
        </div>
    @endforeach
    @endmodule

    {{-- Recent Notices (shares the row with one child's cards) --}}
    <div class="col-md-{{ $children->count() === 1 && \App\Support\Modules::allowedFor(auth()->user(), 'homework') ? 4 : 8 }}">
        <div class="dash-chart-card h-100">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-megaphone me-2 text-army"></i>Recent Notices</span>
                <a href="{{ route('guardian.notices') }}" class="dash-list-link">All Notices</a>
            </div>
            <div class="dash-list-body">
                @forelse($notices as $notice)
                <div class="dash-list-row">
                    <div class="flex-1">
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-name">{{ $notice->title }}</div>
                            @if($notice->is_pinned)<span class="badge-pinned"><i class="bi bi-pin-fill"></i></span>@endif
                        </div>
                        <div class="tbl-sub-text">{{ Str::limit($notice->content, 80) }}</div>
                    </div>
                    <span class="{{ $notice->typeBadgeClass() }}">{{ ucfirst($notice->type) }}</span>
                </div>
                @empty
                <div class="dash-empty-inline">No notices yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif

@endsection
