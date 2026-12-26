@extends('layouts.app')
@section('title', 'UPI Payments')
@section('page_title', 'UPI Payments')

@section('content')
<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="text-muted small"><a href="{{ route('admin.fees.index') }}" class="text-decoration-none text-muted">Fees</a> /</span>
    </div>
    <h1 class="mod-page-title">UPI Payments to verify</h1>
    <p class="mod-page-subtitle">Parents and students who paid by scanning the school UPI QR. Check the UTR in your bank / UPI app, then approve to create the receipt.</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success d-flex flex-wrap align-items-center gap-2">
        <span><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</span>
        @if(session('whatsapp_receipt'))
            <a href="{{ session('whatsapp_receipt') }}" target="_blank" rel="noopener" class="btn btn-sm btn-success ms-auto"><i class="bi bi-whatsapp me-1"></i>Send receipt on WhatsApp</a>
        @endif
    </div>
@endif
@if(! auth()->user()->institute?->upi_id)
    <div class="mod-alert mod-alert-warning"><i class="bi bi-info-circle-fill"></i>Add your school UPI ID in <a href="{{ route('admin.school.edit') }}">School Profile</a> so parents see a "Pay by UPI" QR on their fee page.</div>
@endif

<div class="mod-card">
    @if($requests->isEmpty())
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-fee"><i class="bi bi-qr-code"></i></div>
            <p class="empty-state-text">No UPI payments submitted yet.</p>
        </div>
    @else
        <div class="table-responsive p-3">
            <table class="table table-modern mb-0 align-middle">
                <thead><tr><th>Student</th><th>Fee</th><th class="text-end">Amount</th><th>UTR</th><th>Sent</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @foreach($requests as $r)
                    @php $s = $r->collection?->student; @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $s?->name ?? '—' }}</div>
                            <div class="tbl-sub-text">{{ $s?->eduClass?->name }} {{ $s?->section?->name }} · by {{ $r->submitter?->name }}</div>
                        </td>
                        <td>
                            @if($r->collection)
                                <a href="{{ route('admin.fees.show', $r->collection->fee_structure_id) }}" class="text-decoration-none">{{ $r->collection->feeStructure?->name }}</a>
                                <div class="tbl-sub-text">Due {{ $r->collection->due_date?->format('d M Y') }} · balance ₹{{ number_format($r->collection->balance(), 0) }}</div>
                            @endif
                        </td>
                        <td class="text-end fw-bold">₹{{ number_format((float) $r->amount, 0) }}</td>
                        <td>
                            <code class="user-select-all">{{ $r->utr }}</code>
                            @if($r->screenshot_path)
                                <a href="{{ route('admin.fees.upi.screenshot', $r) }}" target="_blank" class="ms-1 small"><i class="bi bi-image"></i> proof</a>
                            @endif
                        </td>
                        <td class="small">{{ $r->created_at->format('d M, h:i A') }}</td>
                        <td>
                            @if($r->status === 'pending')
                                <span class="badge bg-warning bg-opacity-10 text-warning-emphasis">Waiting</span>
                            @elseif($r->status === 'approved')
                                <span class="badge bg-success bg-opacity-10 text-success">Approved</span>
                                <div class="tbl-sub-text">{{ $r->reviewer?->name }}</div>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Not received</span>
                                <div class="tbl-sub-text">{{ $r->review_note }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if($r->status === 'pending')
                                <form method="POST" action="{{ route('admin.fees.upi.approve', $r) }}" class="d-inline" onsubmit="return confirm('Did you find ₹{{ number_format((float) $r->amount, 0) }} with UTR {{ $r->utr }} in your account?')">
                                    @csrf
                                    <button class="btn btn-sm btn-success"><i class="bi bi-check2 me-1"></i>Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.fees.upi.reject', $r) }}" class="d-inline" onsubmit="const n = prompt('Reason (shown to the parent):', 'Payment not found in the school account.'); if (n === null) return false; this.review_note.value = n;">
                                    @csrf
                                    <input type="hidden" name="review_note">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-3 pb-3">{{ $requests->links() }}</div>
    @endif
</div>
@endsection
