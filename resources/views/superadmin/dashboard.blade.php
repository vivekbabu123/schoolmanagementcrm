@extends('layouts.app')

@section('title', 'Super Admin Dashboard')
@section('page_title', 'Super Admin Dashboard')

@section('content')

    <div class="dash-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1 class="dash-title">Platform Overview</h1>
            <p class="dash-subtitle">Manage all institutes and monitor platform activity.</p>
        </div>
        <a href="{{ route('superadmin.institutes.index') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-2 px-3">
            <i class="bi bi-building-fill-check"></i> Manage Institutes
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($stats['pending_institutes'] > 0)
        <div class="alert alert-warning border-0 rounded-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <i class="bi bi-hourglass-split me-2"></i>
                <strong>{{ $stats['pending_institutes'] }}</strong> institute(s) waiting for approval.
            </div>
            <a href="{{ route('superadmin.institutes.index', ['status' => 'pending']) }}" class="btn btn-sm btn-dark">
                Review Now
            </a>
        </div>
    @endif

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-sky"><i class="bi bi-building"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $stats['total_institutes'] }}</div>
                    <div class="stat-label-v2">Total Institutes</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-rose"><i class="bi bi-person-gear"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $stats['total_admins'] }}</div>
                    <div class="stat-label-v2">Institute Admins</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-green"><i class="bi bi-person-workspace"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $stats['total_teachers'] }}</div>
                    <div class="stat-label-v2">Total Teachers</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-purple"><i class="bi bi-mortarboard"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $stats['total_students'] }}</div>
                    <div class="stat-label-v2">Total Students</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row 1: Institute Type + Growth --}}
    <div class="row g-3 mb-4">
        <div class="col-md-5 col-lg-4">
            <div class="dash-chart-card">
                <div class="dash-chart-head">
                    <span class="dash-chart-title">Institutes by Type</span>
                </div>
                <div class="dash-chart-body d-flex align-items-center justify-content-center">
                    <canvas id="typeChart" height="200"></canvas>
                </div>
                <div class="dash-chart-legend">
                    <div class="legend-item"><span class="legend-dot" style="background:#2563eb;"></span>School ({{ $typeCounts['school'] }})</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#16a34a;"></span>College ({{ $typeCounts['college'] }})</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#f59e0b;"></span>Coaching ({{ $typeCounts['coaching'] }})</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#7c3aed;"></span>University ({{ $typeCounts['university'] }})</div>
                </div>
            </div>
        </div>

        <div class="col-md-7 col-lg-8">
            <div class="dash-chart-card">
                <div class="dash-chart-head">
                    <span class="dash-chart-title">Institute Growth — Last 6 Months</span>
                    <span class="dash-chart-link">
                        <span class="status-dot status-dot-active"></span> {{ $stats['active_institutes'] }} Active
                        &nbsp;&nbsp;<span class="status-dot status-dot-inactive"></span> {{ $stats['blocked_institutes'] }} Blocked
                    </span>
                </div>
                <div class="dash-chart-body d-flex align-items-center justify-content-center">
                    <canvas id="growthChart" height="160"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row 2: Platform Members + Recently Registered --}}
    <div class="row g-3 mb-4">
        <div class="col-md-5 col-lg-4">
            <div class="dash-chart-card">
                <div class="dash-chart-head">
                    <span class="dash-chart-title">Platform Members</span>
                </div>
                <div class="dash-chart-body d-flex align-items-center justify-content-center">
                    <canvas id="memberChart" height="200"></canvas>
                </div>
                <div class="dash-chart-legend">
                    <div class="legend-item"><span class="legend-dot" style="background:#e11d48;"></span>Admins ({{ $stats['total_admins'] }})</div>
                    <div class="legend-item"><span class="legend-dot legend-dot-teacher"></span>Teachers ({{ $stats['total_teachers'] }})</div>
                    <div class="legend-item"><span class="legend-dot legend-dot-student"></span>Students ({{ $stats['total_students'] }})</div>
                    <div class="legend-item"><span class="legend-dot legend-dot-employee"></span>Employees ({{ $stats['total_employees'] }})</div>
                    <div class="legend-item"><span class="legend-dot legend-dot-parent"></span>Parents ({{ $stats['total_guardians'] }})</div>
                </div>
            </div>
        </div>

        <div class="col-md-7 col-lg-8">
            <div class="tbl-panel h-100">
                <div class="tbl-toolbar">
                    <span class="fw-semibold">Recently Registered Institutes</span>
                    <a href="{{ route('superadmin.institutes.index') }}" class="ms-auto btn-export">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="tbl-compact">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Institute</th>
                                <th>Type</th>
                                <th class="text-center">Admins</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recent_institutes as $institute)
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="tbl-avatar bg-primary">
                                                {{ strtoupper(substr($institute->name, 0, 1)) }}
                                            </div>
                                            <span class="tbl-name">{{ $institute->name }}</span>
                                            @if($institute->created_at->gt(now()->subDays(7)))
                                                <span class="badge bg-success bg-opacity-10 text-success fw-normal">New</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="{{ $institute->typeBadgeClass() }}">
                                            <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold text-danger">{{ $institute->admins_count }}</td>
                                    <td>
                                        @if($institute->isActive())
                                            <span class="tbl-status-dot active"></span><span class="tbl-status-text-active">Active</span>
                                        @else
                                            <span class="tbl-status-dot inactive"></span><span class="text-muted">Blocked</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('superadmin.institutes.show', $institute) }}"
                                           class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-building d-block fs-1 mb-2 opacity-25"></i>
                                        No institutes registered yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
// Institutes by Type
new Chart(document.getElementById('typeChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['School','College','Coaching','University'],
        datasets: [{
            data: [{{ $typeCounts['school'] }}, {{ $typeCounts['college'] }}, {{ $typeCounts['coaching'] }}, {{ $typeCounts['university'] }}],
            backgroundColor: ['#2563eb','#16a34a','#f59e0b','#7c3aed'],
            borderWidth: 0,
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: { legend: { display: false }, tooltip: { callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.raw}`,
        }}}
    }
});

// Institute Growth (last 6 months)
new Chart(document.getElementById('growthChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($growthLabels) !!},
        datasets: [{
            label: 'New Institutes',
            data: {!! json_encode($growthCounts) !!},
            backgroundColor: '#2563eb',
            borderRadius: 6,
            maxBarThickness: 40,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size:11 } } },
            y: { grid: { color:'#f3f4f6' }, ticks: { font: { size:11 }, precision: 0 } }
        }
    }
});

// Platform Members
new Chart(document.getElementById('memberChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Admins','Teachers','Students','Employees','Parents'],
        datasets: [{
            data: [{{ $stats['total_admins'] }}, {{ $stats['total_teachers'] }}, {{ $stats['total_students'] }}, {{ $stats['total_employees'] }}, {{ $stats['total_guardians'] }}],
            backgroundColor: ['#e11d48','#2563eb','#16a34a','#f59e0b','#7c3aed'],
            borderWidth: 0,
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: { legend: { display: false }, tooltip: { callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.raw}`,
        }}}
    }
});
</script>
@endpush
