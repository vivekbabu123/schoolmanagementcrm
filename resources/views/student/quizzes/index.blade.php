@extends('layouts.app')
@section('title', 'Quizzes')
@section('page_title', 'Online Quizzes')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Online Quizzes</h1>
        <p class="page-header-sub">{{ $institute->name }}</p>
    </div>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

@if($quizzes->isEmpty())
    <div class="dash-chart-card p-5 text-center">
        <i class="bi bi-patch-question fs-1 text-muted d-block mb-3"></i>
        <p class="text-muted">No quizzes available right now. Check back later!</p>
    </div>
@else
<div class="row g-3">
    @foreach($quizzes as $quiz)
    @php $attempted = in_array($quiz->id, $myAttempts); @endphp
    <div class="col-md-6 col-lg-4">
        <div class="dash-chart-card h-100">
            <div class="dash-chart-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="tbl-name fw-bold mb-0">{{ $quiz->title }}</h6>
                    @if($attempted)
                        <span class="badge-leave-approved">Done</span>
                    @else
                        <span class="badge-leave-approved" style="background:rgba(59,130,246,.1);color:#3b82f6;border-color:rgba(59,130,246,.3);">New</span>
                    @endif
                </div>
                @if($quiz->subject)
                    <div class="tbl-sub-text mb-2"><i class="bi bi-book me-1"></i>{{ $quiz->subject }}</div>
                @endif
                <div class="tbl-sub-text mb-3"><i class="bi bi-collection me-1"></i>{{ $quiz->eduClass?->name ?? 'All Classes' }}</div>

                <div class="d-flex gap-3 mb-3">
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->questions_count }}</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Questions</div>
                    </div>
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->total_marks }}</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Marks</div>
                    </div>
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->duration_minutes }}m</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Duration</div>
                    </div>
                </div>

                @if($quiz->description)
                    <p class="tbl-sub-text mb-3" style="font-size:.82rem;">{{ Str::limit($quiz->description, 80) }}</p>
                @endif

                @if($attempted)
                    <span class="mod-btn-primary w-100 d-block text-center opacity-75" style="cursor:not-allowed;">
                        <i class="bi bi-check-circle me-1"></i>Already Attempted
                    </span>
                @else
                    <a href="{{ route('student.quizzes.attempt', $quiz) }}" class="mod-btn-primary w-100 d-block text-center">
                        <i class="bi bi-play-fill me-1"></i>Start Quiz
                    </a>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection
