{{-- Printable report card per exam. Expects $student and $reportCards (ReportCard::availableFor). --}}
@if($reportCards->isNotEmpty())
<div class="dash-chart-card mb-4">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-file-earmark-text me-2 text-army"></i>Report Cards</span>
    </div>
    <div class="p-3 d-flex flex-wrap gap-2">
        @foreach($reportCards as $rc)
            <a href="{{ route('report-cards.show', ['student' => $student->id, 'session' => $rc['session_id'], 'exam' => $rc['exam']]) }}"
               target="_blank" class="receipt-chip text-decoration-none">
                <i class="bi bi-printer"></i>{{ $rc['exam'] }}@if($rc['session_label']) ({{ $rc['session_label'] }})@endif
            </a>
        @endforeach
    </div>
</div>
@endif
