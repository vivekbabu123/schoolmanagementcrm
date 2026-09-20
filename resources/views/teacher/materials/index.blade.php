@extends('layouts.app')
@section('title', 'Study Materials')
@section('page_title', 'Study Materials')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Study Materials</h1>
        <p class="page-header-sub">Upload PDFs, presentations and documents for your students</p>
    </div>
    <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#uploadPanel">
        <i class="bi bi-upload me-1"></i> Upload Material
    </button>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="mod-alert mod-alert-danger mb-3">
        <i class="bi bi-x-circle-fill me-2"></i>{{ session('error') }}
    </div>
@endif

<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Type</th>
                    <th>Size</th>
                    <th>Download</th>
                    <th>Uploaded</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($materials as $i => $mat)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi {{ $mat->fileIcon() }} {{ $mat->fileIconColor() }} fs-5"></i>
                            <span class="tbl-name">{{ $mat->title }}</span>
                        </div>
                        @if($mat->description)
                            <div class="text-muted tbl-sub-text">{{ Str::limit($mat->description,60) }}</div>
                        @endif
                    </td>
                    <td>{{ $mat->subject ?? '—' }}</td>
                    <td>{{ $mat->eduClass->name ?? 'All Classes' }}</td>
                    <td>
                        <span class="mat-type-chip mat-type-{{ $mat->file_type }}">
                            {{ strtoupper($mat->file_type) }}
                        </span>
                    </td>
                    <td class="text-muted">{{ $mat->fileSizeLabel() }}</td>
                    <td>
                        @if($mat->allow_download)
                            <span class="tbl-status-dot tbl-status-active"></span>Allowed
                        @else
                            <span class="tbl-status-dot tbl-status-inactive"></span>Blocked
                        @endif
                    </td>
                    <td class="text-muted">{{ $mat->created_at->format('d M Y') }}</td>
                    <td>
                        <form method="POST" action="{{ route('teacher.materials.destroy', $mat) }}"
                              onsubmit="return confirm('Delete this material?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger border-0 rounded-2 px-2">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-file-earmark-pdf d-block fs-2 mb-2 opacity-25"></i>
                        No materials uploaded yet.
                        <button class="btn btn-link btn-sm p-0" data-bs-toggle="offcanvas" data-bs-target="#uploadPanel">
                            Upload first material
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ── OFFCANVAS: Upload Material ───────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="uploadPanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-upload me-2 text-army"></i>Upload Study Material</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('teacher.materials.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="mod-form-input" placeholder="e.g. Chapter 3 Notes" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Subject</label>
                <input type="text" name="subject" class="mod-form-input" placeholder="e.g. Mathematics">
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Class (optional)</label>
                <select name="edu_class_id" class="mod-form-select">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Description</label>
                <textarea name="description" class="mod-form-input" rows="3"
                          placeholder="Brief description of the material…"></textarea>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">File <span class="text-danger">*</span></label>
                <div class="import-zone" id="matDropZone">
                    <i class="bi bi-file-earmark-arrow-up fs-3 text-muted d-block mb-2"></i>
                    <p class="text-muted small mb-2">Drag & drop or click to choose file</p>
                    <p class="text-muted tbl-sub-text">PDF, DOC, PPT, Images — max 10MB</p>
                    <input type="file" id="matFile" name="file" class="d-none" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png">
                    <label for="matFile" class="btn-import doc-browse-label mt-1">
                        Browse Files
                    </label>
                    <div id="matFileName" class="mt-2 text-army fw-semibold tbl-sub-text"></div>
                </div>
            </div>

            <div class="mb-4">
                <label class="d-flex align-items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="allow_download" value="1" class="form-check-input mt-0">
                    <span class="mod-form-label mb-0">Allow students to download this file</span>
                </label>
                <p class="text-muted tbl-sub-text mt-1">
                    <i class="bi bi-info-circle me-1"></i>If unchecked, students can only view online.
                </p>
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-upload me-1"></i> Upload Material
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
const inp = document.getElementById('matFile');
const lbl = document.getElementById('matFileName');
inp.addEventListener('change', () => {
    lbl.textContent = inp.files[0] ? inp.files[0].name : '';
});
const zone = document.getElementById('matDropZone');
zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('import-zone-active'); });
zone.addEventListener('dragleave', () => zone.classList.remove('import-zone-active'));
zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('import-zone-active');
    if (e.dataTransfer.files[0]) { inp.files = e.dataTransfer.files; lbl.textContent = e.dataTransfer.files[0].name; }
});
</script>
@endpush
