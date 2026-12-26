@extends('layouts.app')
@section('title', $quiz->title)
@section('page_title', 'Quiz Details')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">{{ $quiz->title }}</h1>
        <p class="page-header-sub">{{ $quiz->subject ?? 'General' }} &bull; {{ $quiz->eduClass?->name ?? 'All Classes' }}</p>
    </div>
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('teacher.quizzes.toggle', $quiz) }}">
            @csrf
            <button type="submit" class="{{ $quiz->is_active ? 'btn-export' : 'btn-add-new' }}">
                <i class="bi bi-{{ $quiz->is_active ? 'pause-fill' : 'play-fill' }} me-1"></i>
                {{ $quiz->is_active ? 'Deactivate' : 'Activate' }}
            </button>
        </form>
        <a href="{{ route('teacher.quizzes.index') }}" class="btn-export"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head"><span class="dash-chart-title"><i class="bi bi-info-circle me-2 text-army"></i>Quiz Info</span></div>
            <div class="p-3">
                <div class="dash-list-row"><span class="tbl-sub-text">Status</span>
                    @if($quiz->is_active)<span class="badge-leave-approved">Active</span>@else<span class="badge-leave-pending">Draft</span>@endif
                </div>
                <div class="dash-list-row"><span class="tbl-sub-text">Questions</span><span class="tbl-name fw-bold">{{ $quiz->questionCount() }}</span></div>
                <div class="dash-list-row"><span class="tbl-sub-text">Total Marks</span><span class="tbl-name fw-bold text-army">{{ $quiz->total_marks }}</span></div>
                <div class="dash-list-row"><span class="tbl-sub-text">Duration</span><span class="tbl-name">{{ $quiz->duration_minutes }} min</span></div>
                <div class="dash-list-row"><span class="tbl-sub-text">Attempts</span><span class="tbl-name fw-bold">{{ $quiz->attemptCount() }}</span></div>
                @if($quiz->starts_at)
                <div class="dash-list-row"><span class="tbl-sub-text">Opens</span><span class="tbl-name">{{ $quiz->starts_at->format('d M Y, h:i A') }}</span></div>
                @endif
                @if($quiz->ends_at)
                <div class="dash-list-row"><span class="tbl-sub-text">Closes</span><span class="tbl-name">{{ $quiz->ends_at->format('d M Y, h:i A') }}</span></div>
                @endif
                @if($quiz->description)
                <div class="p-3 border-top"><p class="tbl-sub-text mb-0">{{ $quiz->description }}</p></div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        {{-- Questions --}}
        <div class="dash-chart-card mb-4">
            <div class="dash-chart-head"><span class="dash-chart-title"><i class="bi bi-question-circle me-2 text-army"></i>Questions ({{ $quiz->questions->count() }})</span></div>
            <div class="p-3">
                @foreach($quiz->questions as $i => $q)
                <div class="p-3 mb-2 rounded-3" style="background:rgba(37,99,235,.04);border:1px solid rgba(37,99,235,.1);">
                    <div class="fw-semibold mb-2"><span class="text-army me-2">Q{{ $i+1 }}.</span>{{ $q->question }} <span class="tbl-sub-text">({{ $q->marks }}mk)</span></div>
                    <div class="row g-2">
                        @foreach(['a','b','c','d'] as $opt)
                            @if($q->{'option_'.$opt})
                            <div class="col-md-6">
                                <div class="d-flex align-items-center gap-2 p-2 rounded-2 {{ $q->correct_answer === $opt ? 'bg-army-light border-army' : '' }}" style="border:1px solid #e8e8e8;">
                                    <span class="fw-bold {{ $q->correct_answer === $opt ? 'text-army' : 'text-muted' }}">{{ strtoupper($opt) }}.</span>
                                    <span class="small">{{ $q->{'option_'.$opt} }}</span>
                                    @if($q->correct_answer === $opt)
                                        <i class="bi bi-check-circle-fill text-army ms-auto"></i>
                                    @endif
                                </div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Student Attempts --}}
        <div class="dash-chart-card">
            <div class="dash-chart-head"><span class="dash-chart-title"><i class="bi bi-people me-2 text-army"></i>Student Attempts</span></div>
            <div class="table-responsive">
                <table class="table table-modern mb-0 align-middle">
                    <thead><tr><th>Student</th><th>Score</th><th>%</th><th>Correct</th><th>Wrong</th><th>Time</th><th>Submitted</th></tr></thead>
                    <tbody>
                        @forelse($attempts as $att)
                        <tr>
                            <td><div class="tbl-name">{{ $att->student?->name }}</div><div class="tbl-sub-text">{{ $att->student?->email }}</div></td>
                            <td class="fw-bold text-army">{{ $att->score }}/{{ $att->total_marks }}</td>
                            <td>{{ $att->percentage() }}%</td>
                            <td class="text-success fw-semibold">{{ $att->correct_count }}</td>
                            <td class="text-danger fw-semibold">{{ $att->wrong_count }}</td>
                            <td>{{ $att->timeTaken() ?? '—' }}</td>
                            <td class="tbl-sub-text">{{ $att->completed_at?->format('d M, h:i A') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="dash-empty-inline text-center py-4">No attempts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($attempts->hasPages())<div class="p-3">{{ $attempts->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
