@extends('layouts.app')
@section('title', 'Homework')
@section('page_title', 'Homework')

@section('content')

<div class="people-head">
    <div class="d-flex align-items-center gap-3">
        <div class="people-head-icon tone-indigo"><i class="bi bi-journal-check"></i></div>
        <div>
            <h1 class="dash-title mb-0">Homework</h1>
            <p class="dash-subtitle mb-0">
                {{ $given ? 'You gave '.$given.' '.Str::plural('homework', $given).' today.' : 'Give today\'s homework - students and parents see it on their phone.' }}
            </p>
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

@if($classes->isNotEmpty())
    <form method="GET" class="d-flex gap-2 mb-3">
        <select name="class" class="form-select" style="max-width: 240px" onchange="this.form.submit()">
            <option value="">All my classes</option>
            @foreach($classes as $c)
                <option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </form>
@endif

@forelse($days as $date => $items)
    @include('homework._day', ['date' => $date, 'items' => $items, 'showClass' => true, 'manage' => 'teacher'])
@empty
    <div class="hw-list">
        <div class="hw-empty">
            <i class="bi bi-journal-plus"></i>
            <div class="fw-semibold mb-1">No homework given yet</div>
            <div class="small mb-3">Pick a class, write the homework, and attach a photo of the page if you like.</div>
            <button type="button" class="btn btn-primary" data-hw-add data-bs-toggle="offcanvas" data-bs-target="#homeworkPanel">
                <i class="bi bi-plus-lg me-1"></i>Give homework
            </button>
        </div>
    </div>
@endforelse

{{ $homework->links() }}

@include('homework._form', ['manage' => 'teacher'])

@endsection
