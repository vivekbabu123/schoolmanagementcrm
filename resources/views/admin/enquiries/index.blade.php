@extends('layouts.app')
@section('title', 'Admission Enquiries')
@section('page_title', 'Admission Enquiries')

@section('content')
@php
    use App\Models\Enquiry;
    use App\Support\WhatsApp;
    $openCount = ($counts['new'] ?? 0) + ($counts['follow_up'] ?? 0) + ($counts['visited'] ?? 0);
    $formUrl = route('enquiry-form.show', $school);
@endphp

<div class="people-head">
    <div class="d-flex align-items-center gap-3">
        <div class="people-head-icon tone-violet"><i class="bi bi-person-lines-fill"></i></div>
        <div>
            <h1 class="dash-title mb-0">Admission Enquiries</h1>
            <p class="dash-subtitle mb-0">Every parent who asked about admission, and when to call them next.</p>
        </div>
    </div>
    <div class="people-head-actions">
        <button type="button" class="btn btn-light border" onclick="navigator.clipboard.writeText('{{ $formUrl }}'); this.innerHTML='<i class=&quot;bi bi-check2 me-1&quot;></i>Link copied'" title="{{ $formUrl }}">
            <i class="bi bi-link-45deg me-1"></i>Copy enquiry form link
        </button>
        <button type="button" class="btn btn-primary people-add-btn" data-enq-add data-bs-toggle="offcanvas" data-bs-target="#enquiryPanel">
            <i class="bi bi-plus-lg me-1"></i>New enquiry
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-3" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="enq-tabs mb-3">
    <a href="{{ route('admin.enquiries.index') }}" class="enq-tab {{ ! $status ? 'active' : '' }}"><i class="bi bi-inbox"></i>Open <b>{{ $openCount }}</b></a>
    <a href="{{ route('admin.enquiries.index', ['status' => 'due']) }}" class="enq-tab tone-rose {{ $status === 'due' ? 'active' : '' }}"><i class="bi bi-alarm"></i>Call today <b>{{ $due }}</b></a>
    @foreach(Enquiry::STATUSES as $key => [$label, $tone, $icon])
        <a href="{{ route('admin.enquiries.index', ['status' => $key]) }}" class="enq-tab tone-{{ $tone }} {{ $status === $key ? 'active' : '' }}"><i class="bi {{ $icon }}"></i>{{ $label }} <b>{{ $counts[$key] ?? 0 }}</b></a>
    @endforeach
    <form method="GET" class="ms-auto">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name or mobile" style="min-width: 200px">
    </form>
</div>

<div class="mod-card">
    @if($enquiries->isEmpty())
        <div class="empty-state-box">
            <div class="empty-state-icon"><i class="bi bi-person-lines-fill"></i></div>
            <p class="empty-state-text">No enquiries here. Add walk-ins and calls with "New enquiry", or share the form link on WhatsApp / Facebook.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-modern mb-0 align-middle">
                <thead><tr><th>Student / parent</th><th>Class</th><th>Status</th><th>Next call</th><th>Last note</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @foreach($enquiries as $e)
                    @php
                        $last = \Illuminate\Support\Str::of((string) $e->notes)->before("\n");
                        $edit = $e->only(['id', 'student_name', 'parent_name', 'phone', 'email', 'class_wanted', 'source', 'status']) + [
                            'next_follow_up' => $e->next_follow_up?->toDateString(), 'notes' => $e->notes,
                            'action' => route('admin.enquiries.update', $e),
                        ];
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $e->student_name }}</div>
                            <div class="tbl-sub-text">{{ $e->parent_name ?: '—' }} · {{ $e->phone }} · {{ $e->sourceLabel() }}</div>
                        </td>
                        <td>{{ $e->class_wanted ?: '—' }}</td>
                        <td><span class="enq-status tone-{{ $e->statusTone() }}">{{ $e->statusLabel() }}</span>
                            @if($e->admitted)<div class="tbl-sub-text">{{ $e->admitted->username }}</div>@endif
                        </td>
                        <td class="text-nowrap">
                            @if($e->next_follow_up)
                                <span class="{{ $e->followUpDue() ? 'text-danger fw-semibold' : '' }}">
                                    {{ $e->next_follow_up->isToday() ? 'Today' : ($e->next_follow_up->isTomorrow() ? 'Tomorrow' : $e->next_follow_up->format('d M')) }}
                                </span>
                                @if($e->next_follow_up->isPast() && ! $e->next_follow_up->isToday())<div class="tbl-sub-text text-danger">{{ $e->next_follow_up->diffForHumans() }}</div>@endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="small text-muted" style="max-width: 260px">{{ \Illuminate\Support\Str::limit((string) $last, 90) ?: '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="tel:{{ $e->phone }}" class="btn btn-sm btn-light border" title="Call"><i class="bi bi-telephone"></i></a>
                            @if($wa = WhatsApp::hello($e->phone, $e->parent_name ?: $e->student_name, $school))
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-success" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                            @endif
                            <button type="button" class="btn btn-sm btn-light border" data-enq-edit="{{ json_encode($edit) }}" data-bs-toggle="offcanvas" data-bs-target="#enquiryPanel" title="Update / add note"><i class="bi bi-pencil"></i></button>
                            @if($e->isOpen())
                                <a href="{{ route('admin.users.index', ['role' => 'student', 'add' => 1, 'enquiry' => $e->id, 'name' => $e->student_name, 'father_name' => $e->parent_name, 'parent_phone' => $e->phone]) }}" class="btn btn-sm btn-primary" title="Admit as student"><i class="bi bi-person-check me-1"></i>Admit</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-3 py-2">{{ $enquiries->links() }}</div>
    @endif
</div>

{{-- Add / edit drawer --}}
<div class="offcanvas offcanvas-end people-drawer" tabindex="-1" id="enquiryPanel">
    <form method="POST" action="{{ route('admin.enquiries.store') }}" data-store-action="{{ route('admin.enquiries.store') }}" id="enquiryForm" class="d-flex flex-column h-100">
        @csrf
        <input type="hidden" name="_method" value="POST" id="enqMethod">
        <div class="people-drawer-head d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0 fw-bold" id="enqTitle">New enquiry</h5>
                <small class="text-muted">Set a follow-up date and it shows up in "Call today".</small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="people-drawer-body">
            @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-medium">Student name <span class="text-danger">*</span></label>
                    <input type="text" name="student_name" class="form-control" required maxlength="100" value="{{ old('student_name') }}">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Parent name</label>
                    <input type="text" name="parent_name" class="form-control" maxlength="100" value="{{ old('parent_name') }}">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Mobile <span class="text-danger">*</span></label>
                    <input type="tel" name="phone" class="form-control" required maxlength="20" value="{{ old('phone') }}" placeholder="98765 43210">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Class wanted</label>
                    <input type="text" name="class_wanted" class="form-control" list="enqClasses" maxlength="40" value="{{ old('class_wanted') }}">
                    <datalist id="enqClasses">@foreach($classes as $c)<option value="{{ $c }}">@endforeach</datalist>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Came from</label>
                    <select name="source" class="form-select">
                        @foreach(Enquiry::SOURCES as $k => $l)<option value="{{ $k }}" @selected(old('source', 'walk_in') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Status</label>
                    <select name="status" class="form-select">
                        @foreach(Enquiry::STATUSES as $k => [$l])<option value="{{ $k }}" @selected(old('status', 'new') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Next follow-up</label>
                    <input type="date" name="next_follow_up" class="form-control" value="{{ old('next_follow_up', today()->addDays(2)->toDateString()) }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-medium">Email</label>
                    <input type="email" name="email" class="form-control" maxlength="150" value="{{ old('email') }}" placeholder="Optional">
                </div>
                <div class="col-12">
                    <label class="form-label fw-medium">Add note</label>
                    <textarea name="note" rows="2" maxlength="300" class="form-control" placeholder="e.g. Asked about fees and transport, will visit on Saturday">{{ old('note') }}</textarea>
                </div>
                <div class="col-12 d-none" id="enqHistoryWrap">
                    <label class="form-label fw-medium">History</label>
                    <pre class="enq-history" id="enqHistory"></pre>
                </div>
            </div>
        </div>
        <div class="people-drawer-foot d-flex gap-2">
            <button type="button" class="btn btn-outline-danger d-none" id="enqDelete" title="Delete"><i class="bi bi-trash"></i></button>
            <button type="button" class="btn btn-light border" data-bs-dismiss="offcanvas">Cancel</button>
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-check-lg me-1"></i><span id="enqSubmit">Save enquiry</span></button>
        </div>
    </form>
    <form method="POST" id="enqDeleteForm" class="d-none">@csrf @method('DELETE')</form>
</div>

@push('scripts')
<script>
(function () {
    const form = document.getElementById('enquiryForm'), method = document.getElementById('enqMethod');
    const del = document.getElementById('enqDelete'), delForm = document.getElementById('enqDeleteForm');
    const hist = document.getElementById('enqHistory'), histWrap = document.getElementById('enqHistoryWrap');
    function set(name, v) { const el = form.elements[name]; if (el) el.value = v ?? ''; }
    document.querySelectorAll('[data-enq-add]').forEach(b => b.addEventListener('click', () => {
        form.reset(); form.action = form.dataset.storeAction; method.value = 'POST';
        document.getElementById('enqTitle').textContent = 'New enquiry';
        document.getElementById('enqSubmit').textContent = 'Save enquiry';
        del.classList.add('d-none'); histWrap.classList.add('d-none');
    }));
    document.querySelectorAll('[data-enq-edit]').forEach(b => b.addEventListener('click', () => {
        const d = JSON.parse(b.dataset.enqEdit);
        form.action = d.action; method.value = 'PUT';
        ['student_name', 'parent_name', 'phone', 'email', 'class_wanted', 'source', 'status', 'next_follow_up'].forEach(k => set(k, d[k]));
        set('note', '');
        document.getElementById('enqTitle').textContent = d.student_name;
        document.getElementById('enqSubmit').textContent = 'Save changes';
        del.classList.remove('d-none'); delForm.action = d.action;
        hist.textContent = d.notes || ''; histWrap.classList.toggle('d-none', !d.notes);
    }));
    del.addEventListener('click', () => { if (confirm('Delete this enquiry?')) delForm.submit(); });
    @if($errors->any())
        document.addEventListener('DOMContentLoaded', () => bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('enquiryPanel')).show());
    @endif
})();
</script>
@endpush
@endsection
