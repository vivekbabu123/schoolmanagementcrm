@extends('layouts.app')
@section('title', $exam->name)
@section('page_title', 'Mark Entry — ' . $exam->name)

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $exam->name }}</h1>
        <p class="page-header-sub">
            {{ $exam->subject }} &bull; {{ $exam->eduClass->name ?? '' }}
            &bull; {{ $exam->exam_date->format('d M Y') }}
            &bull; Max: {{ $exam->max_marks }} &bull; Pass: {{ $exam->pass_marks }}
        </p>
    </div>
    <a href="{{ route('admin.exams.index') }}" class="btn-export">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

@if($students->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue fs-4">
                <i class="bi bi-people"></i>
            </div>
            <p class="empty-state-text">No students found in {{ $exam->eduClass->name ?? 'this class' }}.</p>
        </div>
    </div>
@else
<form method="POST" action="{{ route('admin.exams.results', $exam) }}">
    @csrf

    <div class="tbl-panel">
        <div class="tbl-toolbar">
            <span class="fw-semibold">{{ $students->count() }} Students</span>
            <div class="ms-auto d-flex align-items-center gap-2">
                <label class="d-flex align-items-center gap-2 mod-form-label mb-0">
                    <input type="checkbox" name="mark_completed" value="1" class="form-check-input mt-0">
                    Mark exam as Completed
                </label>
                <button type="submit" class="btn-add-new">
                    <i class="bi bi-floppy me-1"></i> Save Results
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="tbl-compact">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th style="width:140px">Marks Obtained</th>
                        <th>Result</th>
                        <th>Grade</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $i => $student)
                    @php $r = $results[$student->id] ?? null; @endphp
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="tbl-avatar tbl-avatar-indigo">
                                    {{ strtoupper(substr($student->name,0,1)) }}
                                </div>
                                <span class="tbl-name">{{ $student->name }}</span>
                                @if($r)
                                    <a href="{{ route('report-cards.show', ['student' => $student->id, 'session' => $exam->academic_session_id, 'exam' => $exam->name]) }}"
                                       target="_blank" class="receipt-chip text-decoration-none ms-1" title="Print report card for {{ $exam->name }}">
                                        <i class="bi bi-printer"></i>Report Card
                                    </a>
                                @endif
                            </div>
                        </td>
                        <td>
                            <input type="number" name="marks[{{ $student->id }}]"
                                   class="mod-form-input marks-input"
                                   value="{{ $r?->marks_obtained ?? '' }}"
                                   min="0" max="{{ $exam->max_marks }}"
                                   step="0.5"
                                   placeholder="—"
                                   data-max="{{ $exam->max_marks }}"
                                   data-pass="{{ $exam->pass_marks }}">
                        </td>
                        <td>
                            @if($r)
                                <span class="badge-exam-{{ $r->result === 'pass' ? 'completed' : 'cancelled' }}">
                                    {{ ucfirst($r->result) }}
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="fw-bold">{{ $r?->grade ?? '—' }}</td>
                        <td>
                            @if($r)
                                <div class="exam-pct-bar">
                                    <div class="exam-pct-fill {{ $r->result === 'pass' ? 'fill-pass' : 'fill-fail' }} pct-fill-dynamic"
                                         data-pct="{{ min($r->percentage(),100) }}"></div>
                                </div>
                                <span class="pct-text">{{ $r->percentage() }}%</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</form>
@endif

@endsection

@push('scripts')
<script>
// Live result preview as marks are typed
// Apply percentage bar widths from data-pct attribute
document.querySelectorAll('.pct-fill-dynamic').forEach(el => {
    el.style.width = el.dataset.pct + '%';
});

document.querySelectorAll('.marks-input').forEach(inp => {
    inp.addEventListener('input', () => {
        const val  = parseFloat(inp.value);
        const max  = parseFloat(inp.dataset.max);
        const pass = parseFloat(inp.dataset.pass);
        const row  = inp.closest('tr');
        if (isNaN(val)) return;
        const pct = (val / max * 100).toFixed(1);
        const grades = [[90,'A+'],[80,'A'],[70,'B+'],[60,'B'],[50,'C'],[35,'D']];
        let grade = 'F';
        for (const [t,g] of grades) { if (pct >= t) { grade = g; break; } }
        const resultEl = row.querySelector('td:nth-child(4)');
        const gradeEl  = row.querySelector('td:nth-child(5)');
        if (resultEl) resultEl.innerHTML = val >= pass
            ? '<span class="badge-exam-completed">Pass</span>'
            : '<span class="badge-exam-cancelled">Fail</span>';
        if (gradeEl) gradeEl.textContent = grade;
    });
});
</script>
@endpush
