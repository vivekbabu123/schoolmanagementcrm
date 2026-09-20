@extends('layouts.app')
@section('title', 'Employee Leave Requests')
@section('page_title', 'Employee Leave Requests')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Employee Leave Requests</h1>
        <p class="page-header-sub">Review and approve/reject employee leave applications</p>
    </div>
    @if($counts['pending'] > 0)
        <span class="leave-pending-badge"><i class="bi bi-hourglass-split me-1"></i>{{ $counts['pending'] }} Pending</span>
    @endif
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

{{-- Stat strip --}}
<div class="stat-strip mb-4">
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        <div><div class="stat-chip-val">{{ $counts['pending'] }}</div><div class="stat-chip-lbl">Pending</div></div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-green"><i class="bi bi-check-circle-fill"></i></div>
        <div><div class="stat-chip-val">{{ $counts['approved'] }}</div><div class="stat-chip-lbl">Approved</div></div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-red"><i class="bi bi-x-circle-fill"></i></div>
        <div><div class="stat-chip-val">{{ $counts['rejected'] }}</div><div class="stat-chip-lbl">Rejected</div></div>
    </div>
</div>

{{-- Filter tabs --}}
<div class="leave-filter-tabs mb-3">
    @foreach(['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','all'=>'All'] as $val => $lbl)
        <a href="{{ route('admin.leaves.index', ['status'=>$val]) }}"
           class="leave-tab {{ $status === $val ? 'leave-tab-active' : '' }}">
            {{ $lbl }}
            @if($val !== 'all' && isset($counts[$val]) && $counts[$val])
                <span class="leave-tab-count">{{ $counts[$val] }}</span>
            @endif
        </a>
    @endforeach
</div>

<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Employee</th>
                    <th>Leave Type</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Reviewed By</th>
                    <th>Applied</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaves as $i => $leave)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar tbl-avatar-emp">
                                {{ strtoupper(substr($leave->applicant->name??'?',0,1)) }}
                            </div>
                            <div>
                                <span class="tbl-name">{{ $leave->applicant->name ?? '—' }}</span>
                                <div class="tbl-sub-text">{{ $leave->applicant->email ?? '' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="leave-type-chip {{ $leave->typeBadgeClass() }}">
                            <i class="bi {{ $leave->typeIcon() }} me-1"></i>{{ ucfirst($leave->leave_type) }}
                        </span>
                    </td>
                    <td class="fw-medium">{{ $leave->from_date->format('d M Y') }}</td>
                    <td class="fw-medium">{{ $leave->to_date->format('d M Y') }}</td>
                    <td><span class="leave-days-badge">{{ $leave->total_days }}d</span></td>
                    <td class="text-muted leave-reason-cell">{{ Str::limit($leave->reason, 50) }}</td>
                    <td><span class="{{ $leave->statusBadgeClass() }}">{{ ucfirst($leave->status) }}</span></td>
                    <td class="text-muted">
                        @if($leave->reviewer)
                            {{ $leave->reviewer->name }}
                            <div class="leave-reviewer-by">{{ $leave->reviewed_at?->format('d M') }}</div>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-muted">{{ $leave->created_at->format('d M') }}</td>
                    <td>
                        @if($leave->status === 'pending')
                        <div class="d-flex gap-1">
                            <button class="leave-action-approve" data-bs-toggle="modal"
                                    data-bs-target="#approveModal{{ $leave->id }}" title="Approve">
                                <i class="bi bi-check-lg"></i>
                            </button>
                            <button class="leave-action-reject" data-bs-toggle="modal"
                                    data-bs-target="#rejectModal{{ $leave->id }}" title="Reject">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        @endif
                    </td>
                </tr>

                @if($leave->status === 'pending')
                {{-- Approve Modal --}}
                <div class="modal fade" id="approveModal{{ $leave->id }}" tabindex="-1">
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
                                <form method="POST" action="{{ route('admin.leaves.review', $leave) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="approved">
                                    <div class="mb-3">
                                        <label class="mod-form-label">Remarks (optional)</label>
                                        <textarea name="reviewer_remarks" class="mod-form-input" rows="3"
                                                  placeholder="Add any instructions…"></textarea>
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
                                    <strong>{{ $leave->applicant->name }}</strong>
                                </p>
                                <form method="POST" action="{{ route('admin.leaves.review', $leave) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="rejected">
                                    <div class="mb-3">
                                        <label class="mod-form-label">Reason <span class="text-danger">*</span></label>
                                        <textarea name="reviewer_remarks" class="mod-form-input" rows="3"
                                                  placeholder="Reason for rejection" required></textarea>
                                    </div>
                                    <button type="submit" class="mod-btn-danger w-100">
                                        <i class="bi bi-x-circle me-1"></i> Confirm Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @empty
                <tr>
                    <td colspan="11" class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-minus d-block fs-2 mb-2 opacity-25"></i>
                        No leave applications found.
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

@endsection
