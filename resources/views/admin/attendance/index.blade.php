@extends('layouts.app')
@section('title', 'Attendance')
@section('page_title', 'Attendance')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
    </div>
    <h1 class="mod-page-title">Mark Attendance</h1>
    <p class="mod-page-subtitle">Select a class, section, and date to record attendance.</p>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success">
        <i class="bi bi-check-circle-fill"></i>{{ session('success') }}
    </div>
@endif

@if($classes->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue"><i class="bi bi-collection fs-4"></i></div>
            <p class="empty-state-text">No classes found. Create classes first, then come back to mark attendance.</p>
            <a href="{{ route('admin.classes.index') }}" class="btn-add-new">Go to Classes</a>
        </div>
    </div>
@else

{{-- Selection Form --}}
<div class="att-select-bar">
    <div class="att-select-title">
        <i class="bi bi-funnel me-2 text-primary"></i>Select Class & Date
    </div>
    <form action="{{ route('admin.attendance.mark') }}" method="GET">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="mod-form-label">Class <span class="text-danger">*</span></label>
                <select name="edu_class_id" id="classSelect" class="mod-form-select" required>
                    <option value="">— Select Class —</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" data-sections="{{ $cls->sections->pluck('name','id')->toJson() }}">
                            {{ $cls->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="mod-form-label">Section (optional)</label>
                <select name="section_id" id="sectionSelect" class="mod-form-select">
                    <option value="">All Sections</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="mod-form-label">Date <span class="text-danger">*</span></label>
                <input type="date" name="date" class="mod-form-input"
                       value="{{ $today }}" max="{{ $today }}" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-arrow-right me-1"></i>Load
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Quick nav to history --}}
<div class="d-flex gap-2">
    <a href="{{ route('admin.attendance.history') }}" class="btn btn-outline-secondary btn-sm rounded-3">
        <i class="bi bi-calendar3 me-1"></i>View History
    </a>
</div>
@endif

{{-- Module overview cards --}}
<div class="row g-3 mt-3">
    <div class="col-md-4">
        <div class="mod-summary-card">
            <div class="mod-summary-icon mod-summary-icon-blue"><i class="bi bi-collection"></i></div>
            <div>
                <div class="mod-summary-val">{{ $classes->count() }}</div>
                <div class="mod-summary-lbl">Classes Available</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mod-summary-card">
            <div class="mod-summary-icon mod-summary-icon-green"><i class="bi bi-calendar-check"></i></div>
            <div>
                <div class="mod-summary-val">{{ \App\Models\Attendance::whereHas('eduClass', fn($q) => $q->where('institute_id', auth()->user()->institute->id))->whereDate('date', today())->where('status','present')->count() }}</div>
                <div class="mod-summary-lbl">Present Today</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mod-summary-card">
            <div class="mod-summary-icon mod-summary-icon-red"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="mod-summary-val">{{ \App\Models\Attendance::whereHas('eduClass', fn($q) => $q->where('institute_id', auth()->user()->institute->id))->whereDate('date', today())->where('status','absent')->count() }}</div>
                <div class="mod-summary-lbl">Absent Today</div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function(){
    const classSelect   = document.getElementById('classSelect');
    const sectionSelect = document.getElementById('sectionSelect');

    classSelect.addEventListener('change', function(){
        sectionSelect.innerHTML = '<option value="">All Sections</option>';
        const opt = this.options[this.selectedIndex];
        const sections = JSON.parse(opt.dataset.sections || '{}');
        Object.entries(sections).forEach(([id, name]) => {
            const o = document.createElement('option');
            o.value = id; o.textContent = name;
            sectionSelect.appendChild(o);
        });
    });
})();
</script>
@endpush
