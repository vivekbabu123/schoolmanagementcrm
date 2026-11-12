@extends('layouts.app')
@section('title', 'Fee Concessions')
@section('page_title', 'Fee Concessions')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="text-muted small"><a href="{{ route('admin.fees.index') }}" class="text-decoration-none text-muted">Fees</a> /</span>
    </div>
    <h1 class="mod-page-title">Fee Concessions</h1>
    <p class="mod-page-subtitle">Standing discounts per student (sibling, staff ward, RTE...). Applied automatically whenever bills are generated.</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mod-alert mod-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i>{{ $errors->first() }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="mod-card">
            <div class="mod-card-head">
                <span class="mod-card-head-title"><i class="bi bi-percent text-primary"></i> Active Concessions ({{ $concessions->count() }})</span>
            </div>
            @if($concessions->isEmpty())
                <div class="empty-state-box">
                    <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-percent"></i></div>
                    <p class="empty-state-text">No concessions yet. Add one using the form.</p>
                </div>
            @else
                <div class="table-responsive p-3">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr><th>Student</th><th>Fee</th><th>Concession</th><th>Reason</th><th>Added</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach($concessions as $c)
                                <tr>
                                    <td>
                                        <span class="fw-semibold">{{ $c->student->name }}</span>
                                        @if($c->student->trashed())<span class="badge bg-secondary ms-1">Removed</span>@endif
                                        <div class="text-muted small">{{ $c->student->eduClass?->name ?? '—' }}</div>
                                    </td>
                                    <td>{{ $c->feeStructure?->name ?? 'All fees' }}</td>
                                    <td class="fw-bold text-success">{{ $c->label() }}</td>
                                    <td>{{ $c->reason }}</td>
                                    <td class="text-muted small">{{ $c->created_at->format('d M Y') }}<br>{{ $c->createdBy?->name }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.fees.concessions.destroy', $c) }}"
                                              onsubmit="return confirm('Remove this concession? Already-generated bills keep their discount.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger border-0" title="Remove"><i class="bi bi-trash3"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mod-card">
            <div class="mod-card-head">
                <span class="mod-card-head-title"><i class="bi bi-plus-circle text-success"></i> Add Concession</span>
            </div>
            <form method="POST" action="{{ route('admin.fees.concessions.store') }}" class="p-4">
                @csrf
                <div class="mb-3">
                    <label class="mod-form-label">Student <span class="text-danger">*</span></label>
                    <select name="student_id" class="mod-form-select" required>
                        <option value="">— Select student —</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}" @selected(old('student_id') == $s->id)>{{ $s->name }}{{ $s->eduClass ? ' ('.$s->eduClass->name.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="mod-form-label">Applies to</label>
                    <select name="fee_structure_id" class="mod-form-select">
                        <option value="">All fees</option>
                        @foreach($structures as $fs)
                            <option value="{{ $fs->id }}" @selected(old('fee_structure_id') == $fs->id)>{{ $fs->name }} (₹{{ number_format($fs->amount, 0) }})</option>
                        @endforeach
                    </select>
                    <div class="form-text">A concession for a specific fee overrides an "All fees" one.</div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="mod-form-label">Type</label>
                        <select name="type" class="mod-form-select">
                            <option value="percent" @selected(old('type', 'percent') === 'percent')>%</option>
                            <option value="fixed" @selected(old('type') === 'fixed')>₹ Fixed</option>
                        </select>
                    </div>
                    <div class="col-7">
                        <label class="mod-form-label">Value <span class="text-danger">*</span></label>
                        <input type="number" name="value" class="mod-form-input" min="0.01" step="0.01" value="{{ old('value') }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mod-form-label">Reason <span class="text-danger">*</span></label>
                    <select name="reason" class="mod-form-select" required>
                        @foreach(\App\Models\FeeConcession::REASONS as $r)
                            <option value="{{ $r }}" @selected(old('reason') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="mod-form-label">Note</label>
                    <input type="text" name="note" class="mod-form-input" maxlength="200" value="{{ old('note') }}" placeholder="e.g. Sibling of Riya, Class 5">
                </div>
                <div class="form-check mb-4">
                    <input type="checkbox" name="apply_existing" value="1" class="form-check-input" id="applyExisting" @checked(old('apply_existing'))>
                    <label class="form-check-label small" for="applyExisting">Also apply to this student's existing unpaid / partly-paid bills</label>
                </div>
                <button type="submit" class="mod-btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Add Concession</button>
            </form>
        </div>
    </div>
</div>

@endsection
