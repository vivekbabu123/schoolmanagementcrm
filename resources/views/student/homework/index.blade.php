@extends('layouts.app')
@section('title', 'Homework')
@section('page_title', 'Homework')

@section('content')

<div class="people-head">
    <div class="d-flex align-items-center gap-3">
        <div class="people-head-icon tone-indigo"><i class="bi bi-journal-check"></i></div>
        <div>
            <h1 class="dash-title mb-0">Homework</h1>
            <p class="dash-subtitle mb-0">{{ $student->eduClass?->name ?? 'Your class' }}{{ $student->section ? ' - '.$student->section->name : '' }} &middot; last 30 days</p>
        </div>
    </div>
</div>

@include('homework._due_soon', ['dueSoon' => $dueSoon])

@forelse($days as $date => $items)
    @include('homework._day', ['date' => $date, 'items' => $items, 'showTeacher' => true])
@empty
    <div class="hw-list">
        <div class="hw-empty">
            <i class="bi bi-emoji-smile"></i>
            <div class="fw-semibold">No homework yet</div>
            <div class="small">When your teachers give homework, it shows up here.</div>
        </div>
    </div>
@endforelse

@endsection
