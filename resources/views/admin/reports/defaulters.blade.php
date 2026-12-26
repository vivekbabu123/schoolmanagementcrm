@extends('layouts.app')
@section('title', 'Fee Defaulters')
@section('page_title', 'Reports')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="text-muted small"><a href="{{ route('admin.reports.index') }}" class="text-decoration-none text-muted">Reports</a> /</span>
    </div>
    <h1 class="mod-page-title">Fee Defaulters</h1>
    <p class="mod-page-subtitle">Bills past their due date that are unpaid or partly paid (current session).</p>
</div>

<div class="att-select-bar mb-4">
    <form action="{{ route('admin.reports.defaulters') }}" method="GET">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="mod-form-label">Class</label>
                <select name="edu_class_id" class="mod-form-select">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" @selected($classId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="mod-btn-primary"><i class="bi bi-search me-1"></i>View</button>
            </div>
            <div class="col-md-5 text-md-end">
                <a href="{{ route('admin.reports.defaulters', array_filter(['edu_class_id' => $classId, 'export' => 1])) }}" class="btn btn-outline-success rounded-3">
                    <i class="bi bi-file-earmark-excel me-1"></i>Download Excel
                </a>
                {{-- WhatsApp opens one chat at a time; this walks down the list --}}
                <button type="button" class="btn btn-success rounded-3 ms-1" title="Opens WhatsApp for the next parent not yet reminded"
                        onclick="const n = document.querySelector('.wa-remind.btn-success'); if (n) { n.click(); } else { alert('All parents on this page have been reminded.'); }">
                    <i class="bi bi-whatsapp me-1"></i>Remind next parent
                </button>
            </div>
        </div>
    </form>
</div>

<div class="mod-summary-row mb-4">
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-people"></i></div>
        <div><div class="mod-summary-val">{{ $students }}</div><div class="mod-summary-lbl">Students</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-amber"><i class="bi bi-receipt"></i></div>
        <div><div class="mod-summary-val">{{ $bills->count() }}</div><div class="mod-summary-lbl">Overdue Bills</div></div>
    </div>
    <div class="mod-summary-card">
        <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-currency-rupee"></i></div>
        <div><div class="mod-summary-val">₹{{ number_format($due, 0) }}</div><div class="mod-summary-lbl">Total Outstanding</div></div>
    </div>
</div>

<div class="mod-card">
    @if($bills->isEmpty())
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-emoji-smile"></i></div>
            <p class="empty-state-text">No overdue fees. Everyone is up to date.</p>
        </div>
    @else
        <div class="table-responsive p-3">
            <table class="table table-modern mb-0">
                <thead>
                    <tr>
                        <th>Student</th><th>Class</th><th>Guardian</th><th>Fee</th><th>Due Date</th>
                        <th class="text-end">Overdue</th><th class="text-end">Amount</th><th class="text-end">Fine</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th class="text-end">Remind</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bills as $b)
                        <tr>
                            <td class="fw-semibold">{{ $b->student->name }}</td>
                            <td>{{ $b->student->eduClass?->name ?? '—' }}{{ $b->student->section ? ' - '.$b->student->section->name : '' }}</td>
                            <td>
                                {{ $b->student->guardian?->name ?? '—' }}
                                @if($b->student->guardian)
                                    @if($b->student->guardian->phone)
                                        <div class="small"><a href="tel:+91{{ $b->student->guardian->phone }}" class="text-decoration-none"><i class="bi bi-telephone me-1"></i>{{ \App\Support\Phone::format($b->student->guardian->phone) }}</a></div>
                                    @endif
                                    <div class="text-muted small">{{ $b->student->guardian->email }}</div>
                                @endif
                            </td>
                            <td>{{ $b->feeStructure?->name ?? '—' }}</td>
                            <td>{{ $b->due_date->format('d M Y') }}</td>
                            <td class="text-end">{{ (int) $b->due_date->diffInDays(today()) }} days</td>
                            <td class="text-end">₹{{ number_format((float) $b->amount, 0) }}</td>
                            <td class="text-end {{ (float) $b->fine_amount > 0 ? 'text-danger' : 'text-muted' }}">₹{{ number_format((float) $b->fine_amount, 0) }}</td>
                            <td class="text-end">₹{{ number_format((float) $b->paid_amount, 0) }}</td>
                            <td class="text-end fw-bold text-danger">₹{{ number_format($b->balance(), 0) }}</td>
                            <td class="text-end">
                                @if($wa = \App\Support\WhatsApp::feeReminder($b))
                                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-success wa-remind" title="Send fee reminder on WhatsApp"
                                       onclick="this.classList.replace('btn-success','btn-outline-success'); this.innerHTML='<i class=&quot;bi bi-check2&quot;></i> Sent'">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                @else
                                    <span class="text-muted small" title="No mobile number">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
