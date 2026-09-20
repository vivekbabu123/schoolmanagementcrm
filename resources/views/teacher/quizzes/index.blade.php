@extends('layouts.app')
@section('title', 'My Quizzes')
@section('page_title', 'Quizzes')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Quiz Management</h1>
        <p class="page-header-sub">Create and manage MCQ quizzes for your students</p>
    </div>
    <a href="{{ route('teacher.quizzes.create') }}" class="btn-add-new">
        <i class="bi bi-plus-lg me-1"></i>Create Quiz
    </a>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

@if($quizzes->isEmpty())
    <div class="dash-chart-card p-5 text-center">
        <i class="bi bi-patch-question fs-1 text-muted d-block mb-3"></i>
        <h6 class="fw-semibold mb-2">No Quizzes Created Yet</h6>
        <p class="text-muted small mb-3">Create your first MCQ quiz for students.</p>
        <a href="{{ route('teacher.quizzes.create') }}" class="btn-add-new">
            <i class="bi bi-plus-lg me-1"></i>Create Quiz
        </a>
    </div>
@else
<div class="row g-3">
    @foreach($quizzes as $quiz)
    <div class="col-md-6 col-lg-4">
        <div class="dash-chart-card h-100">
            <div class="dash-chart-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="tbl-name fw-bold mb-0">{{ $quiz->title }}</h6>
                    @if($quiz->is_active)
                        <span class="badge-leave-approved">Active</span>
                    @else
                        <span class="badge-leave-pending">Draft</span>
                    @endif
                </div>
                @if($quiz->subject)
                    <div class="tbl-sub-text mb-2"><i class="bi bi-book me-1"></i>{{ $quiz->subject }}</div>
                @endif
                <div class="tbl-sub-text mb-3">
                    <i class="bi bi-collection me-1"></i>{{ $quiz->eduClass?->name ?? 'All Classes' }}
                </div>
                <div class="d-flex gap-3 mb-3">
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->questions_count }}</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Questions</div>
                    </div>
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->total_marks }}</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Total Marks</div>
                    </div>
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->duration_minutes }}m</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Duration</div>
                    </div>
                    <div class="text-center">
                        <div class="fw-bold text-army">{{ $quiz->attempts_count }}</div>
                        <div class="tbl-sub-text" style="font-size:.7rem;">Attempts</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('teacher.quizzes.show', $quiz) }}" class="mod-btn-primary flex-1 text-center">
                        <i class="bi bi-eye me-1"></i>View
                    </a>
                    <form method="POST" action="{{ route('teacher.quizzes.toggle', $quiz) }}">
                        @csrf
                        <button type="submit" class="btn-export">
                            <i class="bi bi-{{ $quiz->is_active ? 'pause-fill' : 'play-fill' }}"></i>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('teacher.quizzes.destroy', $quiz) }}"
                          onsubmit="return confirm('Delete this quiz?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="doc-btn-delete">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@if($quizzes->hasPages())<div class="mt-3">{{ $quizzes->links() }}</div>@endif
@endif
@endsection
