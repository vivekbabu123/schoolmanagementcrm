@extends('layouts.app')
@section('title', 'Create Quiz')
@section('page_title', 'Create Quiz')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Create New Quiz</h1>
        <p class="page-header-sub">Add MCQ questions for your students</p>
    </div>
    <a href="{{ route('teacher.quizzes.index') }}" class="btn-export">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

@if($errors->any())
    <div class="mod-alert mod-alert-error mb-3">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        {{ $errors->first() }}
    </div>
@endif

<form method="POST" action="{{ route('teacher.quizzes.store') }}" id="quizForm">
@csrf

<div class="row g-4">

    {{-- Quiz Details --}}
    <div class="col-lg-8">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-info-circle me-2 text-army"></i>Quiz Details</span>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Quiz Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title') }}" class="form-control" placeholder="e.g. Chapter 3 — Photosynthesis" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Subject</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" class="form-control" placeholder="Science, Maths...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Class</label>
                        <select name="edu_class_id" class="form-select">
                            <option value="">All Classes</option>
                            @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" {{ old('edu_class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Duration (minutes) <span class="text-danger">*</span></label>
                        <input type="number" name="duration_minutes" value="{{ old('duration_minutes', 30) }}" class="form-control" min="1" max="300" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Available From</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Available Until</label>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Instructions or notes for students">{{ old('description') }}</textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" {{ old('is_active') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="isActive">Activate quiz (students can attempt)</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Questions Section --}}
        <div class="dash-chart-card mt-4">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-question-circle me-2 text-army"></i>Questions</span>
                <button type="button" class="btn-add-new" id="addQuestion">
                    <i class="bi bi-plus-lg me-1"></i>Add Question
                </button>
            </div>
            <div class="p-4" id="questionsContainer"></div>
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-lightning-fill me-2 text-army"></i>Summary</span>
            </div>
            <div class="p-4">
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Questions Added</span>
                    <span class="tbl-name fw-bold" id="qCount">0</span>
                </div>
                <div class="dash-list-row">
                    <span class="tbl-sub-text">Total Marks</span>
                    <span class="tbl-name fw-bold text-army" id="totalMarks">0</span>
                </div>
                <div class="mt-4">
                    <button type="submit" class="mod-btn-primary w-100">
                        <i class="bi bi-save me-2"></i>Create Quiz
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
</form>

@push('scripts')
<script>
let qIndex = 0;

function addQuestion() {
    const container = document.getElementById('questionsContainer');
    const div = document.createElement('div');
    div.className = 'quiz-question-block mb-4 p-3 border rounded-3';
    div.dataset.idx = qIndex;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold tbl-name">Question ${qIndex + 1}</span>
            <button type="button" class="doc-btn-delete" onclick="removeQ(this)"><i class="bi bi-trash3"></i></button>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Question Text <span class="text-danger">*</span></label>
            <textarea name="questions[${qIndex}][question]" class="form-control" rows="2" required placeholder="Enter your question..."></textarea>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Option A <span class="text-danger">*</span></label>
                <input type="text" name="questions[${qIndex}][option_a]" class="form-control" required placeholder="Option A">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Option B <span class="text-danger">*</span></label>
                <input type="text" name="questions[${qIndex}][option_b]" class="form-control" required placeholder="Option B">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Option C</label>
                <input type="text" name="questions[${qIndex}][option_c]" class="form-control" placeholder="Option C (optional)">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Option D</label>
                <input type="text" name="questions[${qIndex}][option_d]" class="form-control" placeholder="Option D (optional)">
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Correct Answer <span class="text-danger">*</span></label>
                <select name="questions[${qIndex}][correct_answer]" class="form-select" required>
                    <option value="a">A</option>
                    <option value="b">B</option>
                    <option value="c">C</option>
                    <option value="d">D</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Marks <span class="text-danger">*</span></label>
                <input type="number" name="questions[${qIndex}][marks]" class="form-control marks-input" value="1" min="1" required onchange="updateTotals()">
            </div>
        </div>`;
    container.appendChild(div);
    qIndex++;
    updateTotals();
}

function removeQ(btn) {
    btn.closest('.quiz-question-block').remove();
    updateTotals();
    renumberQuestions();
}

function renumberQuestions() {
    document.querySelectorAll('.quiz-question-block').forEach((block, i) => {
        block.querySelector('.tbl-name').textContent = `Question ${i + 1}`;
    });
}

function updateTotals() {
    const blocks = document.querySelectorAll('.quiz-question-block');
    document.getElementById('qCount').textContent = blocks.length;
    let total = 0;
    document.querySelectorAll('.marks-input').forEach(inp => total += parseInt(inp.value || 0));
    document.getElementById('totalMarks').textContent = total;
}

document.getElementById('addQuestion').addEventListener('click', addQuestion);
addQuestion(); // start with 1 question
</script>
@endpush
@endsection
