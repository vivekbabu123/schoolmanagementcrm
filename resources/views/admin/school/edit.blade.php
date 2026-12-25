@extends('layouts.app')

@section('title', 'School Profile')
@section('page_title', 'School Profile')

@section('content')
@php
    $v = fn ($f) => old($f, $institute->{$f});
    $err = fn ($f) => $errors->has($f) ? 'is-invalid' : '';
    $states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Delhi','Goa','Gujarat','Haryana','Himachal Pradesh','Jammu & Kashmir','Jharkhand','Karnataka','Kerala','Ladakh','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Puducherry','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Chandigarh','Andaman & Nicobar','Dadra & Nagar Haveli and Daman & Diu','Lakshadweep'];
@endphp

    <div class="people-head">
        <div class="d-flex align-items-center gap-3">
            <div class="people-head-icon tone-indigo"><i class="bi bi-building-gear"></i></div>
            <div>
                <h1 class="dash-title mb-0">School Profile</h1>
                <p class="dash-subtitle mb-0">Your school's details, logo and bank account - printed on fee receipts and shown to parents.</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 rounded-3 mb-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>Please fix the highlighted fields.
            <ul class="mb-0 mt-1 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.school.update') }}" enctype="multipart/form-data" id="schoolForm">
        @csrf @method('PUT')
        <div class="row g-4">
            <div class="col-xl-8">

                {{-- Identity --}}
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="school-sec-title"><span>1</span>School identity</div>
                        <div class="d-flex flex-wrap gap-4 align-items-start">
                            <div class="school-logo-box">
                                <label for="logoInput" class="school-logo-drop" id="logoDrop" title="Upload logo">
                                    <img id="logoImg" src="{{ $institute->logoUrl() }}" alt="" class="{{ $institute->logo ? '' : 'd-none' }}">
                                    <span id="logoEmpty" class="{{ $institute->logo ? 'd-none' : '' }}">
                                        <i class="bi bi-image"></i><small>Upload logo</small>
                                    </span>
                                </label>
                                <input type="file" name="logo" id="logoInput" accept="image/png,image/jpeg,image/webp" class="d-none">
                                <input type="hidden" name="remove_logo" id="removeLogo" value="0">
                                <div class="text-center mt-2">
                                    <a href="#" class="small {{ $institute->logo ? '' : 'd-none' }}" id="logoRemoveLink">Remove</a>
                                </div>
                                <div class="form-text text-center">PNG/JPG, square,<br>up to 1 MB</div>
                            </div>
                            <div class="flex-grow-1" style="min-width:260px">
                                <div class="mb-3">
                                    <label class="form-label fw-medium" for="fSchoolName">School name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="fSchoolName" class="form-control {{ $err('name') }}" value="{{ $v('name') }}" required data-preview="name">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-medium" for="fTagline">Motto / tagline</label>
                                    <input type="text" name="tagline" id="fTagline" maxlength="150" class="form-control {{ $err('tagline') }}" value="{{ $v('tagline') }}"
                                           placeholder="e.g. Vidya Dadati Vinayam" data-preview="tagline">
                                </div>
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium" for="fCode">School code</label>
                                        <input type="text" name="receipt_prefix" id="fCode" maxlength="6" class="form-control text-uppercase {{ $err('receipt_prefix') }}"
                                               value="{{ $v('receipt_prefix') ?: $institute->receiptPrefix() }}">
                                        <div class="form-text">Starts Login IDs and receipt numbers, e.g. {{ $institute->receiptPrefix() }}-1001.</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium" for="fYear">Established in</label>
                                        <input type="number" name="established_year" id="fYear" min="1800" max="{{ now()->year }}" class="form-control {{ $err('established_year') }}"
                                               value="{{ $v('established_year') }}" placeholder="e.g. 1998">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Contact & address --}}
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="school-sec-title"><span>2</span>Contact &amp; address</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fPhone">Phone</label>
                                <input type="tel" name="phone" id="fPhone" class="form-control {{ $err('phone') }}" value="{{ $v('phone') }}" data-preview="phone">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fAlt">Other phone</label>
                                <input type="tel" name="alt_phone" id="fAlt" class="form-control {{ $err('alt_phone') }}" value="{{ $v('alt_phone') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fEmail">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="fEmail" class="form-control {{ $err('email') }}" value="{{ $v('email') }}" required data-preview="email">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium" for="fAddr">Address</label>
                                <input type="text" name="address" id="fAddr" maxlength="500" class="form-control {{ $err('address') }}" value="{{ $v('address') }}"
                                       placeholder="Building, street, area" data-preview="address">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fCity">City / town</label>
                                <input type="text" name="city" id="fCity" class="form-control {{ $err('city') }}" value="{{ $v('city') }}" data-preview="city">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-medium" for="fState">State</label>
                                <select name="state" id="fState" class="form-select {{ $err('state') }}" data-preview="state">
                                    <option value="">Select state</option>
                                    @foreach($states as $st)<option @selected($v('state') === $st)>{{ $st }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-medium" for="fPin">PIN code</label>
                                <input type="text" name="pincode" id="fPin" inputmode="numeric" maxlength="6" class="form-control {{ $err('pincode') }}" value="{{ $v('pincode') }}" data-preview="pincode">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium" for="fWeb">Website</label>
                                <input type="url" name="website" id="fWeb" class="form-control {{ $err('website') }}" value="{{ $v('website') }}" placeholder="https://">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Affiliation --}}
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="school-sec-title"><span>3</span>Affiliation &amp; principal</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fBoard">Board</label>
                                <input type="text" name="board" id="fBoard" list="boardList" class="form-control {{ $err('board') }}" value="{{ $v('board') }}" placeholder="e.g. CBSE" data-preview="board">
                                <datalist id="boardList">@foreach(\App\Http\Controllers\Admin\SchoolProfileController::BOARDS as $b)<option value="{{ $b }}">@endforeach</datalist>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fAff">Affiliation no.</label>
                                <input type="text" name="affiliation_no" id="fAff" class="form-control {{ $err('affiliation_no') }}" value="{{ $v('affiliation_no') }}" data-preview="affiliation_no">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fUdise">UDISE code</label>
                                <input type="text" name="udise_code" id="fUdise" inputmode="numeric" maxlength="11" class="form-control {{ $err('udise_code') }}" value="{{ $v('udise_code') }}" placeholder="11 digits">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="fPrincipal">Principal's name</label>
                                <input type="text" name="principal_name" id="fPrincipal" class="form-control {{ $err('principal_name') }}" value="{{ $v('principal_name') }}">
                                <div class="form-text">Printed under the signature line on receipts and report cards.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bank --}}
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="school-sec-title"><span>4</span>Bank &amp; UPI for fees</div>
                        <p class="text-muted small mb-3">Printed at the bottom of fee receipts so parents know where to pay. Leave blank to hide.</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="fBank">Bank name</label>
                                <input type="text" name="bank_name" id="fBank" class="form-control {{ $err('bank_name') }}" value="{{ $v('bank_name') }}" placeholder="e.g. State Bank of India" data-preview="bank_name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="fHolder">Account holder name</label>
                                <input type="text" name="bank_account_name" id="fHolder" class="form-control {{ $err('bank_account_name') }}" value="{{ $v('bank_account_name') }}" placeholder="As in the passbook">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-medium" for="fAcc">Account number</label>
                                <input type="text" name="bank_account_no" id="fAcc" inputmode="numeric" maxlength="18" class="form-control font-monospace {{ $err('bank_account_no') }}" value="{{ $v('bank_account_no') }}" data-preview="bank_account_no">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-medium" for="fIfsc">IFSC</label>
                                <input type="text" name="bank_ifsc" id="fIfsc" maxlength="11" class="form-control font-monospace text-uppercase {{ $err('bank_ifsc') }}" value="{{ $v('bank_ifsc') }}" placeholder="SBIN0001234" data-preview="bank_ifsc">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="fBranch">Branch</label>
                                <input type="text" name="bank_branch" id="fBranch" class="form-control {{ $err('bank_branch') }}" value="{{ $v('bank_branch') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="fUpi">UPI ID</label>
                                <input type="text" name="upi_id" id="fUpi" class="form-control {{ $err('upi_id') }}" value="{{ $v('upi_id') }}" placeholder="e.g. school@okaxis" data-preview="upi_id">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="fGst">GSTIN <span class="text-muted fw-normal">(if any)</span></label>
                                <input type="text" name="gstin" id="fGst" maxlength="15" class="form-control font-monospace text-uppercase {{ $err('gstin') }}" value="{{ $v('gstin') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Live preview --}}
            <div class="col-xl-4">
                <div class="school-preview-wrap">
                    <div class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing:.06em">Receipt preview</div>
                    <div class="school-preview">
                        <div class="sp-head">
                            <img id="pvLogo" src="{{ $institute->logoUrl() }}" alt="" class="{{ $institute->logo ? '' : 'd-none' }}">
                            <div>
                                <div class="sp-name" id="pv-name">{{ $institute->name }}</div>
                                <div class="sp-tag" id="pv-tagline">{{ $institute->tagline }}</div>
                                <div class="sp-line" id="pv-addressline">{{ $institute->fullAddress() }}</div>
                                <div class="sp-line" id="pv-contact"></div>
                                <div class="sp-line" id="pv-aff"></div>
                            </div>
                        </div>
                        <div class="sp-title">FEE RECEIPT</div>
                        <div class="sp-fake"><span></span><span></span><span></span></div>
                        <div class="sp-bank" id="pv-bank"></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3 py-2 fw-semibold">
                        <i class="bi bi-check-lg me-1"></i>Save school profile
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('schoolForm');
    const val = n => (form.elements[n]?.value || '').trim();
    const set = (id, text) => { const el = document.getElementById(id); el.textContent = text; el.classList.toggle('d-none', !text); };

    function render() {
        set('pv-name', val('name') || 'Your School Name');
        set('pv-tagline', val('tagline'));
        const place = [val('city'), val('state')].filter(Boolean).join(', ');
        set('pv-addressline', [val('address'), place].filter(Boolean).join(', ') + (val('pincode') ? ' - ' + val('pincode') : ''));
        set('pv-contact', [val('phone') && 'Ph: ' + val('phone'), val('email')].filter(Boolean).join('  ·  '));
        set('pv-aff', [val('board') && val('board') + (val('affiliation_no') ? ' Affiliation No. ' + val('affiliation_no') : ''), ].filter(Boolean).join(''));
        const bank = [
            val('bank_name') && val('bank_name'),
            val('bank_account_no') && 'A/c ' + val('bank_account_no'),
            val('bank_ifsc') && 'IFSC ' + val('bank_ifsc').toUpperCase(),
            val('upi_id') && 'UPI ' + val('upi_id'),
        ].filter(Boolean).join('  ·  ');
        set('pv-bank', bank ? 'Pay to: ' + bank : '');
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    render();

    // Logo: preview the picked file, or remove the current one.
    const input = document.getElementById('logoInput'), img = document.getElementById('logoImg'),
          pv = document.getElementById('pvLogo'), empty = document.getElementById('logoEmpty'),
          remove = document.getElementById('logoRemoveLink'), removeFlag = document.getElementById('removeLogo');
    function show(src) {
        [img, pv].forEach(i => { i.src = src || ''; i.classList.toggle('d-none', !src); });
        empty.classList.toggle('d-none', !!src);
        remove.classList.toggle('d-none', !src);
    }
    input.addEventListener('change', () => {
        const f = input.files[0];
        if (!f) return;
        if (f.size > 1024 * 1024) { alert('The logo must be 1 MB or smaller.'); input.value = ''; return; }
        removeFlag.value = '0';
        show(URL.createObjectURL(f));
    });
    remove.addEventListener('click', e => { e.preventDefault(); input.value = ''; removeFlag.value = '1'; show(''); });
})();
</script>
@endpush
