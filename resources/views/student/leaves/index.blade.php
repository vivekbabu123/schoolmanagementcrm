@extends('layouts.app')
@section('title', 'My Leave Applications')
@section('page_title', 'Leave Applications')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Leave Applications</h1>
        <p class="page-header-sub">Apply for leave — your class teacher will review and approve</p>
    </div>
    <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#applyLeavePanel">
        <i class="bi bi-plus-lg"></i> Apply Leave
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

{{-- Stat strip --}}
<div class="stat-strip mb-4">
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        <div>
            <div class="stat-chip-val">{{ $leaves->where('status','pending')->count() }}</div>
            <div class="stat-chip-lbl">Pending</div>
        </div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-chip-val">{{ $leaves->where('status','approved')->count() }}</div>
            <div class="stat-chip-lbl">Approved</div>
        </div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-red"><i class="bi bi-x-circle-fill"></i></div>
        <div>
            <div class="stat-chip-val">{{ $leaves->where('status','rejected')->count() }}</div>
            <div class="stat-chip-lbl">Rejected</div>
        </div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-blue"><i class="bi bi-calendar-range"></i></div>
        <div>
            <div class="stat-chip-val">{{ $leaves->where('status','approved')->sum('total_days') }}</div>
            <div class="stat-chip-lbl">Days Approved</div>
        </div>
    </div>
</div>

<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Leave Type</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Reviewer Remarks</th>
                    <th>Applied</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaves as $i => $leave)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <span class="leave-type-chip {{ $leave->typeBadgeClass() }}">
                            <i class="bi {{ $leave->typeIcon() }} me-1"></i>
                            {{ ucfirst($leave->leave_type) }}
                        </span>
                    </td>
                    <td class="fw-medium">{{ $leave->from_date->format('d M Y') }}</td>
                    <td class="fw-medium">{{ $leave->to_date->format('d M Y') }}</td>
                    <td>
                        <span class="leave-days-badge">{{ $leave->total_days }}d</span>
                    </td>
                    <td class="text-muted leave-reason-cell">{{ Str::limit($leave->reason, 50) }}</td>
                    <td>
                        <span class="{{ $leave->statusBadgeClass() }}">
                            @if($leave->status === 'pending')
                                <i class="bi bi-hourglass-split me-1"></i>
                            @elseif($leave->status === 'approved')
                                <i class="bi bi-check-circle-fill me-1"></i>
                            @else
                                <i class="bi bi-x-circle-fill me-1"></i>
                            @endif
                            {{ ucfirst($leave->status) }}
                        </span>
                    </td>
                    <td class="text-muted leave-reason-cell">
                        @if($leave->reviewer_remarks)
                            {{ Str::limit($leave->reviewer_remarks, 45) }}
                            @if($leave->reviewer)
                                <div class="leave-reviewer-by">— {{ $leave->reviewer->name }}</div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-muted">{{ $leave->created_at->format('d M') }}</td>
                    <td>
                        @if($leave->status === 'pending')
                        <form method="POST" action="{{ route('student.leaves.destroy', $leave) }}"
                              onsubmit="return confirm('Withdraw this application?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-secondary border-0 rounded-2 px-2" title="Withdraw">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-minus d-block fs-2 mb-2 opacity-25"></i>
                        No leave applications yet.
                        <button class="btn btn-link btn-sm p-0" data-bs-toggle="offcanvas" data-bs-target="#applyLeavePanel">
                            Apply now
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($leaves->hasPages())
    <div class="mt-3">{{ $leaves->links('pagination::bootstrap-5') }}</div>
@endif

{{-- ── OFFCANVAS: Apply Leave ────────────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="applyLeavePanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-calendar-minus me-2 text-army"></i>Apply for Leave</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('student.leaves.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Leave Type <span class="text-danger">*</span></label>
                <select name="leave_type" class="mod-form-select" required>
                    <option value="casual">Casual Leave</option>
                    <option value="sick">Sick Leave</option>
                    <option value="emergency">Emergency Leave</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="mod-form-label">From Date <span class="text-danger">*</span></label>
                    <input type="date" name="from_date" id="fromDate" class="mod-form-input"
                           min="{{ now()->toDateString() }}" value="{{ old('from_date') }}" required>
                </div>
                <div class="col-6">
                    <label class="mod-form-label">To Date <span class="text-danger">*</span></label>
                    <input type="date" name="to_date" id="toDate" class="mod-form-input"
                           min="{{ now()->toDateString() }}" value="{{ old('to_date') }}" required>
                </div>
            </div>

            <div class="leave-days-preview mb-3" id="daysPreview"></div>

            <div class="mb-4">
                <label class="mod-form-label">Reason <span class="text-danger">*</span></label>
                <textarea name="reason" class="mod-form-input" rows="5"
                          placeholder="Briefly explain the reason for your leave request…"
                          required maxlength="1000">{{ old('reason') }}</textarea>
                <div class="text-muted mt-1 tbl-sub-text">Max 1000 characters</div>
            </div>

            <div class="mod-alert mod-alert-success mod-alert-sm mb-4">
                <i class="bi bi-info-circle me-1"></i>
                Your class teacher will review and approve this request.
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-send me-1"></i> Submit Application
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
const from = document.getElementById('fromDate');
const to   = document.getElementById('toDate');
const prev = document.getElementById('daysPreview');

function updateDays() {
    if (!from.value || !to.value) { prev.innerHTML = ''; return; }
    const diff = Math.round((new Date(to.value) - new Date(from.value)) / 86400000) + 1;
    if (diff < 1) { prev.innerHTML = '<span class="text-danger">To date must be after From date</span>'; return; }
    prev.innerHTML = '<span class="leave-days-badge">' + diff + ' day' + (diff>1?'s':'') + '</span> leave requested';
    to.min = from.value;
}
from.addEventListener('change', () => { if (to.value < from.value) to.value = from.value; updateDays(); });
to.addEventListener('change', updateDays);
</script>
@endpush
