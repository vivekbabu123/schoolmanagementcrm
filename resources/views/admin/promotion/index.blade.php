@extends('layouts.app')

@section('title', 'Promote Students')

@section('content')
<div class="dash-header">
    <h1 class="dash-title">Promote Students</h1>
    <p class="dash-subtitle">Move students from their current class into a new academic session. Do this class by class.</p>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-section-head">
        <span class="card-section-title"><i class="bi bi-collection me-2 text-primary"></i>1. Pick a Class to Promote</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.promotion.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold small">Current Class</label>
                <select name="class_id" class="form-select rounded-3" onchange="this.form.submit()" required>
                    <option value="">Choose class…</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $sourceClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            @if($sourceClass && $sourceClass->sections->isNotEmpty())
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Section <span class="text-muted">(optional)</span></label>
                <select name="section_id" class="form-select rounded-3" onchange="this.form.submit()">
                    <option value="">All sections</option>
                    @foreach($sourceClass->sections as $sec)
                        <option value="{{ $sec->id }}" {{ $sourceSectionId == $sec->id ? 'selected' : '' }}>{{ $sec->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-secondary rounded-3 w-100">
                    <i class="bi bi-arrow-clockwise me-1"></i>Load
                </button>
            </div>
        </form>
    </div>
</div>

@if($sourceClass)
    @if($targetSessions->isEmpty())
        <div class="alert alert-warning border-0 rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            No target session available yet. <a href="{{ route('admin.academic-sessions.index') }}">Create a new academic session</a> first, then come back here to promote students into it.
        </div>
    @elseif($students->isEmpty())
        <div class="alert alert-secondary border-0 rounded-3">
            <i class="bi bi-info-circle me-2"></i>No students found in this class{{ $sourceSectionId ? ' / section' : '' }}.
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-section-head">
                <span class="card-section-title"><i class="bi bi-arrow-up-right-circle me-2 text-success"></i>2. Promote {{ $students->count() }} Student(s) from {{ $sourceClass->name }}</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.promotion.store') }}">
                    @csrf

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Target Session <span class="text-danger">*</span></label>
                            <select name="academic_session_id" class="form-select rounded-3 @error('academic_session_id') is-invalid @enderror" required>
                                <option value="">Choose session…</option>
                                @foreach($targetSessions as $s)
                                    <option value="{{ $s->id }}" {{ old('academic_session_id') == $s->id ? 'selected' : '' }}>{{ $s->label }}</option>
                                @endforeach
                            </select>
                            @error('academic_session_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Promote To Class <span class="text-danger">*</span></label>
                            <select name="target_edu_class_id" class="form-select rounded-3 @error('target_edu_class_id') is-invalid @enderror" required>
                                <option value="">Choose class…</option>
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}" {{ old('target_edu_class_id', $sourceClassId) == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                                @endforeach
                            </select>
                            @error('target_edu_class_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Pick the same class again for students who are repeating.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Section <span class="text-muted">(optional)</span></label>
                            <select name="target_section_id" class="form-select rounded-3">
                                <option value="">No section</option>
                                @foreach($classes->flatMap->sections->unique('id') as $sec)
                                    <option value="{{ $sec->id }}" {{ old('target_section_id') == $sec->id ? 'selected' : '' }}>{{ $sec->name }} ({{ $sec->eduClass->name ?? '' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 d-flex align-items-center justify-content-between">
                        <label class="form-label fw-semibold small mb-0">Students <span class="text-muted">(uncheck anyone who should NOT move on - e.g. graduating or leaving)</span></label>
                        <div>
                            <button type="button" class="btn btn-sm btn-link" onclick="document.querySelectorAll('.promote-student-check').forEach(c=>c.checked=true)">Select All</button>
                            <button type="button" class="btn btn-sm btn-link" onclick="document.querySelectorAll('.promote-student-check').forEach(c=>c.checked=false)">Select None</button>
                        </div>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-modern mb-0">
                            <thead><tr><th style="width:40px"></th><th>Name</th><th>Email</th></tr></thead>
                            <tbody>
                                @foreach($students as $student)
                                <tr>
                                    <td><input type="checkbox" class="form-check-input promote-student-check" name="student_ids[]" value="{{ $student->id }}" checked></td>
                                    <td>{{ $student->name }}</td>
                                    <td class="text-muted small">{{ $student->email }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('student_ids')<div class="text-danger small mb-3">{{ $message }}</div>@enderror

                    <button type="submit" class="btn btn-army rounded-3 px-4"
                            onclick="return confirm('Promote selected students? This also makes the target session the current one for your institute.')">
                        <i class="bi bi-arrow-up-right-circle me-2"></i>Promote Selected Students
                    </button>
                </form>
            </div>
        </div>
    @endif
@endif
@endsection
