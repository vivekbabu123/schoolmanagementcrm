{{-- QR + "I have paid" form, shared by the student and parent fee pages. $action = submit URL --}}
@php $school = auth()->user()->institute; @endphp
@if($errors->any())
    <div class="mod-alert mod-alert-danger mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}</div>
@endif
@if($school?->upi_id)
<div class="modal fade" id="upiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="modal-content border-0 rounded-4">
            @csrf
            <input type="hidden" name="fee_collection_id" id="upiBill" value="{{ old('fee_collection_id') }}">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Pay by UPI</h5>
                    <small class="text-muted" id="upiLabel"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <div class="d-inline-block p-2 bg-white rounded-3 border" id="upiQr" style="min-width: 196px; min-height: 196px"></div>
                    <div class="fw-bold fs-4 mt-2">₹<span id="upiAmountText"></span></div>
                    <div class="small text-muted">Scan with GPay, PhonePe, Paytm or any UPI app</div>
                    <div class="small mt-1">UPI ID: <b class="user-select-all">{{ $school->upi_id }}</b> &middot; {{ $school->bank_account_name ?: $school->name }}</div>
                    <a href="#" id="upiOpenApp" class="btn btn-primary btn-sm mt-2 d-md-none"><i class="bi bi-phone me-1"></i>Open UPI app</a>
                </div>
                <div class="border-top pt-3">
                    <div class="fw-semibold mb-2">After paying, tell the school:</div>
                    <div class="row g-2">
                        <div class="col-5">
                            <label class="form-label small mb-1">Amount paid (₹)</label>
                            <input type="number" step="0.01" min="1" name="amount" id="upiAmount" class="form-control" value="{{ old('amount') }}" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label small mb-1">UTR / UPI reference no.</label>
                            <input type="text" name="utr" class="form-control" value="{{ old('utr') }}" placeholder="12-digit number" required maxlength="22" autocomplete="off">
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Payment screenshot <span class="text-muted">(optional)</span></label>
                            <input type="file" name="screenshot" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>
                    <div class="form-text">Find the UTR in your UPI app under the payment details. The school checks it and your receipt appears here.</div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>I have paid</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    const modal = document.getElementById('upiModal');
    const box = document.getElementById('upiQr');
    function open(btn) {
        document.getElementById('upiBill').value = btn.dataset.bill;
        document.getElementById('upiAmount').value = btn.dataset.amount;
        document.getElementById('upiAmountText').textContent = Number(btn.dataset.amount).toLocaleString('en-IN');
        document.getElementById('upiLabel').textContent = btn.dataset.label;
        document.getElementById('upiOpenApp').href = btn.dataset.link;
        box.innerHTML = '';
        if (window.QRCode) new QRCode(box, { text: btn.dataset.link, width: 180, height: 180, correctLevel: QRCode.CorrectLevel.M });
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    document.querySelectorAll('.upi-pay-btn').forEach(b => b.addEventListener('click', () => open(b)));
    @if($errors->any() && old('fee_collection_id'))
        const again = document.querySelector('.upi-pay-btn[data-bill="{{ (int) old('fee_collection_id') }}"]');
        if (again) document.addEventListener('DOMContentLoaded', () => open(again));
    @endif
})();
</script>
@endpush
@endif
