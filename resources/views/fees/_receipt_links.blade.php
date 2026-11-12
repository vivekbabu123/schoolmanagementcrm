{{-- One link per installment, opening its printable receipt. Expects $payments. --}}
@forelse($payments as $p)
    <a href="{{ route('fee-receipts.show', $p) }}" target="_blank" class="receipt-chip text-decoration-none mb-1"
       @if($p->isCancelled()) style="text-decoration: line-through !important; opacity: .6" @endif
       title="₹{{ number_format((float) $p->amount, 0) }} on {{ $p->paid_on->format('d M Y') }}{{ $p->isCancelled() ? ' — CANCELLED' : '' }}">
        <i class="bi bi-printer"></i>{{ $p->receipt_number }}
    </a>
@empty
    <span class="tbl-sub-text">—</span>
@endforelse
