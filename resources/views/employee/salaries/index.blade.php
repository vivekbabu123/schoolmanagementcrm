@extends('layouts.app')
@section('title', 'My Salary')
@section('page_title', 'My Salary')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Salary Slips</h1>
        <p class="page-header-sub">{{ $institute->name }}</p>
    </div>
</div>

{{-- Summary --}}
<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-cash-stack"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($summary['total_paid'], 0) }}</div><div class="mod-summary-lbl">Total Received</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-calendar-check-fill"></i></div>
        <div><div class="mod-summary-val">{{ $summary['paid_months'] }}</div><div class="mod-summary-lbl">Months Paid</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        <div><div class="mod-summary-val">{{ $summary['pending'] }}</div><div class="mod-summary-lbl">Pending</div></div>
    </div>
    @if($summary['last_salary'])
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-wallet2"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($summary['last_salary']->net_salary, 0) }}</div><div class="mod-summary-lbl">Last Received</div></div>
    </div>
    @endif
</div>

<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-file-earmark-text me-2 text-army"></i>Salary History</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern mb-0 align-middle">
            <thead>
                <tr>
                    <th>Period</th>
                    <th>Basic Salary</th>
                    <th>Allowances</th>
                    <th>Deductions</th>
                    <th>Net Salary</th>
                    <th>Paid On</th>
                    <th>Receipt</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salaries as $sal)
                <tr>
                    <td><div class="tbl-name">{{ $sal->monthLabel() }}</div></td>
                    <td>₹{{ number_format($sal->basic_salary, 0) }}</td>
                    <td class="text-army">+₹{{ number_format($sal->allowances, 0) }}</td>
                    <td class="text-danger">-₹{{ number_format($sal->deductions, 0) }}</td>
                    <td class="fw-bold">₹{{ number_format($sal->net_salary, 0) }}</td>
                    <td>{{ $sal->paid_date?->format('d M Y') ?? '—' }}</td>
                    <td><span class="tbl-sub-text">{{ $sal->receipt_number ?? '—' }}</span></td>
                    <td><span class="{{ $sal->statusBadgeClass() }}">{{ ucfirst($sal->status) }}</span></td>
                </tr>
                @empty
                <tr><td colspan="8" class="dash-empty-inline text-center py-4">No salary records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($salaries->hasPages())
    <div class="p-3">{{ $salaries->links() }}</div>
    @endif
</div>
@endsection
