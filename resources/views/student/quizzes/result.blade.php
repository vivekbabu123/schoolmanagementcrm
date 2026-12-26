@extends('layouts.app')
@section('title', 'Quiz Result')
@section('page_title', 'Quiz Result')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $attempt->quiz->title }} — Result</h1>
        <p class="page-header-sub">Submitted {{ $attempt->completed_at?->format('d M Y, h:i A') }}</p>
    </div>
    <a href="{{ route('student.quizzes.index') }}" class="btn-export"><i class="bi bi-arrow-left me-1"></i>All Quizzes</a>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

{{-- Score Card --}}
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="dash-chart-card text-center p-4">
            <div class="mb-2" style="font-size:3.5rem;font-weight:900;color:{{ $attempt->percentage() >= 50 ? '#2563eb' : '#ef4444' }};">
                {{ $attempt->percentage() }}%
            </div>
            <div class="fw-bold mb-1">{{ $attempt->score }}/{{ $attempt->total_marks }} Marks</div>
            <div class="tbl-sub-text mb-3">Grade: <strong>{{ $attempt->grade() }}</strong></div>
            @if($attempt->percentage() >= 50)
                <span class="badge-leave-approved"><i class="bi bi-patch-check-fill me-1"></i>Passed</span>
            @else
                <span class="badge-leave-rejected"><i class="bi bi-x-circle-fill me-1"></i>Failed</span>
            @endif
        </div>
    </div>
    <div class="col-md-8">
        <div class="dash-chart-card p-4 h-100">
            <div class="row g-3 text-center">
                <div class="col-6 col-md-3">
                    <div class="fw-bold text-army" style="font-size:1.8rem;">{{ $attempt->quiz->questions->count() }}</div>
                    <div class="tbl-sub-text">Total Questions</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="fw-bold text-success" style="font-size:1.8rem;">{{ $attempt->correct_count }}</div>
                    <div class="tbl-sub-text">Correct</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="fw-bold text-danger" style="font-size:1.8rem;">{{ $attempt->wrong_count }}</div>
                    <div class="tbl-sub-text">Wrong</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="fw-bold text-muted" style="font-size:1.8rem;">{{ $attempt->quiz->questions->count() - $attempt->correct_count - $attempt->wrong_count }}</div>
                    <div class="tbl-sub-text">Skipped</div>
                </div>
            </div>
            @if($attempt->timeTaken())
            <div class="mt-3 text-center tbl-sub-text">
                <i class="bi bi-clock me-1"></i>Time taken: {{ $attempt->timeTaken() }}
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Question Review --}}
<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-clipboard2-check me-2 text-army"></i>Answer Review</span>
    </div>
    <div class="p-4">
        @foreach($attempt->quiz->questions as $i => $q)
        @php $given = $attempt->answers[$q->id] ?? null; $correct = $q->correct_answer; @endphp
        <div class="p-3 mb-3 rounded-3 {{ $given === $correct ? 'quiz-review-correct' : ($given ? 'quiz-review-wrong' : 'quiz-review-skipped') }}">
            <div class="fw-semibold mb-2">
                @if($given === $correct)
                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                @elseif($given)
                    <i class="bi bi-x-circle-fill text-danger me-2"></i>
                @else
                    <i class="bi bi-dash-circle-fill text-muted me-2"></i>
                @endif
                <span class="text-army me-1">Q{{ $i+1 }}.</span>{{ $q->question }}
            </div>
            <div class="row g-2">
                @foreach(['a','b','c','d'] as $opt)
                    @if($q->{'option_'.$opt})
                    <div class="col-md-6">
                        <div class="p-2 rounded-2 d-flex align-items-center gap-2
                            {{ $opt === $correct ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : '' }}
                            {{ $opt === $given && $given !== $correct ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : '' }}">
                            <span class="fw-bold {{ $opt === $correct ? 'text-success' : ($opt === $given ? 'text-danger' : 'text-muted') }}">{{ strtoupper($opt) }}.</span>
                            <span class="small">{{ $q->{'option_'.$opt} }}</span>
                            @if($opt === $correct)<i class="bi bi-check-circle-fill text-success ms-auto"></i>@endif
                            @if($opt === $given && $given !== $correct)<i class="bi bi-x-circle-fill text-danger ms-auto"></i>@endif
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
            @if(!$given)
                <div class="tbl-sub-text mt-2"><i class="bi bi-dash-circle me-1"></i>Skipped — Correct: <strong>{{ strtoupper($correct) }}. {{ $q->{'option_'.$correct} }}</strong></div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endsection
