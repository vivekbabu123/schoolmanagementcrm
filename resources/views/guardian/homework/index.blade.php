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
                @if($child)
                    {{ $child->name }} &middot; {{ $child->eduClass?->name ?? 'No class' }}{{ $child->section ? ' - '.$child->section->name : '' }}
                @else
                    Your child's daily homework
                @endif
            </p>
        </div>
    </div>
</div>

@if($children->count() > 1)
    <div class="hw-child-tabs">
        @foreach($children as $ch)
            <a href="{{ route('guardian.homework.index', ['child' => $ch->id]) }}" class="hw-child-tab {{ $child?->id === $ch->id ? 'active' : '' }}">
                {{ $ch->name }}
            </a>
        @endforeach
    </div>
@endif

@if(! $child)
    <div class="hw-list"><div class="hw-empty"><i class="bi bi-person-x"></i>No child is linked to your account yet. Please contact the school.</div></div>
@else
    @include('homework._due_soon', ['dueSoon' => $dueSoon])

    @forelse($days as $date => $items)
        @include('homework._day', ['date' => $date, 'items' => $items, 'showTeacher' => true])
    @empty
        <div class="hw-list">
            <div class="hw-empty">
                <i class="bi bi-journal"></i>
                <div class="fw-semibold">No homework in the last 30 days</div>
                <div class="small">When teachers give homework to {{ $child->name }}'s class, it shows up here.</div>
            </div>
        </div>
    @endforelse
@endif

@endsection
