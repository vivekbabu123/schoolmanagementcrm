@extends('layouts.app')
@section('title', 'Class Attendance')
@section('page_title', 'Class Attendance')

@section('content')

<div class="mod-page-header">
    <h1 class="mod-page-title">Class Attendance</h1>
    <p class="mod-page-subtitle">Mark daily attendance for the classes you are class teacher of. You can correct the last 7 days.</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mod-alert mod-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i>{{ $errors->first() }}</div>
@endif

@if($groups->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-person-badge"></i></div>
            <p class="empty-state-text">
                You are not a class teacher yet.<br>
                Ask your admin to assign you a class (Admin → Classes → open a class → Class Teacher).
            </p>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($groups as $g)
            <div class="col-md-6 col-xl-4">
                <div class="mod-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold fs-5">{{ $g['class']->name }}{{ $g['section'] ? ' - '.$g['section']->name : '' }}</div>
                            <div class="text-muted small">{{ $g['students'] }} student(s)</div>
                        </div>
                        @if($g['students'] === 0)
                            <span class="badge bg-light text-muted border">No students</span>
                        @elseif($g['marked'])
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Today done</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Today pending</span>
                        @endif
                    </div>

                    <form action="{{ route('teacher.class-attendance.mark') }}" method="GET" class="mt-3">
                        <input type="hidden" name="edu_class_id" value="{{ $g['class']->id }}">
                        @if($g['section'])<input type="hidden" name="section_id" value="{{ $g['section']->id }}">@endif
                        <div class="d-flex gap-2">
                            <input type="date" name="date" class="mod-form-input" value="{{ $today }}" min="{{ $minDate }}" max="{{ $today }}" required>
                            <button type="submit" class="mod-btn-primary text-nowrap" @disabled($g['students'] === 0)>
                                <i class="bi bi-pencil-square me-1"></i>{{ $g['marked'] ? 'Edit' : 'Mark' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif

@endsection
