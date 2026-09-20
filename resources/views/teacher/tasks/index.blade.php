@extends('layouts.app')
@section('title', 'Parent Tasks')
@section('page_title', 'Parent Tasks')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Parent Tasks</h1>
        <p class="page-header-sub">Assign a task to a student's parent — visible only to the parent, never to the student</p>
    </div>
    <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#assignTaskPanel">
        <i class="bi bi-plus-lg me-1"></i> Assign Task
    </button>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div class="mod-alert mod-alert-danger mb-3">
        <i class="bi bi-x-circle-fill me-2"></i>{{ $errors->first() }}
    </div>
@endif

<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Parent</th>
                    <th>Task</th>
                    <th>Priority</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar tbl-avatar-army">
                                {{ strtoupper(substr($task->student->name ?? '?',0,1)) }}
                            </div>
                            <div>
                                <span class="tbl-name">{{ $task->student->name ?? '—' }}</span>
                                <div class="tbl-sub-text">{{ $task->student->eduClass->name ?? 'N/A' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $task->guardian->name ?? '—' }}</td>
                    <td>
                        <span class="tbl-name">{{ $task->title }}</span>
                        @if($task->description)
                            <div class="tbl-sub-text">{{ Str::limit($task->description, 50) }}</div>
                        @endif
                    </td>
                    <td><span class="leave-type-chip {{ $task->priorityBadgeClass() }}">{{ ucfirst($task->priority) }}</span></td>
                    <td class="text-muted">{{ $task->due_date?->format('d M Y') ?? '—' }}</td>
                    <td>
                        <span class="{{ $task->statusBadgeClass() }}">
                            {{ $task->status === 'completed' ? 'Completed' : ($task->isOverdue() ? 'Overdue' : 'Pending') }}
                        </span>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('teacher.tasks.destroy', $task) }}"
                              onsubmit="return confirm('Remove this task?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger border-0 rounded-2 px-2">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-clipboard2-check d-block fs-2 mb-2 opacity-25"></i>
                        No tasks assigned yet.
                        <button class="btn btn-link btn-sm p-0" data-bs-toggle="offcanvas" data-bs-target="#assignTaskPanel">
                            Assign first task
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@if($tasks->hasPages())
    <div class="mt-3">{{ $tasks->links('pagination::bootstrap-5') }}</div>
@endif

{{-- ── OFFCANVAS: Assign Task ───────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="assignTaskPanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-clipboard2-plus me-2 text-army"></i>Assign Task to Parent</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('teacher.tasks.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Student <span class="text-danger">*</span></label>
                <select name="student_id" class="mod-form-select" required>
                    <option value="">Select student…</option>
                    @foreach($classes as $cls)
                        @if($cls->students->count())
                            <optgroup label="{{ $cls->name }}">
                                @foreach($cls->students as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
                <p class="text-muted tbl-sub-text mt-1">
                    <i class="bi bi-info-circle me-1"></i>Only students with a linked parent account are shown. The task will go to that parent — the student will not see it.
                </p>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Task Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="mod-form-input" placeholder="e.g. Submit signed permission slip" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Details</label>
                <textarea name="description" class="mod-form-input" rows="3"
                          placeholder="What should the parent do?"></textarea>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6">
                    <label class="mod-form-label">Due Date</label>
                    <input type="date" name="due_date" class="mod-form-input">
                </div>
                <div class="col-6">
                    <label class="mod-form-label">Priority</label>
                    <select name="priority" class="mod-form-select">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-send me-1"></i> Assign Task
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
