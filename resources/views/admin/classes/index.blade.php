@extends('layouts.app')

@section('title', $institute->typeLabel() . ' Classes')
@section('page_title', 'Classes & Sections')

@section('content')
<div class="dash-header">
    <div class="d-flex align-items-center gap-2 mb-1">
        <span class="badge {{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
    </div>
    <h1 class="dash-title">Classes & Sections</h1>
    <p class="dash-subtitle">Manage all classes and their sections in {{ $institute->name }}.</p>
</div>

{{-- Flash messages --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@error('classes')
    <div class="alert alert-danger border-0 rounded-3 mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}</div>
@enderror

<div class="row g-4">
    {{-- Left: class list --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-section-head">
                <span class="card-section-title">
                    <i class="bi bi-collection me-2 text-primary"></i>All Classes
                    <span class="badge bg-primary ms-2">{{ $classes->count() }}</span>
                </span>
                @if($classes->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bulkClassesModal">
                        <i class="bi bi-lightning-charge me-1"></i>Add standard classes
                    </button>
                @endif
            </div>

            @if($classes->isEmpty())
                <div class="p-4">
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="people-head-icon tone-indigo"><i class="bi bi-lightning-charge"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Set up all your classes in one click</h5>
                            <p class="text-muted small mb-0">The usual classes for a {{ strtolower($institute->typeLabel()) }} are ticked below. Untick any you don't have, choose the sections, and create them together.</p>
                        </div>
                    </div>
                    @include('admin.classes._bulk_form', ['idPrefix' => 'empty'])
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Class Name</th>
                                <th>Sections</th>
                                <th>Students</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($classes as $cls)
                            <tr>
                                <td class="text-muted small">{{ $cls->order ?: $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="table-avatar accent-green">
                                            <i class="bi bi-collection-fill text-success small"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold">{{ \App\Support\ClassTemplates::label($cls->name) }}</div>
                                            @if($cls->description)
                                                <div class="text-muted small">{{ $cls->description }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @forelse($cls->sections as $sec)
                                        <span class="badge bg-light text-dark border me-1">{{ $sec->name }}</span>
                                    @empty
                                        <span class="text-muted small">—</span>
                                    @endforelse
                                </td>
                                <td>
                                    <span class="fw-semibold text-primary">{{ $cls->students_count }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.classes.show', $cls) }}" class="btn btn-sm btn-outline-primary rounded-3 me-1">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form action="{{ route('admin.classes.destroy', $cls) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete {{ $cls->name }}? This will remove all its sections.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger rounded-3">
                                            <i class="bi bi-trash"></i>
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

    {{-- Right: quick add --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4" id="quick-add-class">
            <div class="card-section-head">
                <span class="card-section-title">
                    <i class="bi bi-plus-circle me-2 text-success"></i>Add one class
                </span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.classes.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Class Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3 @error('name') is-invalid @enderror"
                               placeholder="e.g. Grade 10, B.Sc CS, NEET Batch A"
                               value="{{ old('name') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Description <span class="text-muted">(optional)</span></label>
                        <input type="text" name="description" class="form-control rounded-3"
                               placeholder="Short description" value="{{ old('description') }}">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Display Order</label>
                        <input type="number" name="order" class="form-control rounded-3"
                               placeholder="0" value="{{ old('order', 0) }}" min="0" max="255">
                        <div class="form-text">Lower numbers appear first.</div>
                    </div>
                    <button type="submit" class="btn btn-army w-100 rounded-3">
                        <i class="bi bi-plus-lg me-2"></i>Create Class
                    </button>
                </form>
            </div>
        </div>

        {{-- Type-aware hint card --}}
        <div class="card border-0 rounded-4 mt-3" style="background:var(--army-light,#eff6ff);">
            <div class="card-body py-3">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-lightbulb-fill text-success mt-1"></i>
                    <div>
                        <div class="fw-semibold small mb-1">Naming Tips</div>
                        @php
                            $hints = match($institute->type ?? 'school') {
                                'school'     => ['Grade 1 – Grade 12', 'Primary, Middle, Senior'],
                                'college'    => ['B.Sc CS Sem 1', 'B.Com Year 2', 'MBA Batch 2025'],
                                'coaching'   => ['NEET Batch A', 'JEE Foundation', 'Class 10 Boards'],
                                'university' => ['CSE Dept Year 1', 'MBA 2nd Year', 'Law LLB Sem 3'],
                                default      => ['Grade 10', 'Class A', 'Batch 2025'],
                            };
                        @endphp
                        <ul class="mb-0 ps-3 small text-muted">
                            @foreach($hints as $h)
                                <li>{{ $h }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@if($classes->isNotEmpty())
    <div class="modal fade" id="bulkClassesModal" tabindex="-1" aria-labelledby="bulkClassesTitle">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkClassesTitle"><i class="bi bi-lightning-charge text-primary me-2"></i>Add standard classes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('admin.classes._bulk_form', ['idPrefix' => 'modal'])
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('.bulk-classes').forEach(function (form) {
    const boxes = () => form.querySelectorAll('input[name="classes[]"]:not(:disabled)');
    form.querySelector('[data-bulk-all]').addEventListener('click', e => { e.preventDefault(); boxes().forEach(b => b.checked = true); });
    form.querySelector('[data-bulk-none]').addEventListener('click', e => { e.preventDefault(); boxes().forEach(b => b.checked = false); });
});
</script>
@endpush
