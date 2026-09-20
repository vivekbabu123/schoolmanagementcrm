@extends('layouts.app')
@section('title', 'Notice Board')
@section('page_title', 'Notice Board')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Notice Board</h1>
        <p class="page-header-sub">{{ $institute->name }}</p>
    </div>
</div>

@if($notices->isEmpty())
    <div class="dash-chart-card p-5 text-center">
        <i class="bi bi-megaphone fs-1 text-muted mb-3 d-block"></i>
        <p class="text-muted">No notices have been published yet.</p>
    </div>
@else
    <div class="row g-3">
        @foreach($notices as $notice)
        <div class="col-12">
            <div class="dash-chart-card {{ $notice->is_pinned ? 'border-army' : '' }}">
                <div class="d-flex align-items-start gap-3 p-3">
                    <div class="notice-type-icon {{ $notice->typeBadgeClass() }}-icon">
                        <i class="bi {{ $notice->typeIcon() }}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <span class="tbl-name fw-bold">{{ $notice->title }}</span>
                            @if($notice->is_pinned)
                                <span class="badge-pinned"><i class="bi bi-pin-fill me-1"></i>Pinned</span>
                            @endif
                            <span class="{{ $notice->typeBadgeClass() }}">{{ ucfirst($notice->type) }}</span>
                        </div>
                        <p class="tbl-sub-text mb-2">{{ $notice->content }}</p>
                        <div class="tbl-sub-text">
                            <i class="bi bi-person-circle me-1"></i>{{ $notice->creator?->name ?? 'Admin' }}
                            &bull; <i class="bi bi-clock me-1"></i>{{ $notice->created_at->diffForHumans() }}
                            @if($notice->expires_at)
                                &bull; <i class="bi bi-calendar-x me-1"></i>Expires {{ $notice->expires_at->format('d M Y') }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $notices->links() }}</div>
@endif
@endsection
