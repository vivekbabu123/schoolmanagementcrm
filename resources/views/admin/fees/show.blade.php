@extends('layouts.app')
@section('title', $fee->name . ' — Collections')
@section('page_title', 'Fee Collections')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
        <span class="text-muted small">
            / <a href="{{ route('admin.fees.index') }}" class="text-decoration-none text-muted">Fees</a>
        </span>
    </div>
    <h1 class="mod-page-title">{{ $fee->name }}</h1>
    <p class="mod-page-subtitle">
        ₹{{ number_format($fee->amount, 0) }} &nbsp;·&nbsp; {{ $fee->frequencyLabel() }}
        @if($fee->eduClass) &nbsp;·&nbsp; {{ $fee->eduClass->name }} @endif
        &nbsp;·&nbsp; Late fine: {{ $fee->lateFineLabel() }}
    </p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success d-flex flex-wrap align-items-center gap-2">
        <span><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</span>
        @if(session('whatsapp_receipt'))
            <a href="{{ session('whatsapp_receipt') }}" target="_blank" rel="noopener" class="btn btn-sm btn-success ms-auto">
                <i class="bi bi-whatsapp me-1"></i>Send receipt on WhatsApp
            </a>
        @endif
    </div>
@endif
@if($errors->any())
    <div class="mod-alert mod-alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i>{{ $errors->first() }}
    </div>
@endif

{{-- Summary --}}
<div class="mod-summary-row mb-4">
    @php
        $paid    = $collections->where('status','paid')->count();
        $partial = $collections->where('status','partial')->count();
        $pending = $collections->whereIn('status',['pending'])->count();
        $total   = $collections->total();
    @endphp
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-check-circle"></i></div>
        <div><div class="mod-summary-val">{{ $paid }}</div><div class="mod-summary-lbl">Paid</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-half"></i></div>
        <div><div class="mod-summary-val">{{ $partial }}</div><div class="mod-summary-lbl">Partial</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-clock-history"></i></div>
        <div><div class="mod-summary-val">{{ $pending }}</div><div class="mod-summary-lbl">Pending</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-people"></i></div>
        <div><div class="mod-summary-val">{{ $total }}</div><div class="mod-summary-lbl">Total Entries</div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="mod-card">
            <div class="mod-card-head">
                <span class="mod-card-head-title">
                    <i class="bi bi-receipt text-primary"></i> Collection Entries
                </span>
            </div>

            @if($collections->isEmpty())
                <div class="empty-state-box">
                    <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-receipt"></i></div>
                    <p class="empty-state-text">No entries yet. Generate fee bills using the form.</p>
                </div>
            @else
                @foreach($collections as $col)
                <div class="pay-row">
                    <div class="pay-avatar">{{ strtoupper(substr($col->student->name ?? 'S', 0, 1)) }}</div>
                    <div class="flex-grow-1">
                        <div class="pay-student-name">{{ $col->student->name ?? '—' }}</div>
                        <div class="pay-due-date">Due: {{ $col->due_date->format('d M Y') }}</div>
                        @foreach($col->payments as $p)
                            <div class="pay-history-line {{ $p->isCancelled() ? 'pay-history-cancelled' : '' }}">
                                <a href="{{ route('fee-receipts.show', $p) }}" target="_blank" class="receipt-chip text-decoration-none" title="Print receipt">
                                    <i class="bi bi-printer"></i>{{ $p->receipt_number }}
                                </a>
                                <span class="pay-history-text">₹{{ number_format($p->amount, 0) }} · {{ $p->modeLabel() }} · {{ $p->paid_on->format('d M Y') }}</span>
                                @if($p->isCancelled())
                                    <span class="pay-cancelled-tag" title="{{ $p->cancel_reason }}">Cancelled: {{ \Illuminate\Support\Str::limit($p->cancel_reason, 40) }}</span>
                                @else
                                    <form action="{{ route('admin.fees.payments.cancel', $p) }}" method="POST" class="d-inline"
                                          onsubmit="var r = prompt('Reason for cancelling receipt {{ $p->receipt_number }} (₹{{ number_format($p->amount, 0) }}):'); if (!r || !r.trim()) return false; this.cancel_reason.value = r.trim(); return true;">
                                        @csrf
                                        <input type="hidden" name="cancel_reason">
                                        <button type="submit" class="pay-cancel-btn" title="Cancel this payment">Cancel</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="pay-amount-col me-3">
                        <div class="pay-amount-paid">₹{{ number_format($col->paid_amount, 0) }}</div>
                        @if($col->balance() > 0)
                            <div class="pay-amount-balance">Balance: ₹{{ number_format($col->balance(), 0) }}</div>
                        @endif
                        @if((float) $col->concession_amount > 0)
                            <div class="pay-due-date text-success">Concession: ₹{{ number_format($col->concession_amount, 0) }}</div>
                        @endif
                        @if((float) $col->fine_amount > 0)
                            <div class="pay-due-date text-danger">
                                Late fine: ₹{{ number_format($col->fine_amount, 0) }}
                                @if(in_array($col->status, ['pending', 'partial']))
                                    <form action="{{ route('admin.fees.waive-fine', $col) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Waive the ₹{{ number_format($col->fine_amount, 0) }} late fine for this bill?')">
                                        @csrf
                                        <button type="submit" class="pay-cancel-btn">Waive</button>
                                    </form>
                                @endif
                            </div>
                        @elseif($col->fine_waived)
                            <div class="pay-due-date text-muted">Late fine waived</div>
                        @endif
                    </div>
                    <div class="me-3">
                        <span class="{{ $col->statusBadgeClass() }}">{{ ucfirst($col->status) }}</span>
                    </div>
                    @if($col->status !== 'paid' && $col->status !== 'waived')
                    <form action="{{ route('admin.fees.collect', $col) }}" method="POST">
                        @csrf
                        <div class="pay-inline-form">
                            <input type="number" name="paid_amount" class="pay-inline-input"
                                   placeholder="₹ amount"
                                   value="{{ $col->balance() }}"
                                   min="0.01" max="{{ $col->balance() }}" step="0.01" required>
                            <select name="payment_mode" class="pay-inline-input pay-inline-select" required>
                                @foreach(\App\Models\FeePayment::MODES as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="pay-inline-btn">
                                <i class="bi bi-check-lg"></i> Collect
                            </button>
                        </div>
                    </form>
                    @endif
                </div>
                @endforeach

                <div class="p-3">
                    {{ $collections->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Right: Generate bills --}}
    <div class="col-lg-4">
        <div class="mod-card">
            <div class="mod-card-head">
                <span class="mod-card-head-title">
                    <i class="bi bi-lightning-charge text-warning"></i> Generate Bills
                </span>
            </div>
            <div class="p-4">
                <p class="text-muted small mb-3">
                    Generate a fee entry for every
                    @if($fee->eduClass) <strong>{{ $fee->eduClass->name }}</strong> @else <strong>all students</strong> @endif
                    student. Existing entries for the same due date are skipped.
                </p>
                <form action="{{ route('admin.fees.generate', $fee) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="mod-form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" class="mod-form-input"
                               value="{{ now()->day($fee->due_day)->format('Y-m-d') }}" required>
                    </div>
                    <button type="submit" class="btn-generate-fee w-100">
                        <i class="bi bi-lightning-charge"></i> Generate Fee Bills
                    </button>
                </form>
            </div>
        </div>

        <div class="mod-card mt-3">
            <div class="mod-card-head">
                <span class="mod-card-head-title">
                    <i class="bi bi-alarm text-danger"></i> Late Fine Settings
                </span>
            </div>
            <form action="{{ route('admin.fees.late-fine', $fee) }}" method="POST" class="p-4">
                @csrf @method('PATCH')
                @include('admin.fees._late_fine_fields', ['fee' => $fee])
                <button type="submit" class="mod-btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Save Late Fine Rule</button>
            </form>
        </div>

        <div class="mt-3">
            <a href="{{ route('admin.fees.index') }}" class="btn btn-outline-secondary w-100 rounded-3">
                <i class="bi bi-arrow-left me-2"></i>Back to Fee Structures
            </a>
        </div>
    </div>
</div>

@endsection
