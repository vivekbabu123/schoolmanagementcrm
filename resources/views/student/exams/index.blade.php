@extends('layouts.app')
@section('title', 'My Exam Results')
@section('page_title', 'Exam Results')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Exam Results</h1>
        <p class="page-header-sub">{{ $institute->name }}</p>
    </div>
</div>

{{-- Stats --}}
<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-clipboard2-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['total_exams'] }}</div><div class="mod-summary-lbl">Total Exams</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-patch-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['passed'] }}</div><div class="mod-summary-lbl">Passed</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-x-circle-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['total_exams'] - $stats['passed'] }}</div><div class="mod-summary-lbl">Failed/Pending</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-bar-chart-fill"></i></div>
        <div><div class="mod-summary-val">{{ number_format($stats['avg_percentage'] ?? 0, 1) }}%</div><div class="mod-summary-lbl">Avg Score</div></div>
    </div>
</div>

@include('reports._report_card_links', ['student' => $user])

<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-clipboard2-check me-2 text-army"></i>Result Sheet</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern mb-0 align-middle">
            <thead>
                <tr>
                    <th>Exam</th>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Date</th>
                    <th>Marks Obtained</th>
                    <th>Max Marks</th>
                    <th>Percentage</th>
                    <th>Grade</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($results as $r)
                <tr>
                    <td><div class="tbl-name">{{ $r->exam?->name ?? '—' }}</div></td>
                    <td>{{ $r->exam?->subject ?? '—' }}</td>
                    <td>{{ $r->exam?->eduClass?->name ?? 'All' }}</td>
                    <td>{{ $r->exam?->exam_date?->format('d M Y') ?? '—' }}</td>
                    <td class="fw-bold text-army">{{ $r->marks_obtained }}</td>
                    <td>{{ $r->exam?->max_marks ?? '—' }}</td>
                    <td>{{ $r->percentage() }}%</td>
                    <td><span class="badge-grade-{{ strtolower(str_replace('+','plus',$r->grade)) }}">{{ $r->grade }}</span></td>
                    <td>
                        @if($r->result === 'pass')
                            <span class="badge-leave-approved">Pass</span>
                        @else
                            <span class="badge-leave-rejected">Fail</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="dash-empty-inline text-center py-4">No exam results yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($results->hasPages())
    <div class="p-3">{{ $results->links() }}</div>
    @endif
</div>

@if($exams->count())
<div class="dash-chart-card mt-4">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-calendar2-check me-2 text-army"></i>Upcoming / Recent Exams (No Result Yet)</span>
    </div>
    <div class="dash-list-body">
        @foreach($exams as $exam)
        <div class="dash-list-row">
            <div class="flex-1">
                <div class="tbl-name">{{ $exam->name }} — {{ $exam->subject }}</div>
                <div class="tbl-sub-text">{{ $exam->exam_date?->format('d M Y') }} &bull; Max: {{ $exam->max_marks }} marks</div>
            </div>
            <span class="{{ $exam->statusBadgeClass() }}">{{ ucfirst($exam->status) }}</span>
        </div>
        @endforeach
    </div>
</div>
@endif
@endsection
