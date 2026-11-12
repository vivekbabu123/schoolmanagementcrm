@extends('layouts.app')
@section('title', 'Exams')
@section('page_title', 'Exams & Results')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Exams & Results</h1>
        <p class="page-header-sub">Schedule exams, enter marks, and view class results</p>
    </div>
    @if($classes->isEmpty())
        <a href="{{ route('admin.classes.index') }}" class="btn-add-new">
            <i class="bi bi-collection"></i> Create a Class First
        </a>
    @else
        <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#addExamPanel">
            <i class="bi bi-plus-lg"></i> Schedule Exam
        </button>
    @endif
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Exam Name</th>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Date</th>
                    <th>Max Marks</th>
                    <th>Status</th>
                    <th>Results</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($exams as $i => $exam)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td class="tbl-name">{{ $exam->name }}</td>
                    <td>{{ $exam->subject }}</td>
                    <td>{{ $exam->eduClass->name ?? '—' }}</td>
                    <td>
                        <span class="fw-medium">{{ $exam->exam_date->format('d M Y') }}</span>
                        @if($exam->start_time)
                            <div class="text-muted" style="font-size:.75rem;">{{ $exam->start_time }}</div>
                        @endif
                    </td>
                    <td>{{ $exam->max_marks }} / {{ $exam->pass_marks }} pass</td>
                    <td>
                        <span class="{{ $exam->statusBadgeClass() }}">
                            {{ ucfirst($exam->status) }}
                        </span>
                    </td>
                    <td>
                        @if($exam->results_count > 0)
                            <a href="{{ route('admin.exams.show', $exam) }}" class="text-army fw-semibold" style="font-size:.85rem;">
                                {{ $exam->results_count }} results
                            </a>
                        @else
                            <a href="{{ route('admin.exams.show', $exam) }}" class="text-muted" style="font-size:.82rem;">
                                Enter marks
                            </a>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('admin.exams.show', $exam) }}" class="btn btn-sm btn-outline-primary border-0 rounded-2 px-2">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}"
                                  onsubmit="return confirm('Delete this exam and all results?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger border-0 rounded-2 px-2">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-clipboard2-check d-block fs-2 mb-2 opacity-25"></i>
                        No exams scheduled yet.
                        <button class="btn btn-link btn-sm p-0" data-bs-toggle="offcanvas" data-bs-target="#addExamPanel">
                            Schedule first exam
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($exams->hasPages())
    <div class="mt-3">{{ $exams->links('pagination::bootstrap-5') }}</div>
@endif

{{-- ── OFFCANVAS: Schedule Exam ─────────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="addExamPanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-clipboard2-check me-2 text-army"></i>Schedule New Exam</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('admin.exams.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Exam Name <span class="text-danger">*</span></label>
                {{-- Suggest existing names: a report card groups every subject paper sharing one exam name. --}}
                <input type="text" name="name" class="mod-form-input" placeholder="e.g. Mid-Term Exam 2026" list="exam-name-options" autocomplete="off" required>
                <datalist id="exam-name-options">
                    @foreach($examNames as $n)
                        <option value="{{ $n }}">
                    @endforeach
                </datalist>
                <div class="form-text">Use the same name for every subject of one exam, so they appear together on the report card.</div>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="mod-form-input" placeholder="e.g. Mathematics" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Class <span class="text-danger">*</span></label>
                <select name="edu_class_id" class="mod-form-select" required>
                    <option value="">Select Class</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label class="mod-form-label">Exam Date <span class="text-danger">*</span></label>
                    <input type="date" name="exam_date" class="mod-form-input" required>
                </div>
                <div class="col-5">
                    <label class="mod-form-label">Start Time</label>
                    <input type="time" name="start_time" class="mod-form-input">
                </div>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Duration (minutes)</label>
                <input type="number" name="duration_minutes" class="mod-form-input" placeholder="e.g. 180" min="1">
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="mod-form-label">Max Marks <span class="text-danger">*</span></label>
                    <input type="number" name="max_marks" class="mod-form-input" value="100" min="1" required>
                </div>
                <div class="col-6">
                    <label class="mod-form-label">Pass Marks <span class="text-danger">*</span></label>
                    <input type="number" name="pass_marks" class="mod-form-input" value="35" min="0" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="mod-form-label">Instructions</label>
                <textarea name="instructions" class="mod-form-input" rows="3"
                          placeholder="Exam instructions for students…"></textarea>
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-calendar-plus me-1"></i> Schedule Exam
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
