@extends('layouts.app')
@section('title', 'Student Leave Requests')
@section('page_title', 'Student Leave Requests')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Student Leave Requests</h1>
        <p class="page-header-sub">Review and approve/reject student leave applications</p>
    </div>
    @if($pending->count() > 0)
        <span class="leave-pending-badge"><i class="bi bi-hourglass-split me-1"></i>{{ $pending->count() }} Pending</span>
    @endif
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

{{-- ── PENDING SECTION ─────────────────────────────────────────── --}}
@if($pending->count() > 0)
<p class="notice-section-label mb-2"><i class="bi bi-hourglass-split me-1"></i>Pending Requests ({{ $pending->count() }})</p>

<div class="row g-3 mb-4">
    @foreach($pending as $leave)
    <div class="col-12 col-md-6 col-lg-4">
        <div class="leave-review-card">
            <div class="leave-review-card-top">
                <div class="d-flex align-items-center gap-2">
                    <div class="tbl-avatar tbl-avatar-army">
                        {{ strtoupper(substr($leave->applicant->name ?? '?',0,1)) }}
                    </div>
                    <div>
                        <div class="leave-student-name">{{ $leave->applicant->name ?? '—' }}</div>
                        <div class="leave-student-meta">
                            {{ $leave->applicant->eduClass->name ?? 'N/A' }}
                        </div>
                    </div>
                </div>
                <span class="leave-type-chip {{ $leave->typeBadgeClass() }}">
                    <i class="bi {{ $leave->typeIcon() }} me-1"></i>{{ ucfirst($leave->leave_type) }}
                </span>
            </div>

            <div class="leave-review-dates">
                <div class="leave-date-block">
                    <div class="leave-date-label">From</div>
                    <div class="leave-date-val">{{ $leave->from_date->format('d M Y') }}</div>
                </div>
                <div class="leave-date-arrow"><i class="bi bi-arrow-right"></i></div>
                <div class="leave-date-block">
                    <div class="leave-date-label">To</div>
                    <div class="leave-date-val">{{ $leave->to_date->format('d M Y') }}</div>
                </div>
                <div class="leave-days-badge ms-auto">{{ $leave->total_days }}d</div>
            </div>

            <div class="leave-reason-box">
                <i class="bi bi-chat-left-text me-1 text-muted"></i>
                <span>{{ $leave->reason }}</span>
            </div>

            <div class="leave-applied-at">
                Applied {{ $leave->created_at->diffForHumans() }}
            </div>

            {{-- Review Actions --}}
            <div class="leave-review-actions">
                <button class="leave-btn-approve" data-bs-toggle="modal"
                        data-bs-target="#reviewModal{{ $leave->id }}">
                    <i class="bi bi-check-circle me-1"></i> Approve
                </button>
                <button class="leave-btn-reject" data-bs-toggle="modal"
                        data-bs-target="#rejectModal{{ $leave->id }}">
                    <i class="bi bi-x-circle me-1"></i> Reject
                </button>
            </div>
        </div>
    </div>

    {{-- Approve Modal --}}
    <div class="modal fade" id="reviewModal{{ $leave->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 px-4 pt-4 pb-0">
                    <h6 class="modal-title fw-bold">Approve Leave</h6>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 pb-4">
                    <p class="text-muted small mb-3">
                        <strong>{{ $leave->applicant->name }}</strong> — {{ $leave->total_days }} day(s)
                        ({{ $leave->from_date->format('d M') }} – {{ $leave->to_date->format('d M Y') }})
                    </p>
                    <form method="POST" action="{{ route('teacher.leaves.review', $leave) }}">
                        @csrf
                        <input type="hidden" name="action" value="approved">
                        <div class="mb-3">
                            <label class="mod-form-label">Remarks (optional)</label>
                            <textarea name="reviewer_remarks" class="mod-form-input" rows="3"
                                      placeholder="e.g. Please submit medical certificate on return"></textarea>
                        </div>
                        <button type="submit" class="mod-btn-success w-100">
                            <i class="bi bi-check-circle me-1"></i> Confirm Approve
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Reject Modal --}}
    <div class="modal fade" id="rejectModal{{ $leave->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 px-4 pt-4 pb-0">
                    <h6 class="modal-title fw-bold text-danger">Reject Leave</h6>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 pb-4">
                    <p class="text-muted small mb-3">
                        <strong>{{ $leave->applicant->name }}</strong> — {{ $leave->total_days }} day(s)
                    </p>
                    <form method="POST" action="{{ route('teacher.leaves.review', $leave) }}">
                        @csrf
                        <input type="hidden" name="action" value="rejected">
                        <div class="mb-3">
                            <label class="mod-form-label">Reason for Rejection <span class="text-danger">*</span></label>
                            <textarea name="reviewer_remarks" class="mod-form-input" rows="3"
                                      placeholder="Explain why the leave is being rejected" required></textarea>
                        </div>
                        <button type="submit" class="mod-btn-danger w-100">
                            <i class="bi bi-x-circle me-1"></i> Confirm Reject
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@else
<div class="mod-card mb-4">
    <div class="empty-state-box">
        <div class="empty-state-icon chip-icon-green">
            <i class="bi bi-check-circle-fill fs-4"></i>
        </div>
        <p class="empty-state-text">No pending leave requests. All caught up!</p>
    </div>
</div>
@endif

{{-- ── HISTORY SECTION ──────────────────────────────────────────── --}}
@if($history->count() > 0)
<p class="notice-section-label mb-2 mt-2"><i class="bi bi-clock-history me-1"></i>Review History</p>
<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Leave Type</th>
                    <th>Dates</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Reviewed</th>
                </tr>
            </thead>
            <tbody>
                @foreach($history as $leave)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar tbl-avatar-army">
                                {{ strtoupper(substr($leave->applicant->name??'?',0,1)) }}
                            </div>
                            <span class="tbl-name">{{ $leave->applicant->name ?? '—' }}</span>
                        </div>
                    </td>
                    <td>
                        <span class="leave-type-chip {{ $leave->typeBadgeClass() }}">
                            {{ ucfirst($leave->leave_type) }}
                        </span>
                    </td>
                    <td class="text-muted">{{ $leave->from_date->format('d M') }} – {{ $leave->to_date->format('d M Y') }}</td>
                    <td><span class="leave-days-badge">{{ $leave->total_days }}d</span></td>
                    <td class="text-muted leave-reason-cell">{{ Str::limit($leave->reason,40) }}</td>
                    <td><span class="{{ $leave->statusBadgeClass() }}">{{ ucfirst($leave->status) }}</span></td>
                    <td class="text-muted">{{ $leave->reviewed_at?->format('d M Y') ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@if($history->hasPages())
    <div class="mt-3">{{ $history->links('pagination::bootstrap-5') }}</div>
@endif
@endif

@endsection
