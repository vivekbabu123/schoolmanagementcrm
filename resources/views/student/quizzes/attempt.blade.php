@extends('layouts.app')
@section('title', 'Attempt: ' . $quiz->title)
@section('page_title', 'Quiz Attempt')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $quiz->title }}</h1>
        <p class="page-header-sub">{{ $quiz->questions->count() }} questions &bull; {{ $quiz->total_marks }} marks &bull; {{ $quiz->duration_minutes }} minutes</p>
    </div>
    <div class="quiz-timer fw-bold text-army" id="timerDisplay">{{ $quiz->duration_minutes }}:00</div>
</div>

<form method="POST" action="{{ route('student.quizzes.submit', $quiz) }}" id="quizAttemptForm">
@csrf

<div class="row g-3">
    <div class="col-lg-8">
        @foreach($questions as $i => $q)
        <div class="dash-chart-card mb-3">
            <div class="dash-chart-body p-4">
                <div class="fw-semibold mb-3">
                    <span class="text-army me-2 fw-bold">Q{{ $i+1 }}.</span>{{ $q->question }}
                    <span class="tbl-sub-text ms-2">({{ $q->marks }} mark{{ $q->marks > 1 ? 's' : '' }})</span>
                </div>
                <div class="row g-2">
                    @foreach(['a','b','c','d'] as $opt)
                        @if($q->{'option_'.$opt})
                        <div class="col-md-6">
                            <label class="quiz-option-label w-100">
                                <input type="radio" name="answers[{{ $q->id }}]" value="{{ $opt }}" class="quiz-radio">
                                <span class="quiz-option-text">
                                    <span class="quiz-opt-key">{{ strtoupper($opt) }}</span>
                                    {{ $q->{'option_'.$opt} }}
                                </span>
                            </label>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="col-lg-4">
        <div class="dash-chart-card" style="position:sticky;top:80px;">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-clock me-2 text-army"></i>Timer</span>
            </div>
            <div class="p-4 text-center">
                <div class="fw-bold text-army" id="bigTimer" style="font-size:2.5rem;font-weight:900;letter-spacing:-.05em;">{{ $quiz->duration_minutes }}:00</div>
                <div class="tbl-sub-text mb-4">Time Remaining</div>

                <div class="dash-list-row">
                    <span class="tbl-sub-text">Questions</span>
                    <span class="fw-bold">{{ $questions->count() }}</span>
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Total Marks</span>
                    <span class="fw-bold text-army">{{ $quiz->total_marks }}</span>
                </div>

                <div class="mt-4">
                    <button type="submit" class="mod-btn-primary w-100" onclick="return confirm('Submit quiz? You cannot change answers after submission.')">
                        <i class="bi bi-send-fill me-2"></i>Submit Quiz
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</form>

@push('scripts')
<script>
const durationSecs = {{ $quiz->duration_minutes * 60 }};
let remaining = durationSecs;

function updateTimer() {
    const m = Math.floor(remaining / 60).toString().padStart(2,'0');
    const s = (remaining % 60).toString().padStart(2,'0');
    const display = m + ':' + s;
    document.getElementById('timerDisplay').textContent = display;
    document.getElementById('bigTimer').textContent = display;
    if (remaining <= 60) {
        document.getElementById('bigTimer').style.color = '#ef4444';
    }
    if (remaining <= 0) {
        document.getElementById('quizAttemptForm').submit();
        return;
    }
    remaining--;
    setTimeout(updateTimer, 1000);
}
updateTimer();
</script>
@endpush
@endsection
