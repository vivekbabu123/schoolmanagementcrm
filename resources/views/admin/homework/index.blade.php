@extends('layouts.app')
@section('title', 'Homework')
@section('page_title', 'Homework')

@section('content')

<div class="people-head">
    <div class="d-flex align-items-center gap-3">
        <div class="people-head-icon tone-indigo"><i class="bi bi-journal-check"></i></div>
        <div>
            <h1 class="dash-title mb-0">Homework</h1>
            <p class="dash-subtitle mb-0">What each class got on {{ $date->isToday() ? 'today' : $date->format('d M Y') }}.</p>
        </div>
    </div>
    <div class="people-head-actions">
        <button type="button" class="btn btn-primary people-add-btn" data-hw-add data-bs-toggle="offcanvas" data-bs-target="#homeworkPanel">
            <i class="bi bi-plus-lg me-1"></i>Give homework
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-3" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('admin.homework.index', ['date' => $date->copy()->subDay()->toDateString()] + request()->only('class')) }}" class="btn btn-light border" title="Previous day"><i class="bi bi-chevron-left"></i></a>
    <input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control" style="max-width: 180px" onchange="this.form.submit()">
    <a href="{{ route('admin.homework.index', ['date' => $date->copy()->addDay()->toDateString()] + request()->only('class')) }}" class="btn btn-light border" title="Next day"><i class="bi bi-chevron-right"></i></a>
    @unless($date->isToday())
        <a href="{{ route('admin.homework.index') }}" class="btn btn-light border">Today</a>
    @endunless
    <select name="class" class="form-select" style="max-width: 220px" onchange="this.form.submit()">
        <option value="">All classes</option>
        @foreach($classes as $c)
            <option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
</form>

@if($withoutHw->isNotEmpty() && ! request('class') && $classes->isNotEmpty())
    <div class="hw-alert">
        <i class="bi bi-exclamation-circle"></i>
        <div class="flex-grow-1">
            <div class="fw-semibold mb-1">{{ $withoutHw->count() }} of {{ $classes->count() }} classes have no homework {{ $date->isToday() ? 'yet today' : 'on this day' }}</div>
            <div class="hw-missing">
                @foreach($withoutHw as $c)<span class="hw-chip">{{ $c->name }}</span>@endforeach
            </div>
        </div>
    </div>
@endif

@if($homework->isNotEmpty())
    @include('homework._day', ['date' => $date->toDateString(), 'items' => $homework, 'showClass' => true, 'showTeacher' => true, 'manage' => 'admin'])
@else
    <div class="hw-list">
        <div class="hw-empty">
            <i class="bi bi-journal"></i>
            <div class="fw-semibold mb-1">No homework {{ $date->isToday() ? 'given yet today' : 'on '.$date->format('d M Y') }}</div>
            <div class="small">Teachers give homework from their own login (Homework in their menu).</div>
        </div>
    </div>
@endif

@include('homework._form', ['manage' => 'admin'])

@endsection
