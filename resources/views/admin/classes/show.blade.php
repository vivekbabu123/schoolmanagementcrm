@extends('layouts.app')

@section('title', $class->name . ' — Sections')

@section('content')
<div class="dash-header">
    <div class="d-flex align-items-center gap-2 mb-1">
        <span class="badge {{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
        <span class="text-muted small">/ <a href="{{ route('admin.classes.index') }}" class="text-decoration-none">Classes</a></span>
    </div>
    <h1 class="dash-title">{{ $class->name }}</h1>
    @if($class->description)
        <p class="dash-subtitle">{{ $class->description }}</p>
    @else
        <p class="dash-subtitle">Manage sections and view enrolled students.</p>
    @endif
</div>

{{-- Flash messages --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Stats row --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card-v2">
            <div class="stat-icon-v2 accent-blue">
                <i class="bi bi-people-fill text-primary"></i>
            </div>
            <div>
                <div class="stat-val-v2">{{ $class->students_count }}</div>
                <div class="stat-label-v2">Total Students</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-v2">
            <div class="stat-icon-v2 accent-green">
                <i class="bi bi-diagram-3-fill text-success"></i>
            </div>
            <div>
                <div class="stat-val-v2">{{ $class->sections->count() }}</div>
                <div class="stat-label-v2">Sections</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Sections list --}}
    <div class="col-lg-8">
        {{-- Whole-class teacher --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="p-3 d-flex flex-wrap align-items-center gap-3">
                <div class="flex-grow-1">
                    <div class="fw-semibold"><i class="bi bi-person-badge me-2 text-success"></i>Class Teacher — whole class</div>
                    <div class="text-muted small">
                        Can mark daily attendance for every section of {{ $class->name }}.
                        @if($class->sections->isNotEmpty()) Or assign a teacher per section below. @endif
                    </div>
                </div>
                @include('admin.classes._class_teacher_select', ['section' => null, 'current' => $class->class_teacher_id])
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-section-head">
                <span class="card-section-title">
                    <i class="bi bi-diagram-3 me-2 text-primary"></i>Sections
                </span>
            </div>

            @if($class->sections->isEmpty())
                <div class="text-center py-5">
                    <div class="accent-blue mx-auto mb-3" style="width:64px;height:64px;border-radius:16px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-diagram-3 fs-3 text-primary"></i>
                    </div>
                    <p class="text-muted">No sections yet. Add your first section.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th>Section Name</th>
                                <th>Students</th>
                                <th>Capacity</th>
                                <th>Class Teacher</th>
                                <th>Status</th>
                                <th class="text-end">Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($class->sections as $sec)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="table-avatar accent-purple">
                                            <i class="bi bi-grid-fill text-purple small" style="color:#7C3AED"></i>
                                        </div>
                                        <span class="fw-semibold">{{ $sec->name }}</span>
                                    </div>
                                </td>
                                <td class="fw-semibold text-primary">{{ $sec->students_count }}</td>
                                <td class="text-muted">
                                    {{ $sec->capacity ? $sec->capacity . ' seats' : '—' }}
                                </td>
                                <td>@include('admin.classes._class_teacher_select', ['section' => $sec, 'current' => $sec->class_teacher_id])</td>
                                <td>
                                    @if($sec->capacity)
                                        @php $pct = $sec->capacity > 0 ? round(($sec->students_count / $sec->capacity) * 100) : 0; @endphp
                                        @if($pct >= 100)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Full</span>
                                        @elseif($pct >= 80)
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Almost Full</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Open</span>
                                        @endif
                                    @else
                                        <span class="badge bg-light text-muted border">No Limit</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('admin.classes.sections.destroy', [$class, $sec]) }}"
                                          method="POST" class="d-inline"
                                          onsubmit="return confirm('Remove section {{ $sec->name }}?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger rounded-3">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Add section form --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-section-head">
                <span class="card-section-title">
                    <i class="bi bi-plus-circle me-2 text-success"></i>Add Section
                </span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.classes.sections.store', $class) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Section Name <span class="text-danger">*</span></label>
                        <input type="text" name="name"
                               class="form-control rounded-3 @error('name') is-invalid @enderror"
                               placeholder="e.g. A, B, Morning, Evening"
                               value="{{ old('name') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Capacity <span class="text-muted">(optional)</span></label>
                        <input type="number" name="capacity" class="form-control rounded-3"
                               placeholder="Max students (leave blank = unlimited)"
                               value="{{ old('capacity') }}" min="1" max="500">
                        <div class="form-text">Leave blank for unlimited seats.</div>
                    </div>
                    <button type="submit" class="btn btn-army w-100 rounded-3">
                        <i class="bi bi-plus-lg me-2"></i>Add Section
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-3">
            <a href="{{ route('admin.classes.index') }}" class="btn btn-outline-secondary w-100 rounded-3">
                <i class="bi bi-arrow-left me-2"></i>Back to All Classes
            </a>
        </div>
    </div>
</div>
@endsection
