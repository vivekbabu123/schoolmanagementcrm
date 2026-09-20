@extends('layouts.app')
@section('title', "{{ $child->name }}'s Attendance")
@section('page_title', 'Child Attendance')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $child->name }}'s Attendance</h1>
        <p class="page-header-sub">{{ $institute?->name }} &bull; {{ $child->eduClass?->name ?? '' }}</p>
    </div>
    <a href="{{ route('guardian.dashboard') }}" class="btn-export">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-calendar-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['month_present'] }}</div><div class="mod-summary-lbl">{{ now()->format('M') }} Present</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-bar-chart-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['pct'] }}%</div><div class="mod-summary-lbl">This Month %</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-collection-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['total_days'] }}</div><div class="mod-summary-lbl">Total Present Days</div></div>
    </div>
</div>

<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-camera me-2 text-army"></i>Attendance Records</span>
    </div>
    <div class="table-responsive">
        <table class="mod-table">
            <thead>
                <tr><th>Date</th><th>Day</th><th>Time</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($records as $att)
                <tr>
                    <td class="fw-semibold">{{ \Carbon\Carbon::parse($att->date)->format('d M Y') }}</td>
                    <td class="tbl-sub-text">{{ \Carbon\Carbon::parse($att->date)->format('l') }}</td>
                    <td>{{ $att->created_at->format('h:i A') }}</td>
                    <td><span class="badge-leave-approved"><i class="bi bi-check-circle-fill me-1"></i>Present</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="dash-empty-inline text-center py-4">No attendance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
    <div class="p-3">{{ $records->links() }}</div>
    @endif
</div>
@endsection
