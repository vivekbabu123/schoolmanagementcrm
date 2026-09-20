@extends('layouts.app')
@section('title', 'My Documents')
@section('page_title', 'My Documents')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Documents</h1>
        <p class="page-header-sub">Upload your experience letters, degrees, and certificates</p>
    </div>
    <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#docPanel">
        <i class="bi bi-upload me-1"></i> Upload Document
    </button>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

@if($docs->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue"><i class="bi bi-briefcase fs-4"></i></div>
            <p class="empty-state-text">No documents uploaded. Add your experience letters and degrees.</p>
            <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#docPanel">
                <i class="bi bi-upload me-1"></i>Upload First Document
            </button>
        </div>
    </div>
@else
<div class="row g-3">
    @foreach($docs as $doc)
    <div class="col-12 col-md-6 col-lg-4">
        <div class="doc-card">
            <div class="doc-card-icon {{ $doc->typeColor() }}">
                <i class="bi {{ $doc->typeIcon() }}"></i>
            </div>
            <div class="doc-card-body">
                <div class="doc-type-chip">{{ $doc->typeLabel() }}</div>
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
                        <i class="bi bi-patch-check-fill me-1"></i>Verified by {{ $doc->verifier->name ?? 'Admin' }}
                    </div>
                @else
                    <div class="doc-pending-badge mt-2">
                        <i class="bi bi-hourglass-split me-1"></i>Pending verification
                    </div>
                @endif
            </div>
            <div class="doc-card-footer">
                <a href="{{ route('teacher.documents.view', $doc) }}" target="_blank" class="mat-btn-view">
                    <i class="bi bi-eye me-1"></i>View
                </a>
                <form method="POST" action="{{ route('teacher.documents.destroy', $doc) }}"
                      onsubmit="return confirm('Delete this document?')" class="flex-1">
                    @csrf @method('DELETE')
                    <button class="doc-btn-delete w-100">
                        <i class="bi bi-trash3 me-1"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif

@include('partials.document_upload_panel', [
    'storeRoute' => 'teacher.documents.store',
    'panelId'    => 'docPanel',
    'types'      => [
        'experience_letter' => 'Experience Letter',
        'degree'            => 'Degree / Diploma',
        'certificate'       => 'Certificate',
        'marksheet'         => 'Marksheet',
        'id_proof'          => 'ID Proof',
        'other'             => 'Other',
    ],
])

@endsection
