@extends('layouts.app')
@section('title', 'Fee Management')
@section('page_title', 'Fee Management')

@section('content')

{{-- Page Header --}}
<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
    </div>
    <h1 class="mod-page-title">Fee Management</h1>
    <p class="mod-page-subtitle">Create fee structures, generate bills, and track collections for {{ $institute->name }}.</p>
    <a href="{{ route('admin.fees.concessions.index') }}" class="btn btn-sm btn-outline-primary rounded-3 mt-2">
        <i class="bi bi-percent me-1"></i>Concessions
    </a>
    <a href="{{ route('admin.fees.upi.index') }}" class="btn btn-sm btn-outline-primary rounded-3 mt-2">
        <i class="bi bi-qr-code me-1"></i>UPI payments
    </a>
</div>

{{-- Flash --}}
@if(session('error'))
    <div class="mod-alert mod-alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i>{{ session('error') }}
    </div>
@endif
@if(session('success'))
    <div class="mod-alert mod-alert-success">
        <i class="bi bi-check-circle-fill"></i>{{ session('success') }}
    </div>
@endif

{{-- Summary Cards --}}
<div class="mod-summary-row">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-cash-coin"></i></div>
        <div>
            <div class="mod-summary-val">₹{{ number_format($summary['total_collected'], 0) }}</div>
            <div class="mod-summary-lbl">Total Collected</div>
        </div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-clock-history"></i></div>
        <div>
            <div class="mod-summary-val">{{ $summary['total_pending'] }}</div>
            <div class="mod-summary-lbl">Pending Dues</div>
        </div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-file-earmark-text"></i></div>
        <div>
            <div class="mod-summary-val">{{ $structures->count() }}</div>
            <div class="mod-summary-lbl">Fee Structures</div>
        </div>
    </div>
</div>

<div class="row g-4">

    {{-- Left: Fee Structure List --}}
    <div class="col-lg-7">
        <div class="mod-card">
            <div class="mod-card-head">
                <span class="mod-card-head-title">
                    <i class="bi bi-list-ul text-success"></i> Active Structures
                </span>
                <span class="badge bg-primary">{{ $structures->count() }}</span>
            </div>

            @if($structures->isEmpty())
                <div class="empty-state-box">
                    <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-receipt-cutoff"></i></div>
                    <p class="empty-state-text">No fee structures yet. Create your first one.</p>
                </div>
            @else
                <div class="p-3">
                    @foreach($structures as $fs)
                    <div class="fee-struct-card">
                        <div class="fee-struct-icon"><i class="bi bi-receipt-cutoff"></i></div>
                        <div class="flex-grow-1">
                            <div class="fee-struct-name">{{ $fs->name }}</div>
                            <div class="fee-struct-meta">
                                {{ $fs->eduClass ? $fs->eduClass->name : 'All Students' }}
                                &nbsp;·&nbsp;
                                <span class="fee-freq-pill">{{ $fs->frequencyLabel() }}</span>
                                &nbsp;·&nbsp;
                                {{ $fs->collections_count }} entries
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fee-amount-tag">₹{{ number_format($fs->amount, 0) }}</div>
                            <div class="mt-2 d-flex gap-1 justify-content-end">
                                <a href="{{ route('admin.fees.show', $fs) }}" class="btn btn-sm btn-outline-primary rounded-3">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form action="{{ route('admin.fees.destroy', $fs) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Delete this fee structure?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger rounded-3">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Right: Create Fee Structure --}}
    <div class="col-lg-5">
        <div class="mod-card">
            <div class="mod-card-head">
                <span class="mod-card-head-title">
                    <i class="bi bi-plus-circle text-success"></i> New Fee Structure
                </span>
            </div>
            <div class="p-4">
                <form action="{{ route('admin.fees.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="mod-form-label">Fee Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="mod-form-input @error('name') is-invalid @enderror"
                               placeholder="e.g. Monthly Tuition, Lab Fee"
                               value="{{ old('name') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="mod-form-label">Applicable Class</label>
                        <select name="edu_class_id" class="mod-form-select">
                            <option value="">All Students (institute-wide)</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" {{ old('edu_class_id') == $cls->id ? 'selected' : '' }}>
                                    {{ $cls->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="mod-form-label">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="mod-form-input @error('amount') is-invalid @enderror"
                                   placeholder="500" min="1" step="0.01"
                                   value="{{ old('amount') }}" required>
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-5">
                            <label class="mod-form-label">Due Day</label>
                            <input type="number" name="due_day" class="mod-form-input"
                                   placeholder="10" min="1" max="28"
                                   value="{{ old('due_day', 10) }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="mod-form-label">Frequency <span class="text-danger">*</span></label>
                        <select name="frequency" class="mod-form-select @error('frequency') is-invalid @enderror" required>
                            @foreach(['monthly'=>'Monthly','quarterly'=>'Quarterly','annually'=>'Annually','one_time'=>'One Time'] as $val => $lbl)
                                <option value="{{ $val }}" {{ old('frequency','monthly') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    @include('admin.fees._late_fine_fields')

                    <div class="mb-4">
                        <label class="mod-form-label">Description (optional)</label>
                        <input type="text" name="description" class="mod-form-input"
                               placeholder="Short note" value="{{ old('description') }}">
                    </div>

                    <button type="submit" class="mod-btn-success">
                        <i class="bi bi-plus-lg me-1"></i> Create Fee Structure
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection
