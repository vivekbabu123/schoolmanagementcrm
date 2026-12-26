@extends('layouts.app')
@section('title', 'Expense Book')
@section('page_title', 'Expense Book')

@section('content')
@php
    use App\Models\Expense;
    $left   = $collected - $salaries - $spent;
    $inr    = fn ($v) => '₹'.number_format((float) $v, 0);
    $prev   = $month->copy()->subMonthNoOverflow()->format('Y-m');
    $next   = $month->copy()->addMonthNoOverflow();
    $maxCat = max(1, (float) $byCategory->max());
    $maxTr  = max(1, (float) $trend->max(fn ($t) => max($t['in'], $t['out'])));
@endphp

<div class="people-head">
    <div class="d-flex align-items-center gap-3">
        <div class="people-head-icon tone-amber"><i class="bi bi-wallet"></i></div>
        <div>
            <h1 class="dash-title mb-0">Expense Book</h1>
            <p class="dash-subtitle mb-0">Money in and out for {{ $month->format('F Y') }}.</p>
        </div>
    </div>
    <div class="people-head-actions">
        <a href="{{ route('admin.expenses.index', ['month' => $month->format('Y-m'), 'export' => 1] + request()->only('category')) }}" class="btn btn-light border"><i class="bi bi-download me-1"></i>CSV</a>
        <button type="button" class="btn btn-primary people-add-btn" data-bs-toggle="offcanvas" data-bs-target="#expensePanel">
            <i class="bi bi-plus-lg me-1"></i>Add expense
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-3" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('admin.expenses.index', ['month' => $prev]) }}" class="btn btn-light border"><i class="bi bi-chevron-left"></i></a>
    <input type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" class="form-control" style="max-width: 180px" onchange="this.form.submit()">
    @if($next->lte(now()))
        <a href="{{ route('admin.expenses.index', ['month' => $next->format('Y-m')]) }}" class="btn btn-light border"><i class="bi bi-chevron-right"></i></a>
    @endif
    <select name="category" class="form-select" style="max-width: 230px" onchange="this.form.submit()">
        <option value="">All categories</option>
        @foreach(Expense::CATEGORIES as $c => $i)<option @selected(request('category') === $c)>{{ $c }}</option>@endforeach
    </select>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="stat-card-v2">
        <div class="stat-icon-v2 accent-green"><i class="bi bi-arrow-down-left-circle"></i></div>
        <div><div class="stat-val-v2">{{ $inr($collected) }}</div><div class="stat-label-v2">Fees collected</div></div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="stat-card-v2">
        <div class="stat-icon-v2 accent-blue"><i class="bi bi-people"></i></div>
        <div><div class="stat-val-v2">{{ $inr($salaries) }}</div><div class="stat-label-v2">Salaries paid</div></div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="stat-card-v2">
        <div class="stat-icon-v2 accent-amber"><i class="bi bi-receipt"></i></div>
        <div><div class="stat-val-v2">{{ $inr($spent) }}</div><div class="stat-label-v2">Other expenses</div></div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="stat-card-v2">
        <div class="stat-icon-v2 {{ $left >= 0 ? 'accent-green' : 'accent-rose' }}"><i class="bi bi-piggy-bank"></i></div>
        <div><div class="stat-val-v2 text-nowrap {{ $left < 0 ? 'text-danger' : '' }}">{{ $left < 0 ? '−' : '' }}{{ $inr(abs($left)) }}</div><div class="stat-label-v2">{{ $left >= 0 ? 'Left this month' : 'Short this month' }}</div></div>
    </div></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="mod-card">
            <div class="mod-card-head"><span class="mod-card-head-title"><i class="bi bi-journal-text text-primary"></i> Entries ({{ $expenses->count() }})</span></div>
            @if($expenses->isEmpty())
                <div class="empty-state-box">
                    <div class="empty-state-icon"><i class="bi bi-wallet"></i></div>
                    <p class="empty-state-text">No expenses written for {{ $month->format('F') }}. Add bills like electricity, rent or repairs to see where money goes.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-modern mb-0 align-middle">
                        <thead><tr><th>Date</th><th>Expense</th><th>Mode</th><th class="text-end">Amount</th><th></th></tr></thead>
                        <tbody>
                        @foreach($expenses as $e)
                            <tr>
                                <td class="text-nowrap small">{{ $e->spent_on->format('d M') }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="exp-icon"><i class="bi {{ $e->icon() }}"></i></span>
                                        <div>
                                            <div class="fw-semibold">{{ $e->description }}</div>
                                            <div class="tbl-sub-text">{{ $e->category }}{{ $e->paid_to ? ' · '.$e->paid_to : '' }}{{ $e->creator ? ' · by '.$e->creator->name : '' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small">{{ Expense::MODES[$e->payment_mode] ?? $e->payment_mode }}</td>
                                <td class="text-end fw-bold">{{ $inr($e->amount) }}</td>
                                <td class="text-end text-nowrap">
                                    @if($e->bill_path)
                                        <a href="{{ route('admin.expenses.bill', $e) }}" target="_blank" class="btn btn-sm btn-light border" title="View bill"><i class="bi bi-paperclip"></i></a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.expenses.destroy', $e) }}" class="d-inline" onsubmit="return confirm('Delete this expense?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light border text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">{{ $inr($expenses->sum('amount')) }}</th><th></th></tr></tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>
    <div class="col-lg-4">
        <div class="mod-card mb-4">
            <div class="mod-card-head"><span class="mod-card-head-title"><i class="bi bi-pie-chart text-primary"></i> Where it went</span></div>
            <div class="p-3">
                @forelse($byCategory as $cat => $amt)
                    <div class="exp-bar">
                        <div class="d-flex justify-content-between small"><span><i class="bi {{ Expense::CATEGORIES[$cat] ?? 'bi-receipt' }} me-1"></i>{{ $cat }}</span><b>{{ $inr($amt) }}</b></div>
                        <div class="exp-bar-track"><span style="width: {{ round($amt / $maxCat * 100) }}%"></span></div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Nothing yet.</p>
                @endforelse
            </div>
        </div>
        <div class="mod-card">
            <div class="mod-card-head"><span class="mod-card-head-title"><i class="bi bi-bar-chart text-primary"></i> Last 6 months</span></div>
            <div class="p-3">
                <div class="exp-trend">
                    @foreach($trend as $t)
                        <div class="exp-trend-col" title="{{ $t['label'] }}: in {{ $inr($t['in']) }}, out {{ $inr($t['out']) }}">
                            <div class="exp-trend-bars">
                                <span class="in" style="height: {{ round($t['in'] / $maxTr * 100) }}%"></span>
                                <span class="out" style="height: {{ round($t['out'] / $maxTr * 100) }}%"></span>
                            </div>
                            <small>{{ $t['label'] }}</small>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex gap-3 small text-muted mt-2"><span><i class="exp-dot in"></i>Fees in</span><span><i class="exp-dot out"></i>Salaries + expenses</span></div>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end people-drawer" tabindex="-1" id="expensePanel">
    <form method="POST" action="{{ route('admin.expenses.store') }}" enctype="multipart/form-data" class="d-flex flex-column h-100">
        @csrf
        <div class="people-drawer-head d-flex align-items-center justify-content-between">
            <div><h5 class="mb-0 fw-bold">Add expense</h5><small class="text-muted">A bill photo helps at audit time.</small></div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="people-drawer-body">
            @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" step="0.01" min="1" class="form-control" required value="{{ old('amount') }}">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Date <span class="text-danger">*</span></label>
                    <input type="date" name="spent_on" class="form-control" required max="{{ today()->toDateString() }}" value="{{ old('spent_on', today()->toDateString()) }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-medium">Category <span class="text-danger">*</span></label>
                    <div class="exp-cats">
                        @foreach(Expense::CATEGORIES as $c => $i)
                            <input type="radio" class="btn-check" name="category" id="cat{{ $loop->index }}" value="{{ $c }}" @checked(old('category', 'Other') === $c) required>
                            <label for="cat{{ $loop->index }}"><i class="bi {{ $i }}"></i>{{ $c }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-medium">What for <span class="text-danger">*</span></label>
                    <input type="text" name="description" class="form-control" required maxlength="200" value="{{ old('description') }}" placeholder="e.g. Electricity bill - November">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Paid to</label>
                    <input type="text" name="paid_to" class="form-control" maxlength="100" value="{{ old('paid_to') }}" placeholder="Optional">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Paid by</label>
                    <select name="payment_mode" class="form-select">
                        @foreach(Expense::MODES as $k => $l)<option value="{{ $k }}" @selected(old('payment_mode', 'cash') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-medium">Bill / receipt</label>
                    <input type="file" name="bill" class="form-control" accept="image/*,application/pdf">
                    <div class="form-text">Photo or PDF, up to 5 MB.</div>
                </div>
            </div>
        </div>
        <div class="people-drawer-foot d-flex gap-2">
            <button type="button" class="btn btn-light border" data-bs-dismiss="offcanvas">Cancel</button>
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-check-lg me-1"></i>Save expense</button>
        </div>
    </form>
</div>

@if($errors->any())
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('expensePanel')).show());</script>
@endpush
@endif
@endsection
