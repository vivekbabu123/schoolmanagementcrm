@extends('layouts.app')
@section('title', 'Salary Management')
@section('page_title', 'Salary Management')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Salary Management</h1>
        <p class="page-header-sub">Generate and manage monthly salaries for teachers & employees</p>
    </div>
    <button class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#generatePanel">
        <i class="bi bi-plus-lg"></i> Generate Salaries
    </button>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

{{-- Month / Year filter --}}
<form method="GET" action="{{ route('admin.salaries.index') }}" class="d-flex gap-2 align-items-center mb-4 flex-wrap">
    <select name="month" class="tbl-filter-select">
        @foreach(range(1,12) as $m)
            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                {{ \Carbon\Carbon::createFromDate(null,$m,1)->format('F') }}
            </option>
        @endforeach
    </select>
    <select name="year" class="tbl-filter-select">
        @foreach(range(now()->year, now()->year-3) as $y)
            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-export"><i class="bi bi-funnel me-1"></i>Filter</button>
    <span class="ms-auto text-muted small">
        Showing: <strong>{{ \Carbon\Carbon::createFromDate($year,$month,1)->format('F Y') }}</strong>
    </span>
</form>

{{-- Summary chips --}}
<div class="stat-strip mb-4">
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
            <div class="stat-chip-val">₹{{ number_format($totalPaid,0) }}</div>
            <div class="stat-chip-lbl">Total Paid</div>
        </div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-red"><i class="bi bi-hourglass-split"></i></div>
        <div>
            <div class="stat-chip-val">₹{{ number_format($totalPending,0) }}</div>
            <div class="stat-chip-lbl">Pending</div>
        </div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-blue"><i class="bi bi-people"></i></div>
        <div>
            <div class="stat-chip-val">{{ $salaries->count() }}</div>
            <div class="stat-chip-lbl">Records</div>
        </div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon chip-icon-amber"><i class="bi bi-receipt"></i></div>
        <div>
            <div class="stat-chip-val">{{ $salaries->where('status','paid')->count() }}</div>
            <div class="stat-chip-lbl">Paid Records</div>
        </div>
    </div>
</div>

{{-- Salary Table --}}
<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Employee</th>
                    <th>Role</th>
                    <th class="text-end">Basic</th>
                    <th class="text-end">Allowances</th>
                    <th class="text-end">Deductions</th>
                    <th class="text-end">Net Salary</th>
                    <th>Status</th>
                    <th>Paid Date</th>
                    <th>Receipt</th>
                    <th style="width:100px"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($salaries as $i => $salary)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar tbl-avatar-army">
                                {{ strtoupper(substr($salary->user->name ?? '?', 0, 1)) }}
                            </div>
                            <span class="tbl-name">{{ $salary->user->name ?? '—' }}</span>
                        </div>
                    </td>
                    <td>
                        <span class="role-pill role-pill-{{ $salary->user->role->value ?? 'teacher' }}">
                            {{ ucfirst($salary->user->role->value ?? '') }}
                        </span>
                    </td>
                    <td class="text-end fw-semibold">₹{{ number_format($salary->basic_salary,0) }}</td>
                    <td class="text-end text-success">+₹{{ number_format($salary->allowances,0) }}</td>
                    <td class="text-end text-danger">-₹{{ number_format($salary->deductions,0) }}</td>
                    <td class="text-end fw-bold text-army">₹{{ number_format($salary->net_salary,0) }}</td>
                    <td>
                        <span class="{{ $salary->statusBadgeClass() }}">
                            {{ ucfirst($salary->status) }}
                        </span>
                    </td>
                    <td class="text-muted">{{ $salary->paid_date?->format('d M Y') ?? '—' }}</td>
                    <td>
                        @if($salary->receipt_number)
                            <span class="receipt-chip"><i class="bi bi-receipt"></i>{{ $salary->receipt_number }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            @if($salary->status === 'pending')
                            <button class="btn btn-sm btn-outline-success border-0 rounded-2 px-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#payModal{{ $salary->id }}"
                                    title="Mark Paid">
                                <i class="bi bi-check-lg"></i>
                            </button>
                            @endif
                            <form method="POST" action="{{ route('admin.salaries.destroy', $salary) }}"
                                  onsubmit="return confirm('Delete this salary record?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger border-0 rounded-2 px-2">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                {{-- Pay Modal for each pending salary --}}
                @if($salary->status === 'pending')
                <div class="modal fade" id="payModal{{ $salary->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered modal-sm">
                        <div class="modal-content border-0 rounded-4 shadow">
                            <div class="modal-header border-0 pb-0 px-4 pt-4">
                                <h6 class="modal-title fw-bold">Mark Salary Paid</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body px-4 pb-4">
                                <p class="text-muted small mb-3">
                                    <strong>{{ $salary->user->name }}</strong> — ₹{{ number_format($salary->net_salary,0) }}
                                </p>
                                <form method="POST" action="{{ route('admin.salaries.pay', $salary) }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="mod-form-label">Payment Method</label>
                                        <select name="payment_method" class="mod-form-select" required>
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                            <option value="cheque">Cheque</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="mod-form-label">Remarks (optional)</label>
                                        <input type="text" name="remarks" class="mod-form-input" placeholder="e.g. NEFT ref no.">
                                    </div>
                                    <button type="submit" class="mod-btn-success">
                                        <i class="bi bi-check-circle me-1"></i> Confirm Payment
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
                        <i class="bi bi-wallet2 d-block fs-2 mb-2 opacity-25"></i>
                        No salary records for this month.
                        <button class="btn btn-link btn-sm p-0" data-bs-toggle="offcanvas" data-bs-target="#generatePanel">
                            Generate now
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ── OFFCANVAS: Generate Salaries ────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="generatePanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-wallet2 me-2 text-army"></i>Generate Salaries</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('admin.salaries.generate') }}" method="POST">
            @csrf

            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label class="mod-form-label">Month <span class="text-danger">*</span></label>
                    <select name="month" class="mod-form-select" required>
                        @foreach(range(1,12) as $m)
                            <option value="{{ $m }}" {{ now()->month == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::createFromDate(null,$m,1)->format('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-5">
                    <label class="mod-form-label">Year <span class="text-danger">*</span></label>
                    <select name="year" class="mod-form-select" required>
                        @foreach(range(now()->year, now()->year-2) as $y)
                            <option value="{{ $y }}" {{ now()->year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Generate For</label>
                <select name="role" class="mod-form-select">
                    <option value="">All Staff (Teachers + Employees)</option>
                    <option value="teacher">Teachers Only</option>
                    <option value="employee">Employees Only</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Basic Salary (₹) <span class="text-danger">*</span></label>
                <input type="number" name="basic_salary" class="mod-form-input" placeholder="e.g. 25000" min="0" step="100" required>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="mod-form-label">Allowances (₹)</label>
                    <input type="number" name="allowances" class="mod-form-input" placeholder="0" min="0" step="100" value="0">
                </div>
                <div class="col-6">
                    <label class="mod-form-label">Deductions (₹)</label>
                    <input type="number" name="deductions" class="mod-form-input" placeholder="0" min="0" step="100" value="0">
                </div>
            </div>

            <div class="mod-alert mod-alert-success mb-4 mod-alert-sm">
                <i class="bi bi-info-circle me-1"></i>
                Existing records for the selected month will be skipped automatically.
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-lightning-charge me-1"></i> Generate Now
                </button>
            </div>
        </form>

        {{-- Staff list preview --}}
        @if($staff->count() > 0)
        <hr class="my-4">
        <p class="mod-form-label mb-2">Staff Members ({{ $staff->count() }})</p>
        <div class="staff-list-scroll">
            @foreach($staff as $s)
            <div class="d-flex align-items-center gap-2 py-2 border-bottom" style="font-size:.82rem;">
                <div class="tbl-avatar tbl-avatar-army tbl-avatar-sm">
                    {{ strtoupper(substr($s->name,0,1)) }}
                </div>
                <div class="flex-1">{{ $s->name }}</div>
                <span class="role-pill role-pill-{{ $s->role->value }}">{{ ucfirst($s->role->value) }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

@endsection
