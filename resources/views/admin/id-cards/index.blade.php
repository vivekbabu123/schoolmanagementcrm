@extends('layouts.app')
@section('title', 'ID Cards & Certificates')
@section('page_title', 'ID Cards & Certificates')

@section('content')
<div class="mod-page-header">
    <h1 class="mod-page-title">ID Cards & Certificates</h1>
    <p class="mod-page-subtitle">Pick a class (or staff), add photos, then print 9 cards per A4 sheet. Certificates print on your school letterhead.</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mod-alert mod-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i>{{ $errors->first() }}</div>
@endif

<div class="mod-card mb-4">
    <form method="GET" class="row g-2 align-items-end p-3">
        <div class="col-sm-4">
            <label class="form-label small mb-1">Class</label>
            <select name="class" class="form-select" id="idClass">
                <option value="">— Choose class —</option>
                @foreach($classes as $c)
                    <option value="{{ $c->id }}" @selected((int) request('class') === $c->id)
                            data-sections='@json($c->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name]))'>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-3">
            <label class="form-label small mb-1">Section</label>
            <select name="section" class="form-select" id="idSection" data-current="{{ request('section') }}"><option value="">All sections</option></select>
        </div>
        <div class="col-sm-5 d-flex gap-2 flex-wrap">
            <button class="mod-btn-primary"><i class="bi bi-search me-1"></i>Show students</button>
            <a href="{{ route('admin.id-cards.index', ['staff' => 1]) }}" class="btn btn-outline-primary rounded-3"><i class="bi bi-person-badge me-1"></i>Staff cards</a>
        </div>
    </form>
</div>

@if($title)
<div class="mod-card">
    <div class="mod-card-head d-flex flex-wrap gap-2 align-items-center">
        <span class="mod-card-head-title"><i class="bi bi-person-vcard text-primary"></i> {{ $title }} ({{ $people->count() }})</span>
        @if($people->isNotEmpty())
            @php $withPhoto = $people->whereNotNull('photo')->count(); @endphp
            <span class="small text-muted">{{ $withPhoto }}/{{ $people->count() }} with photo</span>
            <a href="{{ route('admin.id-cards.print', request()->only('class', 'section', 'staff')) }}" target="_blank" class="btn btn-sm btn-primary ms-auto">
                <i class="bi bi-printer me-1"></i>Print ID cards
            </a>
        @endif
    </div>
    @if($people->isEmpty())
        <div class="empty-state-box"><p class="empty-state-text">Nobody here yet.</p></div>
    @else
        <div class="table-responsive p-3">
            <table class="table table-modern mb-0 align-middle">
                <thead><tr><th style="width:64px">Photo</th><th>Name</th><th>{{ request('staff') ? 'Role' : 'Roll / Adm. no' }}</th><th>Mobile</th><th class="text-end">{{ request('staff') ? '' : 'Certificates' }}</th></tr></thead>
                <tbody>
                @foreach($people as $p)
                    <tr>
                        <td>
                            <form method="POST" action="{{ route('admin.id-cards.photo', $p) }}" enctype="multipart/form-data" class="idc-photo-form">
                                @csrf
                                <label class="idc-photo" title="Click to {{ $p->photo ? 'change' : 'add' }} photo">
                                    @if($p->photo)
                                        <img src="{{ route('user.photo', ['user' => $p, 'v' => substr(md5($p->photo), 0, 6)]) }}" alt="">
                                    @else
                                        <i class="bi bi-camera"></i>
                                    @endif
                                    <input type="file" name="photo" accept="image/*" hidden onchange="this.form.submit()">
                                </label>
                            </form>
                        </td>
                        <td class="fw-semibold">{{ $p->name }}<div class="tbl-sub-text">{{ $p->username }}</div></td>
                        <td>
                            @if(request('staff'))
                                {{ $p->role === \App\Enums\Role::Teacher ? 'Teacher'.($p->subject ? ' · '.$p->subject : '') : ($p->designation ?: 'Staff') }}
                            @else
                                {{ $p->roll_no ?: '—' }} <span class="tbl-sub-text">/ {{ $p->admission_no ?: '—' }}</span>
                            @endif
                        </td>
                        <td>{{ $p->phone ?: $p->guardian?->phone ?: '—' }}</td>
                        <td class="text-end text-nowrap">
                            @unless(request('staff'))
                                @foreach(\App\Http\Controllers\Admin\IdCardController::CERTIFICATES as $key => $label)
                                    <a href="{{ route('admin.certificates.show', [$p, 'type' => $key]) }}" target="_blank" class="btn btn-sm btn-light border" title="{{ $label }}">
                                        {{ ['bonafide' => 'Bonafide', 'character' => 'Character', 'transfer' => 'TC'][$key] }}
                                    </a>
                                @endforeach
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endif

@push('scripts')
<script>
(function () {
    const cls = document.getElementById('idClass'), sec = document.getElementById('idSection');
    function fill() {
        const opt = cls.selectedOptions[0];
        const list = opt && opt.dataset.sections ? JSON.parse(opt.dataset.sections) : [];
        sec.innerHTML = '<option value="">All sections</option>' + list.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        sec.value = sec.dataset.current || '';
        sec.dataset.current = '';
    }
    cls.addEventListener('change', fill); fill();
})();
</script>
@endpush
@endsection
