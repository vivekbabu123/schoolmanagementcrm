{{-- "Pay by UPI" for one bill (student / parent fee pages). Expects $fee. --}}
@php
    $school  = auth()->user()->institute;
    $pending = \App\Models\FeePaymentRequest::where('fee_collection_id', $fee->id)->latest()->first();
@endphp
@if($pending && $pending->status === 'pending')
    <div class="small text-warning-emphasis mt-1"><i class="bi bi-hourglass-split me-1"></i>UPI ₹{{ number_format((float) $pending->amount, 0) }} sent - school is verifying</div>
@elseif($school?->upi_id && $fee->balance() > 0 && in_array($fee->status, ['pending', 'partial'], true))
    <button type="button" class="btn btn-sm btn-primary mt-1 upi-pay-btn"
            data-bill="{{ $fee->id }}" data-amount="{{ round($fee->balance(), 2) }}"
            data-label="{{ ($fee->feeStructure?->name ?? 'Fee').' - '.$fee->due_date?->format('M Y') }}"
            data-link="{{ \App\Support\Upi::link($school, round($fee->balance(), 2), ($fee->feeStructure?->name ?? 'Fee').' '.$fee->due_date?->format('M Y').' '.($fee->student?->admission_no ?? '')) }}">
        <i class="bi bi-qr-code me-1"></i>Pay ₹{{ number_format($fee->balance(), 0) }} by UPI
    </button>
    @if($pending && $pending->status === 'rejected')
        <div class="small text-danger mt-1"><i class="bi bi-x-circle me-1"></i>Last UPI payment not found: {{ $pending->review_note }}</div>
    @endif
@endif
