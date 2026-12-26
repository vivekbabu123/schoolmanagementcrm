@extends('layouts.app')
@section('title', $child->name . "'s Attendance")
@section('page_title', 'Child Attendance')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $child->name }}'s Attendance</h1>
        <p class="page-header-sub">{{ $institute?->name }} &bull; {{ $child->eduClass?->name ?? '' }}{{ $child->section ? ' - '.$child->section->name : '' }}</p>
    </div>
    <a href="{{ route('guardian.dashboard') }}" class="btn-export">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

@include('partials.attendance_summary', ['month' => $month, 'today' => $today])

<div class="dash-chart-card mb-4">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-calendar-check me-2 text-army"></i>Daily Attendance (marked by class teacher)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern mb-0 align-middle">
            <thead>
                <tr><th>Date</th><th>Day</th><th>Status</th><th>Marked By</th></tr>
            </thead>
            <tbody>
                @forelse($records as $att)
                <tr>
                    <td class="fw-semibold">{{ $att->date->format('d M Y') }}</td>
                    <td class="tbl-sub-text">{{ $att->date->format('l') }}</td>
                    <td><span class="badge {{ \App\Support\StudentAttendance::STATUS_BADGES[$att->status] ?? 'bg-light text-muted' }}">{{ \App\Support\StudentAttendance::STATUS_LABELS[$att->status] ?? ucfirst($att->status) }}</span></td>
                    <td class="tbl-sub-text">{{ $att->markedBy?->name ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="dash-empty-inline text-center py-4">No attendance has been marked yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
    <div class="p-3">{{ $records->links() }}</div>
    @endif
</div>

@if($selfies->isNotEmpty())
<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-camera me-2 text-army"></i>Recent Selfie Check-ins</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern mb-0 align-middle">
            <thead><tr><th>Date</th><th>Time</th></tr></thead>
            <tbody>
                @foreach($selfies as $s)
                <tr>
                    <td class="fw-semibold">{{ \Carbon\Carbon::parse($s->date)->format('d M Y') }}</td>
                    <td>{{ $s->created_at->format('h:i A') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
