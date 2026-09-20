@extends('layouts.app')
@section('title', 'Study Materials')
@section('page_title', 'Study Materials')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Study Materials</h1>
        <p class="page-header-sub">View notes, PDFs and documents shared by your teachers</p>
    </div>
</div>

@if($materials->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue">
                <i class="bi bi-file-earmark-pdf fs-4"></i>
            </div>
            <p class="empty-state-text">No study materials available yet.</p>
        </div>
    </div>
@else
<div class="row g-3">
    @foreach($materials as $mat)
    <div class="col-12 col-md-6 col-lg-4">
        <div class="mat-card">
            <div class="mat-card-icon mat-icon-{{ $mat->file_type }}">
                <i class="bi {{ $mat->fileIcon() }}"></i>
            </div>
            <div class="mat-card-body">
                <div class="mat-type-chip mat-type-{{ $mat->file_type }}">{{ strtoupper($mat->file_type) }}</div>
                <h6 class="mat-card-title">{{ $mat->title }}</h6>
                @if($mat->subject)
                    <div class="mat-card-subject"><i class="bi bi-book me-1"></i>{{ $mat->subject }}</div>
                @endif
                @if($mat->description)
                    <p class="mat-card-desc">{{ Str::limit($mat->description, 80) }}</p>
                @endif
                <div class="mat-card-meta">
                    <span><i class="bi bi-person me-1"></i>{{ $mat->uploader->name ?? 'Teacher' }}</span>
                    <span>{{ $mat->created_at->format('d M Y') }}</span>
                </div>
            </div>
            <div class="mat-card-footer">
                <a href="{{ route('student.materials.view', $mat) }}" target="_blank" class="mat-btn-view">
                    <i class="bi bi-eye me-1"></i> View
                </a>
                @if($mat->allow_download)
                    <a href="{{ route('student.materials.view', $mat) }}" download class="mat-btn-download">
                        <i class="bi bi-download me-1"></i> Download
                    </a>
                @else
                    <span class="mat-no-download" title="Download not allowed">
                        <i class="bi bi-lock me-1"></i> View Only
                    </span>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif

@endsection
