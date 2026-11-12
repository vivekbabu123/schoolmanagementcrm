@extends('layouts.app')
@section('title', 'Attendance Summary')
@section('page_title', 'Reports')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="text-muted small"><a href="{{ route('admin.reports.index') }}" class="text-decoration-none text-muted">Reports</a> /</span>
    </div>
    <h1 class="mod-page-title">Attendance Summary</h1>
    <p class="mod-page-subtitle">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} · present + late counted as attended</p>
</div>

<div class="att-select-bar mb-4">
    <form action="{{ route('admin.reports.attendance') }}" method="GET">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="mod-form-label">Class</label>
                <select name="edu_class_id" class="mod-form-select">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" @selected($classId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="mod-form-label">From</label>
                <input type="date" name="from" class="mod-form-input" value="{{ $from->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <label class="mod-form-label">To</label>
                <input type="date" name="to" class="mod-form-input" value="{{ $to->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="mod-btn-primary"><i class="bi bi-search me-1"></i>View</button>
            </div>
            <div class="col-md-3 text-md-end">
                <a href="{{ route('admin.reports.attendance', array_filter(['edu_class_id' => $classId, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'export' => 1])) }}" class="btn btn-outline-success rounded-3">
                    <i class="bi bi-file-earmark-excel me-1"></i>Download Excel
                </a>
            </div>
        </div>
    </form>
</div>

<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-people"></i></div>
        <div><div class="mod-summary-val">{{ $rows->count() }}</div><div class="mod-summary-lbl">Students</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-graph-up"></i></div>
        <div><div class="mod-summary-val">{{ $rows->isEmpty() ? '—' : round($rows->avg('pct'), 1).'%' }}</div><div class="mod-summary-lbl">Average</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-exclamation-triangle"></i></div>
        <div><div class="mod-summary-val">{{ $below }}</div><div class="mod-summary-lbl">Below {{ $threshold }}%</div></div>
    </div>
</div>

<div class="mod-card">
    @if($rows->isEmpty())
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-calendar-x"></i></div>
            <p class="empty-state-text">No attendance marked in this period.</p>
        </div>
    @else
        <div class="table-responsive p-3">
            <table class="table table-modern mb-0">
                <thead>
                    <tr><th>Student</th><th>Class</th><th class="text-center">Present</th><th class="text-center">Late</th><th class="text-center">Absent</th><th class="text-center">Excused</th><th class="text-center">Days</th><th class="text-end">Attendance</th></tr>
                </thead>
                <tbody>
                    @foreach($rows as $r)
                        <tr>
                            <td class="fw-semibold">{{ $r['student']->name }}</td>
                            <td>{{ $r['student']->eduClass?->name ?? '—' }}{{ $r['student']->section ? ' - '.$r['student']->section->name : '' }}</td>
                            <td class="text-center">{{ $r['present'] }}</td>
                            <td class="text-center">{{ $r['late'] }}</td>
                            <td class="text-center">{{ $r['absent'] }}</td>
                            <td class="text-center">{{ $r['excused'] }}</td>
                            <td class="text-center">{{ $r['total'] }}</td>
                            <td class="text-end fw-bold {{ $r['pct'] < $threshold ? 'text-danger' : 'text-success' }}">{{ $r['pct'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
