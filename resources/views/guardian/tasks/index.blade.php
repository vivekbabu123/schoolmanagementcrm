@extends('layouts.app')
@section('title', 'Tasks from Teachers')
@section('page_title', 'Tasks from Teachers')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Tasks from Teachers</h1>
        <p class="page-header-sub">Tasks assigned to you by your child's teachers</p>
    </div>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

@if($tasks->isEmpty())
    <div class="dash-chart-card p-5 text-center">
        <i class="bi bi-clipboard2-check fs-1 text-muted d-block mb-3"></i>
        <h6 class="fw-semibold mb-2">No Tasks Yet</h6>
        <p class="text-muted small">Tasks assigned to you by teachers will show up here.</p>
    </div>
@else
<div class="row g-3">
    @foreach($tasks as $task)
    <div class="col-12 col-md-6 col-lg-4">
        <div class="leave-review-card">
            <div class="leave-review-card-top">
                <div class="d-flex align-items-center gap-2">
                    <div class="tbl-avatar tbl-avatar-army">
                        {{ strtoupper(substr($task->student->name ?? '?',0,1)) }}
                    </div>
                    <div>
                        <div class="leave-student-name">{{ $task->student->name ?? '—' }}</div>
                        <div class="leave-student-meta">From {{ $task->teacher->name ?? 'Teacher' }}</div>
                    </div>
                </div>
                <span class="leave-type-chip {{ $task->priorityBadgeClass() }}">
                    {{ ucfirst($task->priority) }}
                </span>
            </div>

            <div class="leave-reason-box">
                <div class="fw-semibold mb-1">{{ $task->title }}</div>
                @if($task->description)
                    <span>{{ $task->description }}</span>
                @endif
            </div>

            <div class="d-flex align-items-center justify-content-between mt-2">
                <span class="text-muted tbl-sub-text">
                    @if($task->due_date)
                        <i class="bi bi-calendar-event me-1"></i>Due {{ $task->due_date->format('d M Y') }}
                    @endif
                </span>
                <span class="{{ $task->statusBadgeClass() }}">
                    {{ $task->status === 'completed' ? 'Completed' : ($task->isOverdue() ? 'Overdue' : 'Pending') }}
                </span>
            </div>

            @if($task->status === 'pending')
            <form method="POST" action="{{ route('guardian.tasks.complete', $task) }}" class="mt-3">
                @csrf
                <button class="mod-btn-success w-100">
                    <i class="bi bi-check-circle me-1"></i> Mark as Completed
                </button>
            </form>
            @endif
        </div>
    </div>
    @endforeach
</div>
@endif

@endsection
