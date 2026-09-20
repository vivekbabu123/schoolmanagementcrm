@extends('layouts.app')
@section('title', 'My Timetable')
@section('page_title', 'My Timetable')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Timetable</h1>
        <p class="page-header-sub">
            {{ $user->eduClass?->name ?? '—' }}
            @if($user->section) &bull; Section {{ $user->section->name }}@endif
            &bull; {{ $institute->name }}
        </p>
    </div>
</div>

@if(!$user->edu_class_id)
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-warn"><i class="bi bi-exclamation-triangle fs-4"></i></div>
            <p class="empty-state-text">You are not assigned to any class yet. Contact your admin.</p>
        </div>
    </div>
@else

@php
$hasAny = false;
foreach ($grid as $periods) { if ($periods->isNotEmpty()) { $hasAny = true; break; } }
@endphp

@if(!$hasAny)
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue"><i class="bi bi-calendar3 fs-4"></i></div>
            <p class="empty-state-text">Timetable not set up yet. Check back later.</p>
        </div>
    </div>
@else

{{-- Today's classes strip --}}
@if(isset($grid[$today]) && $grid[$today]->isNotEmpty())
<div class="tt-today-strip mb-4">
    <div class="tt-today-strip-label">
        <i class="bi bi-sun-fill me-2"></i>Today's Classes — {{ ucfirst($today) }}
    </div>
    <div class="tt-today-periods">
        @foreach($grid[$today] as $entry)
        <div class="tt-today-card">
            <div class="tt-today-period">P{{ $entry->period_number }}</div>
            <div class="tt-today-subject">{{ $entry->subject }}</div>
            <div class="tt-today-meta">
                @if($entry->teacher) <span><i class="bi bi-person me-1"></i>{{ $entry->teacher->name }}</span> @endif
                @if($entry->timeRange()) &bull; <span>{{ $entry->timeRange() }}</span> @endif
                @if($entry->room) &bull; <span>{{ $entry->room }}</span> @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Full week grid --}}
<div class="timetable-wrap">
    <div class="timetable-scroll">
        <table class="timetable-table">
            <thead>
                <tr>
                    <th class="tt-period-head">Period</th>
                    @foreach(\App\Models\Timetable::days() as $day)
                        <th class="tt-day-head {{ $day === $today ? 'tt-today' : '' }}">
                            {{ \App\Models\Timetable::dayLabel($day) }}
                            @if($day === $today)<span class="tt-today-dot"></span>@endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php
                    $maxPeriod = 0;
                    foreach ($grid as $periods) {
                        foreach ($periods as $e) { if ($e->period_number > $maxPeriod) $maxPeriod = $e->period_number; }
                    }
                    $maxPeriod = max($maxPeriod, 6);
                @endphp
                @for($p = 1; $p <= $maxPeriod; $p++)
                <tr>
                    <td class="tt-period-num"><span>P{{ $p }}</span></td>
                    @foreach(\App\Models\Timetable::days() as $day)
                        @php $entry = $grid[$day]->firstWhere('period_number', $p); @endphp
                        <td class="tt-cell {{ $day === $today ? 'tt-today-col' : '' }}">
                            @if($entry)
                                <div class="tt-entry">
                                    <div class="tt-subject">{{ $entry->subject }}</div>
                                    @if($entry->teacher)
                                        <div class="tt-teacher"><i class="bi bi-person me-1"></i>{{ $entry->teacher->name }}</div>
                                    @endif
                                    @if($entry->timeRange())
                                        <div class="tt-time"><i class="bi bi-clock me-1"></i>{{ $entry->timeRange() }}</div>
                                    @endif
                                    @if($entry->room)
                                        <div class="tt-room"><i class="bi bi-geo-alt me-1"></i>{{ $entry->room }}</div>
                                    @endif
                                </div>
                            @else
                                <div class="tt-free-cell">—</div>
                            @endif
                        </td>
                    @endforeach
                </tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>
@endif
@endif

@endsection
