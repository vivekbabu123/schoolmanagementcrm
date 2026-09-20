@extends('layouts.app')
@section('title', 'Video Lectures')
@section('page_title', 'Video Lectures')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
        @if($student->eduClass)
            <span class="badge bg-light text-dark border">{{ $student->eduClass->name }}</span>
        @endif
    </div>
    <h1 class="mod-page-title">Video Lectures</h1>
    <p class="mod-page-subtitle">Watch recorded lessons from your teachers.</p>
</div>

@if($videos->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-video"><i class="bi bi-camera-video"></i></div>
            <p class="empty-state-text">No video lectures available yet. Check back soon.</p>
        </div>
    </div>
@else

{{-- Subject filter tabs --}}
@php $subjects = $videos->pluck('subject')->filter()->unique()->values(); @endphp
@if($subjects->count() > 1)
<div class="d-flex flex-wrap gap-2 mb-3">
    <button class="btn btn-sm btn-dark rounded-pill" onclick="filterVideos('all')">All</button>
    @foreach($subjects as $sub)
        <button class="btn btn-sm btn-outline-secondary rounded-pill" onclick="filterVideos('{{ $sub }}')">
            {{ $sub }}
        </button>
    @endforeach
</div>
@endif

<div class="video-grid" id="videoGrid">
    @foreach($videos as $video)
    <div class="video-card" data-subject="{{ $video->subject }}">
        <div class="video-thumb-wrap">
            @if($video->youtubeId())
                <img src="{{ $video->thumbnailUrl() }}" alt="{{ $video->title }}" class="video-thumb-img">
            @else
                <div class="video-thumb-placeholder"><i class="bi bi-camera-video"></i></div>
            @endif

            @if($video->youtubeId())
            <div class="video-play-overlay"
                 onclick="openVideo('{{ $video->embedUrl() }}', '{{ addslashes($video->title) }}')">
                <div class="video-play-btn"><i class="bi bi-play-fill"></i></div>
            </div>
            @else
            <a href="{{ $video->video_url }}" target="_blank" class="video-play-overlay">
                <div class="video-play-btn"><i class="bi bi-box-arrow-up-right"></i></div>
            </a>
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
                    <i class="bi bi-person-circle"></i>
                    {{ $video->uploadedBy->name ?? 'Teacher' }}
                </div>
                <div class="text-muted small">
                    {{ $video->published_at?->format('d M') ?? $video->created_at->format('d M') }}
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Video player modal --}}
<div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 bg-black rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-black px-4 py-3">
                <h6 class="modal-title text-white mb-0" id="videoModalTitle"></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="video-embed-wrap rounded-0">
                <iframe id="videoFrame" class="video-embed-iframe" allowfullscreen
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture">
                </iframe>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function openVideo(url, title) {
    document.getElementById('videoFrame').src = url + '?autoplay=1';
    document.getElementById('videoModalTitle').textContent = title;
    new bootstrap.Modal(document.getElementById('videoModal')).show();
}

document.getElementById('videoModal').addEventListener('hidden.bs.modal', function(){
    document.getElementById('videoFrame').src = '';
});

function filterVideos(subject) {
    document.querySelectorAll('#videoGrid .video-card').forEach(card => {
        card.style.display = (subject === 'all' || card.dataset.subject === subject) ? '' : 'none';
    });
}
</script>
@endpush
