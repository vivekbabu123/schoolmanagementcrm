@extends('layouts.app')
@section('title', 'Staff Documents')
@section('page_title', 'Staff Documents')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Staff Documents</h1>
        <p class="page-header-sub">View and verify documents uploaded by teachers and staff</p>
    </div>
</div>

{{-- Role filter + user selector --}}
<form method="GET" action="{{ route('admin.documents.index') }}" class="d-flex gap-2 align-items-center mb-4 flex-wrap">
    <select name="role" class="tbl-filter-select" onchange="this.form.submit()">
        <option value="teacher" {{ $role==='teacher' ? 'selected' : '' }}>Teachers</option>
        <option value="employee" {{ $role==='employee' ? 'selected' : '' }}>Employees</option>
    </select>
    <select name="user_id" class="tbl-filter-select" onchange="this.form.submit()">
        <option value="">-- Select Staff Member --</option>
        @foreach($users as $u)
            <option value="{{ $u->id }}" {{ $selected == $u->id ? 'selected' : '' }}>
                {{ $u->name }} ({{ $u->documents_count }} docs)
            </option>
        @endforeach
    </select>
</form>

@if($selected && $docs->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-warn"><i class="bi bi-file-earmark-x fs-4"></i></div>
            <p class="empty-state-text">No documents uploaded by this staff member.</p>
        </div>
    </div>
@elseif($docs->isNotEmpty())
<div class="row g-3">
    @foreach($docs as $doc)
    <div class="col-12 col-md-6 col-lg-4">
        <div class="doc-card {{ $doc->is_verified ? 'doc-verified' : '' }}">
            <div class="doc-card-icon {{ $doc->typeColor() }}">
                <i class="bi {{ $doc->typeIcon() }}"></i>
            </div>
            <div class="doc-card-body">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <div class="doc-type-chip">{{ $doc->typeLabel() }}</div>
                    @if($doc->is_verified)
                        <span class="doc-verified-chip"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                    @endif
                </div>
                <h6 class="doc-card-title">{{ $doc->title }}</h6>
                @if($doc->description)
                    <p class="doc-card-desc">{{ Str::limit($doc->description, 70) }}</p>
                @endif
                <div class="doc-card-meta">
                    <span><i class="bi bi-paperclip me-1"></i>{{ $doc->file_name }}</span>
                    <span>{{ $doc->fileSizeLabel() }}</span>
                </div>
                @if($doc->is_verified)
                    <div class="doc-verified-badge mt-2">
                        <i class="bi bi-person-check me-1"></i>{{ $doc->verifier->name ?? 'Admin' }}
                        &bull; {{ $doc->verified_at->format('d M Y') }}
                    </div>
                @endif
            </div>
            <div class="doc-card-footer">
                <a href="{{ route('admin.documents.view', $doc) }}" target="_blank" class="mat-btn-view">
                    <i class="bi bi-eye me-1"></i>View
                </a>
                <form method="POST" action="{{ route('admin.documents.verify', $doc) }}" class="flex-1">
                    @csrf
                    <button class="{{ $doc->is_verified ? 'doc-btn-unverify' : 'doc-btn-verify' }} w-100">
                        @if($doc->is_verified)
                            <i class="bi bi-patch-minus me-1"></i>Unverify
                        @else
                            <i class="bi bi-patch-check me-1"></i>Verify
                        @endif
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@elseif(!$selected)
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue"><i class="bi bi-person-vcard fs-4"></i></div>
            <p class="empty-state-text">Select a staff member to view their documents.</p>
        </div>
    </div>
@endif

@if(session('success'))
    <div class="mod-alert mod-alert-success mt-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

@endsection
