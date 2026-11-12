@extends('layouts.app')
@section('title', 'Reports')
@section('page_title', 'Reports')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
    </div>
    <h1 class="mod-page-title">Reports</h1>
    <p class="mod-page-subtitle">View on screen or download as Excel (CSV).</p>
</div>

<div class="row g-4">
    @foreach([
        ['route' => 'admin.reports.defaulters',  'icon' => 'bi-exclamation-octagon', 'color' => 'text-danger',  'title' => 'Fee Defaulters',     'text' => 'Students with overdue unpaid or partly-paid fees, with balance and days overdue.'],
        ['route' => 'admin.reports.collections', 'icon' => 'bi-cash-stack',          'color' => 'text-success', 'title' => 'Fee Collection',     'text' => 'Money received for any date range, with receipt numbers and a cash/UPI/cheque breakup.'],
        ['route' => 'admin.reports.attendance',  'icon' => 'bi-calendar2-week',      'color' => 'text-primary', 'title' => 'Attendance Summary', 'text' => 'Attendance % per student for a date range, lowest first, flagging students below 75%.'],
    ] as $r)
        <div class="col-md-4">
            <a href="{{ route($r['route']) }}" class="mod-card d-block p-4 h-100 text-decoration-none text-reset">
                <div class="fs-3 mb-2 {{ $r['color'] }}"><i class="bi {{ $r['icon'] }}"></i></div>
                <div class="fw-bold mb-1">{{ $r['title'] }}</div>
                <div class="text-muted small">{{ $r['text'] }}</div>
            </a>
        </div>
    @endforeach
</div>

@endsection
