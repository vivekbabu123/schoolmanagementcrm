@extends('layouts.app')
@section('title', 'My Attendance')
@section('page_title', 'My Attendance')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Attendance</h1>
        <p class="page-header-sub">{{ now()->format('l, d F Y') }} &bull; Mark today's attendance with a selfie</p>
    </div>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="mod-alert mod-alert-danger mb-3">
        <i class="bi bi-x-circle-fill me-2"></i>{{ session('error') }}
    </div>
@endif

@include('partials.camera_attendance', [
    'markedToday' => $markedToday,
    'todayRecord' => $todayRecord,
    'markRoute'   => 'employee.attendance.mark',
    'thisMonth'   => $thisMonth,
    'history'     => $history,
    'role'        => 'employee',
])

@endsection
