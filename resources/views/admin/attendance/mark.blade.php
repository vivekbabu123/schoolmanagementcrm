@extends('layouts.app')
@section('title', 'Mark Attendance — ' . $class->name)
@section('page_title', 'Mark Attendance')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
        <span class="text-muted small">
            / <a href="{{ $backUrl ?? route('admin.attendance.index') }}" class="text-decoration-none text-muted">Attendance</a>
        </span>
    </div>
    <h1 class="mod-page-title">{{ $class->name }} — Attendance</h1>
    <p class="mod-page-subtitle">{{ \Carbon\Carbon::parse($date)->format('l, d F Y') }}</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>
@endif

@if($students->isEmpty())
    <div class="att-table-wrap">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-att"><i class="bi bi-people"></i></div>
            <p class="empty-state-text">No students found in this class{{ $sectionId ? '/section' : '' }}.</p>
            <a href="{{ $backUrl ?? route('admin.attendance.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">Go Back</a>
        </div>
    </div>
@else
<form action="{{ $saveUrl ?? route('admin.attendance.save') }}" method="POST" id="attForm">
    @csrf
    <input type="hidden" name="edu_class_id" value="{{ $class->id }}">
    <input type="hidden" name="section_id" value="{{ $sectionId }}">
    <input type="hidden" name="date" value="{{ $date }}">

    <div class="att-table-wrap">
        <div class="att-table-head">
            <div class="att-date-chip">
                <i class="bi bi-calendar-event"></i>
                {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                &nbsp;·&nbsp; {{ $class->name }}
            </div>
            <div class="d-flex gap-2 align-items-center">
                {{-- Mark All buttons --}}
                <button type="button" class="btn btn-sm btn-outline-success rounded-3" onclick="markAll('present')">
                    <i class="bi bi-check-all"></i> All Present
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-3" onclick="markAll('absent')">
                    <i class="bi bi-x-lg"></i> All Absent
                </button>
            </div>
        </div>

        @foreach($students as $i => $student)
        @php $existingStatus = $existing[$student->id] ?? 'present'; @endphp
        <div class="att-student-row" id="row-{{ $student->id }}">
            <div class="att-student-num">{{ $i + 1 }}</div>
            <div class="att-student-avatar">{{ strtoupper(substr($student->name, 0, 1)) }}</div>
            <div class="att-student-name">{{ $student->name }}</div>
            <div class="att-toggle-group">
                @foreach(['present' => 'P', 'absent' => 'A', 'late' => 'L', 'excused' => 'E'] as $status => $label)
                <button type="button"
                        class="att-toggle-btn att-toggle-{{ $status }} {{ $existingStatus === $status ? 'selected' : '' }}"
                        data-student="{{ $student->id }}"
                        data-status="{{ $status }}"
                        onclick="setStatus({{ $student->id }}, '{{ $status }}', this)">
                    {{ $label }}
                </button>
                @endforeach
                <input type="hidden"
                       name="attendance[{{ $student->id }}]"
                       id="att-{{ $student->id }}"
                       value="{{ $existingStatus }}">
            </div>
        </div>
        @endforeach

        {{-- Live summary footer --}}
        <div class="att-live-summary">
            <span>Total: <strong>{{ $students->count() }}</strong></span>
            <span class="att-live-count att-live-count-p">Present: <span id="cnt-p">0</span></span>
            <span class="att-live-count att-live-count-a">Absent: <span id="cnt-a">0</span></span>
            <span class="att-live-count att-live-count-l">Late: <span id="cnt-l">0</span></span>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2">
        <button type="submit" class="btn-save-att">
            <i class="bi bi-floppy me-2"></i>Save Attendance
        </button>
        <a href="{{ $backUrl ?? route('admin.attendance.index') }}" class="btn btn-outline-secondary rounded-3 px-4">Cancel</a>
    </div>
</form>
@endif

@endsection

@push('scripts')
<script>
function setStatus(studentId, status, btn) {
    // Update hidden input
    document.getElementById('att-' + studentId).value = status;

    // Deselect all buttons in the group, select clicked one
    const row = document.getElementById('row-' + studentId);
    row.querySelectorAll('.att-toggle-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');

    updateCounts();
}

function markAll(status) {
    document.querySelectorAll('[data-status="' + status + '"]').forEach(btn => {
        const sid = btn.dataset.student;
        document.getElementById('att-' + sid).value = status;
        const row = document.getElementById('row-' + sid);
        row.querySelectorAll('.att-toggle-btn').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
    });
    updateCounts();
}

function updateCounts() {
    const inputs = document.querySelectorAll('[name^="attendance["]');
    let p = 0, a = 0, l = 0;
    inputs.forEach(inp => {
        if (inp.value === 'present') p++;
        else if (inp.value === 'absent') a++;
        else if (inp.value === 'late') l++;
    });
    document.getElementById('cnt-p').textContent = p;
    document.getElementById('cnt-a').textContent = a;
    document.getElementById('cnt-l').textContent = l;
}

updateCounts(); // run on page load
</script>
@endpush
