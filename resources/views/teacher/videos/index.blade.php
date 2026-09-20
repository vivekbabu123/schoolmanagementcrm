@extends('layouts.app')
@section('title', 'Video Lectures')
@section('page_title', 'Video Lectures')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
    </div>
    <h1 class="mod-page-title">My Video Lectures</h1>
    <p class="mod-page-subtitle">Upload and manage video lessons for your students.</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>
@endif

<div class="row g-4">

    {{-- Left: Video Grid --}}
    <div class="col-lg-7">
        @if($videos->isEmpty())
            <div class="mod-card">
                <div class="empty-state-box">
                    <div class="empty-state-icon empty-state-icon-video"><i class="bi bi-camera-video"></i></div>
                    <p class="empty-state-text">You have not uploaded any lectures yet.</p>
                </div>
            </div>
        @else
            <div class="video-grid">
                @foreach($videos as $video)
                <div class="video-card">
                    <div class="video-thumb-wrap">
                        @if($video->youtubeId())
                            <img src="{{ $video->thumbnailUrl() }}" alt="{{ $video->title }}" class="video-thumb-img">
                        @else
                            <div class="video-thumb-placeholder"><i class="bi bi-camera-video"></i></div>
                        @endif
                        <div class="video-play-overlay">
                            <div class="video-play-btn"><i class="bi bi-play-fill"></i></div>
                        </div>
                        @if(!$video->is_published)
                            <div class="video-unpublished-overlay">
                                <i class="bi bi-eye-slash"></i> Draft
                            </div>
                        @endif
                        @if($video->duration_minutes)
                            <div class="video-duration-chip">{{ $video->duration_minutes }} min</div>
                        @endif
                    </div>
                    <div class="video-card-body">
                        @if($video->subject)
                            <span class="video-subject-pill">{{ $video->subject }}</span>
                        @endif
                        @if($video->eduClass)
                            <span class="video-class-pill">{{ $video->eduClass->name }}</span>
                        @endif
                        <div class="video-title">{{ $video->title }}</div>
                        @if($video->description)
                            <p class="text-muted small mb-0">{{ Str::limit($video->description, 80) }}</p>
                        @endif
                        <div class="video-meta-row">
                            <div class="video-meta-uploader">
                                <i class="bi bi-clock"></i>
                                {{ $video->created_at->diffForHumans() }}
                            </div>
                            <div class="d-flex gap-1">
                                {{-- Publish toggle --}}
                                <form action="{{ route('teacher.videos.toggle', $video) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="{{ $video->is_published ? 'btn-unpublish' : 'btn-publish' }}">
                                        <i class="bi bi-{{ $video->is_published ? 'eye-slash' : 'eye' }}"></i>
                                        {{ $video->is_published ? 'Unpublish' : 'Publish' }}
                                    </button>
                                </form>
                                {{-- Delete --}}
                                <form action="{{ route('teacher.videos.destroy', $video) }}" method="POST"
                                      onsubmit="return confirm('Delete this video?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger rounded-3">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Right: Add Video Form --}}
    <div class="col-lg-5">
        <div class="add-video-card">
            <div class="add-video-head">
                <i class="bi bi-camera-video-fill text-primary"></i> Add New Lecture
            </div>
            <div class="add-video-body">
                <form action="{{ route('teacher.videos.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="mod-form-label">Lecture Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="mod-form-input @error('title') is-invalid @enderror"
                               placeholder="e.g. Introduction to Algebra"
                               value="{{ old('title') }}" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="mod-form-label">Class</label>
                            <select name="edu_class_id" class="mod-form-select">
                                <option value="">All Classes</option>
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}" {{ old('edu_class_id') == $cls->id ? 'selected' : '' }}>
                                        {{ $cls->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="mod-form-label">Subject</label>
                            <input type="text" name="subject" class="mod-form-input"
                                   placeholder="Maths, Science…" value="{{ old('subject') }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="mod-form-label">Video Type <span class="text-danger">*</span></label>
                        <select name="video_type" class="mod-form-select">
                            <option value="youtube" {{ old('video_type','youtube') === 'youtube' ? 'selected' : '' }}>YouTube</option>
                            <option value="link"    {{ old('video_type') === 'link' ? 'selected' : '' }}>External Link</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="mod-form-label">Video URL <span class="text-danger">*</span></label>
                        <input type="url" name="video_url" class="mod-form-input @error('video_url') is-invalid @enderror"
                               placeholder="https://www.youtube.com/watch?v=..."
                               value="{{ old('video_url') }}" required>
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="mod-form-label">Description</label>
                            <textarea name="description" class="mod-form-input" rows="2"
                                      placeholder="What this lecture covers…">{{ old('description') }}</textarea>
                        </div>
                        <div class="col-5">
                            <label class="mod-form-label">Duration (min)</label>
                            <input type="number" name="duration_minutes" class="mod-form-input"
                                   placeholder="45" min="1" value="{{ old('duration_minutes') }}">
                        </div>
                    </div>

                    <div class="mb-4 d-flex align-items-center gap-2">
                        <input type="checkbox" name="is_published" value="1" id="pubCheck"
                               {{ old('is_published') ? 'checked' : '' }} class="form-check-input">
                        <label for="pubCheck" class="mod-form-label mb-0">Publish immediately</label>
                    </div>

                    <button type="submit" class="mod-btn-primary">
                        <i class="bi bi-cloud-upload me-1"></i> Add Lecture
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection
