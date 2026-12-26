{{-- "Submit today / tomorrow" reminder above the diary --}}
@if($dueSoon->isNotEmpty())
    <div class="hw-alert">
        <i class="bi bi-alarm"></i>
        <div>
            <div class="fw-semibold">{{ $dueSoon->count() }} {{ Str::plural('homework', $dueSoon->count()) }} to submit {{ $dueSoon->every(fn ($h) => $h->due_date->isToday()) ? 'today' : 'by tomorrow' }}</div>
            <div class="small">{{ $dueSoon->map(fn ($h) => $h->subject.' ('.($h->due_date->isToday() ? 'today' : 'tomorrow').')')->implode(', ') }}</div>
        </div>
    </div>
@endif
