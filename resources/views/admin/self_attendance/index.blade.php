@extends('layouts.app')
@section('title', 'Selfie Attendance')
@section('page_title', 'Selfie Attendance')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Selfie Attendance</h1>
        <p class="page-header-sub">View attendance records with photo proof</p>
    </div>
    <span class="leave-pending-badge">
        <i class="bi bi-check-circle-fill me-1"></i>{{ $todayTotal }} Present Today
    </span>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

{{-- Filters --}}
<form method="GET" action="{{ route('admin.self_attendance.index') }}" class="d-flex gap-2 align-items-center mb-4 flex-wrap">
    <input type="date" name="date" class="tbl-filter-select" value="{{ $date }}" max="{{ now()->toDateString() }}">
    <select name="role" class="tbl-filter-select">
        <option value="">All Roles</option>
        <option value="student"  {{ $role==='student'  ? 'selected' : '' }}>Students</option>
        <option value="teacher"  {{ $role==='teacher'  ? 'selected' : '' }}>Teachers</option>
        <option value="employee" {{ $role==='employee' ? 'selected' : '' }}>Employees</option>
    </select>
    <button type="submit" class="btn-export"><i class="bi bi-funnel me-1"></i>Filter</button>
    <span class="ms-auto text-muted small">
        <strong>{{ \Carbon\Carbon::parse($date)->format('d F Y') }}</strong>
        &bull; {{ $records->total() }} records
    </span>
</form>

<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Check-in</th>
                    <th>Selfie</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $i => $rec)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar tbl-avatar-army">
                                {{ strtoupper(substr($rec->user->name??'?',0,1)) }}
                            </div>
                            <div>
                                <span class="tbl-name">{{ $rec->user->name ?? '—' }}</span>
                                <div class="tbl-sub-text">{{ $rec->user->email ?? '' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="role-pill role-pill-{{ $rec->user->role->value ?? '' }}">
                            {{ ucfirst($rec->user->role->value ?? '') }}
                        </span>
                    </td>
                    <td class="fw-semibold">
                        {{ \Carbon\Carbon::parse($rec->check_in_at)->format('h:i A') }}
                    </td>
                    <td>
                        @if($rec->selfie_path)
                        <button class="att-thumb-btn" onclick="showAdminSelfie('{{ route('admin.self_attendance.selfie', $rec) }}')">
                            <i class="bi bi-image me-1"></i>View Selfie
                        </button>
                        @else
                        <span class="text-muted">No photo</span>
                        @endif
                    </td>
                    <td><span class="badge-leave-approved"><i class="bi bi-check-circle-fill me-1"></i>Present</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-camera-video-off d-block fs-2 mb-2 opacity-25"></i>
                        No attendance records for this date.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($records->hasPages())
    <div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
@endif

{{-- Selfie lightbox --}}
<div class="att-lightbox d-none" id="adminLightbox" onclick="this.classList.add('d-none')">
    <img id="adminLightboxImg" src="" alt="Selfie">
    <div class="att-lightbox-hint">Click anywhere to close</div>
</div>

@endsection

@push('scripts')
<script>
function showAdminSelfie(url) {
    const lb  = document.getElementById('adminLightbox');
    const img = document.getElementById('adminLightboxImg');
    img.src = url;
    lb.classList.remove('d-none');
}
</script>
@endpush
