{{-- Month attendance summary for a student. Expects $month (StudentAttendance::month) and $today (status|null). --}}
@php $S = \App\Support\StudentAttendance::class; @endphp
<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-calendar-day"></i></div>
        <div>
            <div class="mod-summary-val">
                @if($today)
                    <span class="badge {{ $S::STATUS_BADGES[$today] ?? '' }}">{{ $S::STATUS_LABELS[$today] ?? ucfirst($today) }}</span>
                @else
                    <span class="text-muted fs-6">Not marked</span>
                @endif
            </div>
            <div class="mod-summary-lbl">Today</div>
        </div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-check2-circle"></i></div>
        <div><div class="mod-summary-val">{{ $month['attended'] }}</div><div class="mod-summary-lbl">{{ now()->format('M') }} Present{{ $month['late'] ? ' (incl. '.$month['late'].' late)' : '' }}</div></div>
    </div>
    @if($month['source'] === 'class')
        <div class="mod-summary-card">
            <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-x-circle"></i></div>
            <div><div class="mod-summary-val">{{ $month['absent'] }}</div><div class="mod-summary-lbl">{{ now()->format('M') }} Absent</div></div>
        </div>
        <div class="mod-summary-card">
            <div class="mod-summary-icon {{ $month['pct'] < 75 ? 'mod-summary-icon-red' : 'mod-summary-icon-amber' }}"><i class="bi bi-bar-chart-fill"></i></div>
            <div><div class="mod-summary-val {{ $month['pct'] < 75 ? 'text-danger' : '' }}">{{ $month['pct'] }}%</div><div class="mod-summary-lbl">This Month ({{ $month['marked'] }} days)</div></div>
        </div>
    @endif
</div>
