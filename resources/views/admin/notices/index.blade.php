@extends('layouts.app')
@section('title', 'Notice Board')
@section('page_title', 'Notice Board')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Notice Board</h1>
        <p class="page-header-sub">Post announcements for teachers, students, parents & staff</p>
    </div>
    <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#addNoticePanel">
        <i class="bi bi-plus-lg"></i> New Notice
    </button>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

@if($notices->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-warn">
                <i class="bi bi-megaphone fs-4"></i>
            </div>
            <p class="empty-state-text">No notices posted yet.</p>
            <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#addNoticePanel">
                <i class="bi bi-plus-lg me-1"></i>Post First Notice
            </button>
        </div>
    </div>
@else

{{-- Pinned notices first --}}
@php $pinned = $notices->filter(fn($n) => $n->is_pinned); @endphp
@if($pinned->count())
<p class="notice-section-label"><i class="bi bi-pin-angle-fill me-1"></i>Pinned</p>
@foreach($pinned as $notice)
    @include('admin.notices._card', ['notice' => $notice])
@endforeach
@endif

{{-- Regular notices --}}
@php $regular = $notices->reject(fn($n) => $n->is_pinned); @endphp
@if($regular->count())
<p class="notice-section-label mt-3"><i class="bi bi-list-ul me-1"></i>All Notices</p>
@foreach($regular as $notice)
    @include('admin.notices._card', ['notice' => $notice])
@endforeach
@endif

{{-- Pagination --}}
@if($notices->hasPages())
<div class="mt-3">{{ $notices->links('pagination::bootstrap-5') }}</div>
@endif

@endif

{{-- ── OFFCANVAS: Add Notice ────────────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="addNoticePanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-megaphone me-2 text-army"></i>Post New Notice</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('admin.notices.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Notice Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="mod-form-input" placeholder="e.g. School Holiday on 15 Aug"
                       value="{{ old('title') }}" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Content <span class="text-danger">*</span></label>
                <textarea name="content" class="mod-form-input" rows="5"
                          placeholder="Write notice details here…" required>{{ old('content') }}</textarea>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="mod-form-label">Type</label>
                    <select name="type" class="mod-form-select">
                        <option value="general">General</option>
                        <option value="academic">Academic</option>
                        <option value="finance">Finance</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="mod-form-label">Expires On</label>
                    <input type="date" name="expires_at" class="mod-form-input"
                           min="{{ now()->addDay()->toDateString() }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Visible To (leave empty = everyone)</label>
                <div class="d-flex flex-wrap gap-2 mt-1">
                    @foreach(['teacher'=>'Teachers','student'=>'Students','employee'=>'Employees','parent'=>'Parents'] as $val => $lbl)
                    <label class="notice-role-chip">
                        <input type="checkbox" name="target_roles[]" value="{{ $val }}" class="d-none notice-role-check">
                        <span>{{ $lbl }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <div class="mb-4 d-flex align-items-center gap-3">
                <label class="d-flex align-items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_pinned" value="1" class="form-check-input mt-0">
                    <span class="mod-form-label mb-0">Pin this notice</span>
                </label>
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-send me-1"></i> Publish Notice
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.querySelectorAll('.notice-role-chip').forEach(chip => {
    chip.addEventListener('click', () => {
        chip.querySelector('.notice-role-check').checked ^= 1;
        chip.classList.toggle('active');
    });
});
</script>
@endpush
