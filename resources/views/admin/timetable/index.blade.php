@extends('layouts.app')
@section('title', 'Timetable')
@section('page_title', 'Timetable')

@section('content')

<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Class Timetable</h1>
        <p class="page-header-sub">Create and manage weekly schedules per class</p>
    </div>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
@endif

@if($classes->isEmpty())
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-icon-blue"><i class="bi bi-calendar3 fs-4"></i></div>
            <p class="empty-state-text">No classes found. Create classes first.</p>
            <a href="{{ route('admin.classes.index') }}" class="btn-add-new">Go to Classes</a>
        </div>
    </div>
@else

{{-- Class / Section selector --}}
<div class="tbl-panel mb-4">
    <form method="GET" action="{{ route('admin.timetable.index') }}" class="tbl-toolbar flex-wrap gap-2">
        <div>
            <label class="filter-label">Class</label>
            <select name="class_id" class="tbl-filter-select" onchange="this.form.submit()">
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>
                        {{ $cls->name }}
                    </option>
                @endforeach
            </select>
        </div>
        @if($selectedClass && $selectedClass->sections->isNotEmpty())
        <div>
            <label class="filter-label">Section</label>
            <select name="section_id" class="tbl-filter-select" onchange="this.form.submit()">
                <option value="">All Sections</option>
                @foreach($selectedClass->sections as $sec)
                    <option value="{{ $sec->id }}" {{ $selectedSectionId == $sec->id ? 'selected' : '' }}>
                        {{ $sec->name }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="ms-auto d-flex gap-2 align-items-end">
            <button type="button" class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#addEntryPanel">
                <i class="bi bi-plus-lg me-1"></i> Add Period
            </button>
            <form method="POST" action="{{ route('admin.timetable.clear') }}"
                  onsubmit="return confirm('Clear entire timetable for this class?')">
                @csrf @method('DELETE')
                <input type="hidden" name="edu_class_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
                <button class="btn-export" style="color:#b91c1c;border-color:#fecaca;background:#fee2e2;">
                    <i class="bi bi-trash3 me-1"></i>Clear All
                </button>
            </form>
        </div>
    </form>
</div>

{{-- Timetable Grid --}}
<div class="timetable-wrap">
    <div class="timetable-scroll">
        <table class="timetable-table">
            <thead>
                <tr>
                    <th class="tt-period-head">Period</th>
                    @foreach(\App\Models\Timetable::days() as $day)
                        <th class="tt-day-head {{ $day === strtolower(now()->format('l')) ? 'tt-today' : '' }}">
                            {{ \App\Models\Timetable::dayLabel($day) }}
                            @if($day === strtolower(now()->format('l')))
                                <span class="tt-today-dot"></span>
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for($p = 1; $p <= $maxPeriods; $p++)
                <tr>
                    <td class="tt-period-num">
                        <span>P{{ $p }}</span>
                    </td>
                    @foreach(\App\Models\Timetable::days() as $day)
                        <td class="tt-cell {{ $day === strtolower(now()->format('l')) ? 'tt-today-col' : '' }}">
                            @if(isset($grid[$day][$p]))
                                @php $entry = $grid[$day][$p] @endphp
                                <div class="tt-entry" data-entry-id="{{ $entry->id }}">
                                    <div class="tt-subject">{{ $entry->subject }}</div>
                                    @if($entry->teacher)
                                        <div class="tt-teacher"><i class="bi bi-person me-1"></i>{{ $entry->teacher->name }}</div>
                                    @endif
                                    @if($entry->timeRange())
                                        <div class="tt-time"><i class="bi bi-clock me-1"></i>{{ $entry->timeRange() }}</div>
                                    @endif
                                    @if($entry->room)
                                        <div class="tt-room"><i class="bi bi-geo-alt me-1"></i>{{ $entry->room }}</div>
                                    @endif
                                    <form method="POST" action="{{ route('admin.timetable.destroy', $entry) }}"
                                          onsubmit="return confirm('Remove this period?')">
                                        @csrf @method('DELETE')
                                        <button class="tt-del-btn"><i class="bi bi-x"></i></button>
                                    </form>
                                </div>
                            @else
                                <button class="tt-empty-cell"
                                    onclick="openAddPanel('{{ $day }}', {{ $p }})"
                                    title="Add period">
                                    <i class="bi bi-plus"></i>
                                </button>
                            @endif
                        </td>
                    @endforeach
                </tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>

{{-- Add Entry Side Panel --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="addEntryPanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-calendar-plus me-2 text-army"></i>Add Period</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form method="POST" action="{{ route('admin.timetable.store') }}">
            @csrf
            <input type="hidden" name="edu_class_id" value="{{ $selectedClassId }}">
            <input type="hidden" name="section_id" value="{{ $selectedSectionId ?: '' }}">

            @if($errors->any())
                <div class="mod-alert mod-alert-danger mb-3">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <div class="mb-3">
                <label class="mod-form-label">Day <span class="text-danger">*</span></label>
                <select name="day_of_week" id="panelDay" class="mod-form-select" required>
                    @foreach(\App\Models\Timetable::days() as $day)
                        <option value="{{ $day }}">{{ \App\Models\Timetable::dayLabel($day) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Period Number <span class="text-danger">*</span></label>
                <select name="period_number" id="panelPeriod" class="mod-form-select" required>
                    @for($i = 1; $i <= $maxPeriods; $i++)
                        <option value="{{ $i }}">Period {{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="mod-form-input" placeholder="e.g. Mathematics" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Teacher</label>
                <select name="teacher_id" class="mod-form-select">
                    <option value="">— No Teacher —</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="mod-form-label">Start Time</label>
                    <input type="time" name="start_time" class="mod-form-input">
                </div>
                <div class="col-6">
                    <label class="mod-form-label">End Time</label>
                    <input type="time" name="end_time" class="mod-form-input">
                </div>
            </div>

            <div class="mb-4">
                <label class="mod-form-label">Room / Location</label>
                <input type="text" name="room" class="mod-form-input" placeholder="e.g. Room 101">
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-check-lg me-1"></i> Save Period
                </button>
            </div>
        </form>
    </div>
</div>

@endif

@endsection

@push('scripts')
<script>
function openAddPanel(day, period) {
    document.getElementById('panelDay').value = day;
    document.getElementById('panelPeriod').value = period;
    const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('addEntryPanel'));
    offcanvas.show();
}
</script>
@endpush
