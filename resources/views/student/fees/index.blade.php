@extends('layouts.app')
@section('title', 'My Fee Status')
@section('page_title', 'My Fees')

@section('content')
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">My Fee Status</h1>
        <p class="page-header-sub">{{ $institute->name }}</p>
    </div>
</div>

@include('fees._upi_modal', ['action' => route('student.fees.upi')])
@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

{{-- Summary --}}
<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-receipt-cutoff"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($summary['total_billed'], 0) }}</div><div class="mod-summary-lbl">Total Billed</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-cash-coin"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($summary['total_paid'], 0) }}</div><div class="mod-summary-lbl">Total Paid</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-clock-history"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($summary['balance'], 0) }}</div><div class="mod-summary-lbl">Balance Due</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        <div><div class="mod-summary-val">{{ $summary['pending_count'] }}</div><div class="mod-summary-lbl">Pending Bills</div></div>
    </div>
</div>

{{-- Fee Table --}}
<div class="dash-chart-card">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-receipt-cutoff me-2 text-army"></i>Fee History</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern mb-0 align-middle">
            <thead>
                <tr>
                    <th>Fee Structure</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Due Date</th>
                    <th>Paid Date</th>
                    <th>Receipt</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($fees as $fee)
                <tr>
                    <td>
                        <div class="tbl-name">{{ $fee->feeStructure?->name ?? '—' }}</div>
                        <div class="tbl-sub-text">{{ $fee->feeStructure?->frequencyLabel() ?? '' }}</div>
                    </td>
                    <td class="fw-semibold">
                        ₹{{ number_format($fee->amount, 0) }}
                        @if((float) $fee->concession_amount > 0)<div class="tbl-sub-text text-success">after ₹{{ number_format($fee->concession_amount, 0) }} concession</div>@endif
                        @if((float) $fee->fine_amount > 0)<div class="tbl-sub-text text-danger">+ ₹{{ number_format($fee->fine_amount, 0) }} late fine</div>@endif
                    </td>
                    <td class="text-army fw-semibold">₹{{ number_format($fee->paid_amount, 0) }}</td>
                    <td class="{{ $fee->balance() > 0 ? 'text-danger fw-semibold' : '' }}">₹{{ number_format($fee->balance(), 0) }}</td>
                    <td>{{ $fee->due_date?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $fee->paid_date?->format('d M Y') ?? '—' }}</td>
                    <td>@include('fees._receipt_links', ['payments' => $fee->payments])</td>
                    <td><span class="{{ $fee->statusBadgeClass() }}">{{ ucfirst($fee->status) }}</span>@include('fees._upi_pay')</td>
                </tr>
                @empty
                <tr><td colspan="8" class="dash-empty-inline text-center py-4">No fee records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($fees->hasPages())
    <div class="p-3">{{ $fees->links() }}</div>
    @endif
</div>
@endsection
