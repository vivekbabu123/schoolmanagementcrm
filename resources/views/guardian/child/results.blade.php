@extends('layouts.app')
@section('title', "{{ $child->name }}'s Results")
@section('page_title', 'Exam Results')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $child->name }}'s Exam Results</h1>
        <p class="page-header-sub">{{ $institute?->name }}</p>
    </div>
    <a href="{{ route('guardian.dashboard') }}" class="btn-export"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-clipboard2-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['total'] }}</div><div class="mod-summary-lbl">Total Exams</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-patch-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['passed'] }}</div><div class="mod-summary-lbl">Passed</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-x-circle-fill"></i></div>
        <div><div class="mod-summary-val">{{ $stats['total'] - $stats['passed'] }}</div><div class="mod-summary-lbl">Failed</div></div>
    </div>
</div>

@include('reports._report_card_links', ['student' => $child])

<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-clipboard2-check me-2 text-army"></i>Results</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern mb-0 align-middle">
            <thead>
                <tr><th>Exam</th><th>Subject</th><th>Date</th><th>Marks</th><th>%</th><th>Grade</th><th>Result</th></tr>
            </thead>
            <tbody>
                @forelse($results as $r)
                <tr>
                    <td><div class="tbl-name">{{ $r->exam?->name }}</div></td>
                    <td>{{ $r->exam?->subject ?? '—' }}</td>
                    <td>{{ $r->exam?->exam_date?->format('d M Y') }}</td>
                    <td class="fw-bold text-army">{{ $r->marks_obtained }}/{{ $r->exam?->max_marks }}</td>
                    <td>{{ $r->percentage() }}%</td>
                    <td><span class="fw-bold">{{ $r->grade }}</span></td>
                    <td>
                        @if($r->result === 'pass')
                            <span class="badge-leave-approved">Pass</span>
                        @else
                            <span class="badge-leave-rejected">Fail</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="dash-empty-inline text-center py-4">No results available yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($results->hasPages())<div class="p-3">{{ $results->links() }}</div>@endif
</div>
@endsection
