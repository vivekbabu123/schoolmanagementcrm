@extends('layouts.app')

@section('title', 'Academic Sessions')

@section('content')
<div class="dash-header">
    <h1 class="dash-title">Academic Sessions</h1>
    <p class="dash-subtitle">Each session (e.g. 2024-25) keeps its own attendance, exams, timetable, quizzes and fees separate.</p>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-section-head">
                <span class="card-section-title">
                    <i class="bi bi-calendar-range me-2 text-primary"></i>All Sessions
                    <span class="badge bg-primary ms-2">{{ $sessions->count() }}</span>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-modern mb-0">
                    <thead>
                        <tr>
                            <th>Label</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sessions as $s)
                        <tr>
                            <td class="fw-semibold">{{ $s->label }}</td>
                            <td>{{ $s->start_date->format('d M Y') }}</td>
                            <td>{{ $s->end_date->format('d M Y') }}</td>
                            <td>
                                @if($s->is_current)
                                    <span class="badge bg-success">Current</span>
                                @else
                                    <span class="badge bg-light text-dark border">Not Active</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <form action="{{ route('admin.academic-sessions.switch', $s) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary rounded-3">
                                        <i class="bi bi-eye me-1"></i>View
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 rounded-4 mt-3" style="background:var(--army-light,#E8F4DF);">
            <div class="card-body py-3">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill text-success mt-1"></i>
                    <div class="small text-muted">
                        Creating a session here only reserves it - it does not become active and no
                        students are moved into it. Promoting students into a new session happens
                        from the Promotion workflow.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-section-head">
                <span class="card-section-title">
                    <i class="bi bi-plus-circle me-2 text-success"></i>Create Session
                </span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.academic-sessions.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Label <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control rounded-3 @error('label') is-invalid @enderror"
                               placeholder="e.g. 2027-28" value="{{ old('label') }}" required>
                        @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control rounded-3 @error('start_date') is-invalid @enderror"
                               value="{{ old('start_date') }}" required>
                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" class="form-control rounded-3 @error('end_date') is-invalid @enderror"
                               value="{{ old('end_date') }}" required>
                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-army w-100 rounded-3">
                        <i class="bi bi-plus-lg me-2"></i>Create Session
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
