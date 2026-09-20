@extends('layouts.app')
@section('title', 'Attendance History')
@section('page_title', 'Attendance History')

@section('content')

<div class="mod-page-header">
    <div class="mod-badge-row">
        <span class="{{ $institute->typeBadgeClass() }}">
            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
        </span>
    </div>
    <h1 class="mod-page-title">Attendance History</h1>
    <p class="mod-page-subtitle">View monthly attendance records by class and section.</p>
</div>

{{-- Filter Form --}}
<div class="att-select-bar mb-4">
    <form action="{{ route('admin.attendance.history') }}" method="GET">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="mod-form-label">Class</label>
                <select name="edu_class_id" id="classSelect" class="mod-form-select">
                    <option value="">— Select Class —</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $classId == $cls->id ? 'selected' : '' }}
                                data-sections="{{ $cls->sections->pluck('name','id')->toJson() }}">
                            {{ $cls->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="mod-form-label">Section</label>
                <select name="section_id" id="sectionSelect" class="mod-form-select">
                    <option value="">All Sections</option>
                    @if($classId)
                        @foreach($classes->firstWhere('id', $classId)?->sections ?? [] as $sec)
                            <option value="{{ $sec->id }}" {{ $sectionId == $sec->id ? 'selected' : '' }}>
                                {{ $sec->name }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div class="col-md-3">
                <label class="mod-form-label">Month</label>
                <input type="month" name="month" class="mod-form-input" value="{{ $month }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-search me-1"></i>View
                </button>
            </div>
        </div>
    </form>
</div>

@if($records->isNotEmpty())
<div class="mod-card">
    <div class="mod-card-head">
        <span class="mod-card-head-title">
            <i class="bi bi-calendar3 text-primary"></i> {{ \Carbon\Carbon::parse($month)->format('F Y') }}
        </span>
        <a href="{{ route('admin.attendance.index') }}" class="btn btn-sm btn-outline-secondary rounded-3">
            <i class="bi bi-plus me-1"></i>Mark Today
        </a>
    </div>
    <div class="table-responsive p-3">
        <table class="table table-modern mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    @foreach(collect(range(1, cal_days_in_month(CAL_GREGORIAN, explode('-',$month)[1], explode('-',$month)[0]))) as $d)
                        <th class="text-center px-1">{{ $d }}</th>
                    @endforeach
                    <th class="text-center">P</th>
                    <th class="text-center">A</th>
                    <th class="text-center">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $studentId => $attList)
                @php
                    $studentName = $attList->first()->student->name ?? '—';
                    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, explode('-',$month)[1], explode('-',$month)[0]);
                    $byDay = $attList->keyBy(fn($a) => $a->date->day);
                    $presentCount = $attList->where('status','present')->count();
                    $absentCount  = $attList->where('status','absent')->count();
                    $pct = $attList->count() > 0 ? round(($presentCount / $attList->count()) * 100) : 0;
                @endphp
                <tr>
                    <td class="fw-semibold text-nowrap">{{ $studentName }}</td>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        <td class="text-center px-1">
                            @if(isset($byDay[$d]))
                                @php $s = $byDay[$d]->status; @endphp
                                <span class="att-history-cell att-cell-{{ substr($s,0,1) }}">
                                    {{ strtoupper(substr($s,0,1)) }}
                                </span>
                            @else
                                <span class="att-history-cell att-cell-x">·</span>
                            @endif
                        </td>
                    @endfor
                    <td class="text-center fw-bold text-success">{{ $presentCount }}</td>
                    <td class="text-center fw-bold text-danger">{{ $absentCount }}</td>
                    <td class="text-center fw-semibold">{{ $pct }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@elseif($classId)
    <div class="mod-card">
        <div class="empty-state-box">
            <div class="empty-state-icon empty-state-icon-att"><i class="bi bi-calendar3"></i></div>
            <p class="empty-state-text">No attendance records found for the selected period.</p>
        </div>
    </div>
@endif

@endsection

@push('scripts')
<script>
(function(){
    const cs = document.getElementById('classSelect');
    const ss = document.getElementById('sectionSelect');
    if(cs) cs.addEventListener('change', function(){
        ss.innerHTML = '<option value="">All Sections</option>';
        const opt = this.options[this.selectedIndex];
        const sections = JSON.parse(opt.dataset.sections || '{}');
        Object.entries(sections).forEach(([id,name]) => {
            const o = document.createElement('option');
            o.value = id; o.textContent = name;
            ss.appendChild(o);
        });
    });
})();
</script>
@endpush
