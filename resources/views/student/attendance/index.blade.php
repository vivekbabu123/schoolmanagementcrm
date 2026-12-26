@extends('layouts.app')
@section('title', 'My Attendance')
@section('page_title', 'My Attendance')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Attendance</h1>
        <p class="page-header-sub">{{ now()->format('l, d F Y') }}</p>
    </div>
</div>

@if($classRecords->isNotEmpty())
    <h6 class="fw-semibold text-muted text-uppercase small mb-2" style="letter-spacing:.06em">Class Attendance (marked by your class teacher)</h6>
    @include('partials.attendance_summary', ['month' => $classMonth, 'today' => $classToday])
    <div class="dash-chart-card mb-4">
        <div class="table-responsive">
            <table class="table table-modern mb-0 align-middle">
                <thead><tr><th>Date</th><th>Day</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($classRecords as $att)
                    <tr>
                        <td class="fw-semibold">{{ $att->date->format('d M Y') }}</td>
                        <td class="tbl-sub-text">{{ $att->date->format('l') }}</td>
                        <td><span class="badge {{ \App\Support\StudentAttendance::STATUS_BADGES[$att->status] ?? '' }}">{{ \App\Support\StudentAttendance::STATUS_LABELS[$att->status] ?? ucfirst($att->status) }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <h6 class="fw-semibold text-muted text-uppercase small mb-2" style="letter-spacing:.06em">Selfie Check-in</h6>
@endif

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
    'markRoute'   => 'student.attendance.mark',
    'thisMonth'   => $thisMonth,
    'history'     => $history,
    'role'        => 'student',
])

@endsection
