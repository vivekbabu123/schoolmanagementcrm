@extends('layouts.app')
@section('title', 'Fee Collection Report')
@section('page_title', 'Reports')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="text-muted small"><a href="{{ route('admin.reports.index') }}" class="text-decoration-none text-muted">Reports</a> /</span>
    </div>
    <h1 class="mod-page-title">Fee Collection</h1>
    <p class="mod-page-subtitle">
        {{ $from->equalTo($to) ? $from->format('d M Y') : $from->format('d M Y').' – '.$to->format('d M Y') }}
        · cancelled receipts excluded
    </p>
</div>

<div class="att-select-bar mb-4">
    <form action="{{ route('admin.reports.collections') }}" method="GET">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="mod-form-label">From</label>
                <input type="date" name="from" class="mod-form-input" value="{{ $from->format('Y-m-d') }}">
            </div>
            <div class="col-md-3">
                <label class="mod-form-label">To</label>
                <input type="date" name="to" class="mod-form-input" value="{{ $to->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <label class="mod-form-label">Mode</label>
                <select name="mode" class="mod-form-select">
                    <option value="">All</option>
                    @foreach(\App\Models\FeePayment::MODES as $val => $label)
                        <option value="{{ $val }}" @selected($mode === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="mod-btn-primary"><i class="bi bi-search me-1"></i>View</button>
            </div>
            <div class="col-md-2 text-md-end">
                <a href="{{ route('admin.reports.collections', array_filter(['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'mode' => $mode, 'export' => 1])) }}" class="btn btn-outline-success rounded-3">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </a>
            </div>
        </div>
    </form>
</div>

<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-currency-rupee"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($total, 0) }}</div><div class="mod-summary-lbl">Total Collected</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-receipt"></i></div>
        <div><div class="mod-summary-val">{{ $payments->count() }}</div><div class="mod-summary-lbl">Receipts</div></div>
    </div>
    @foreach($byMode as $m => $amt)
        <div class="mod-summary-card">
            <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-wallet2"></i></div>
            <div><div class="mod-summary-val">₹{{ number_format($amt, 0) }}</div><div class="mod-summary-lbl">{{ \App\Models\FeePayment::MODES[$m] ?? ucfirst($m) }}</div></div>
        </div>
    @endforeach
</div>

<div class="mod-card">
    @if($payments->isEmpty())
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-cash-stack"></i></div>
            <p class="empty-state-text">No payments received in this period.</p>
        </div>
    @else
        <div class="table-responsive p-3">
            <table class="table table-modern mb-0">
                <thead>
                    <tr><th>Date</th><th>Receipt</th><th>Student</th><th>Class</th><th>Fee</th><th>Mode</th><th class="text-end">Amount</th><th>Collected By</th></tr>
                </thead>
                <tbody>
                    @foreach($payments as $p)
                        <tr>
                            <td>{{ $p->paid_on->format('d M Y') }}</td>
                            <td><a href="{{ route('fee-receipts.show', $p) }}" target="_blank" class="receipt-chip text-decoration-none"><i class="bi bi-printer"></i>{{ $p->receipt_number }}</a></td>
                            <td class="fw-semibold">{{ $p->collection?->student?->name ?? '—' }}</td>
                            <td>{{ $p->collection?->student?->eduClass?->name ?? '—' }}</td>
                            <td>{{ $p->collection?->feeStructure?->name ?? '—' }}</td>
                            <td>{{ $p->modeLabel() }}</td>
                            <td class="text-end fw-bold">₹{{ number_format((float) $p->amount, 0) }}</td>
                            <td>{{ $p->collectedBy?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                    <tr class="fw-bold">
                        <td colspan="6" class="text-end">Total</td>
                        <td class="text-end">₹{{ number_format($total, 0) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
