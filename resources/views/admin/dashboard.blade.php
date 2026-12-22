@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page_title', 'Admin Dashboard')

@section('content')

{{-- Page Header --}}
<div class="dash-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="{{ $institute->typeBadgeClass() }}">
                <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
            </span>
        </div>
        <h1 class="dash-title">Welcome back, {{ auth()->user()->name }}</h1>
        <p class="dash-subtitle">{{ $institute->name }} — Admin Dashboard</p>
    </div>
    <a href="{{ route('admin.users.index', ['add' => 1]) }}" class="btn btn-dark btn-sm d-flex align-items-center gap-2 px-3">
        <i class="bi bi-plus-lg"></i> Add Member
    </a>
</div>

@if(session('success'))
    <div class="mod-alert mod-alert-success mb-4">
        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close float-end" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Getting started: the setup steps in sidebar order, until all are done --}}
@php
    $setupDone  = collect($setup)->where('done', true)->count();
    $setupTotal = count($setup);
    $nextStep   = collect($setup)->firstWhere('done', false);
@endphp
@if($nextStep)
    <div class="setup-card mb-4" id="setupCard" data-key="setup-hidden:{{ $institute->id }}">
        <div class="setup-head">
            <div class="d-flex align-items-center gap-3">
                <div class="setup-ring" style="--pct: {{ round($setupDone / $setupTotal * 100) }}">
                    <span>{{ $setupDone }}/{{ $setupTotal }}</span>
                </div>
                <div>
                    <div class="setup-title">Getting started with {{ $institute->name }}</div>
                    <div class="setup-sub">Finish these steps in order and the school is ready to run. Next: <strong>{{ $nextStep['title'] }}</strong></div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ $nextStep['url'] }}" class="btn btn-primary btn-sm px-3">
                    {{ $nextStep['cta'] }} <i class="bi bi-arrow-right ms-1"></i>
                </a>
                <button type="button" class="btn btn-sm btn-light border" id="setupToggle" aria-expanded="true" aria-controls="setupSteps">
                    <span class="when-open">Hide</span><span class="when-closed">Show steps</span>
                </button>
            </div>
        </div>
        <ol class="setup-steps" id="setupSteps">
            @foreach($setup as $step)
                <li class="setup-step {{ $step['done'] ? 'is-done' : '' }} {{ $step === $nextStep ? 'is-next' : '' }}">
                    <span class="setup-check">
                        @if($step['done'])<i class="bi bi-check-lg"></i>@else{{ $loop->iteration }}@endif
                    </span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="setup-step-title"><i class="bi {{ $step['icon'] }} me-1"></i>{{ $step['title'] }}</div>
                        <div class="setup-step-hint">{{ $step['hint'] }}</div>
                    </div>
                    @if($step['done'])
                        <a href="{{ $step['url'] }}" class="setup-step-link">View</a>
                    @else
                        <a href="{{ $step['url'] }}" class="btn btn-sm {{ $step === $nextStep ? 'btn-primary' : 'btn-outline-primary' }}">{{ $step['cta'] }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
@endif

{{-- Plan usage --}}
@php
    $plan     = $institute->plan;
    $usage    = [
        ['Students', $institute->studentCount(), $institute->studentLimit(), 'bi-mortarboard'],
        ['Staff', $institute->staffCount(), $institute->staffLimit(), 'bi-person-workspace'],
    ];
    $daysLeft = $institute->planDaysLeft();
@endphp
@if($plan)
<div class="mod-card mb-4">
    <div class="p-3 d-flex flex-wrap align-items-center gap-4">
        <div class="d-flex align-items-center gap-3">
            <div class="stat-icon-v2 accent-blue"><i class="bi bi-gem"></i></div>
            <div>
                <div class="text-muted small">Your plan</div>
                <div class="fw-bold fs-6">{{ $plan->name }}</div>
                <div class="small {{ $daysLeft !== null && $daysLeft <= 15 ? 'text-danger fw-semibold' : 'text-muted' }}">
                    {{ $institute->plan_expires_at ? 'Valid till '.$institute->plan_expires_at->format('d M Y') : 'No expiry' }}
                </div>
            </div>
        </div>
        @foreach($usage as [$label, $used, $max, $icon])
            @php $pct = $max ? min(100, (int) round($used * 100 / max(1, $max))) : 0; @endphp
            <div class="flex-grow-1" style="min-width:180px;">
                <div class="d-flex justify-content-between small mb-1">
                    <span><i class="bi {{ $icon }} me-1"></i>{{ $label }}</span>
                    <span class="fw-semibold">{{ $used }} / {{ \App\Models\Plan::limitLabel($max) }}</span>
                </div>
                <div class="progress" style="height:6px;">
                    <div class="progress-bar {{ $pct >= 100 ? 'bg-danger' : ($pct >= 80 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $pct }}%"></div>
                </div>
                @if($max !== null && $used >= $max)
                    <div class="text-danger text-xs mt-1">Limit reached - upgrade to add more {{ strtolower($label) }}.</div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Stats Row --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card-v2">
            <div class="stat-icon-v2 accent-green"><i class="bi bi-person-workspace"></i></div>
            <div><div class="stat-val-v2">{{ $stats['total_teachers'] }}</div><div class="stat-label-v2">Teachers</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card-v2">
            <div class="stat-icon-v2 accent-blue"><i class="bi bi-mortarboard"></i></div>
            <div><div class="stat-val-v2">{{ $stats['total_students'] }}</div><div class="stat-label-v2">Students</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card-v2">
            <div class="stat-icon-v2 accent-amber"><i class="bi bi-briefcase"></i></div>
            <div><div class="stat-val-v2">{{ $stats['total_employees'] }}</div><div class="stat-label-v2">Employees</div></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card-v2">
            <div class="stat-icon-v2 accent-rose"><i class="bi bi-people"></i></div>
            <div><div class="stat-val-v2">{{ $stats['total_guardians'] }}</div><div class="stat-label-v2">Parents</div></div>
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="row g-3 mb-4">

    {{-- Role Distribution Donut --}}
    <div class="col-md-5 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title">Member Distribution</span>
            </div>
            <div class="dash-chart-body d-flex align-items-center justify-content-center">
                <canvas id="roleChart" height="200"></canvas>
            </div>
            <div class="dash-chart-legend">
                <div class="legend-item"><span class="legend-dot legend-dot-teacher"></span>Teachers ({{ $stats['total_teachers'] }})</div>
                <div class="legend-item"><span class="legend-dot legend-dot-student"></span>Students ({{ $stats['total_students'] }})</div>
                <div class="legend-item"><span class="legend-dot legend-dot-employee"></span>Employees ({{ $stats['total_employees'] }})</div>
                <div class="legend-item"><span class="legend-dot legend-dot-parent"></span>Parents ({{ $stats['total_guardians'] }})</div>
            </div>
        </div>
    </div>

    @module('salaries')
    {{-- Monthly Salary Summary Bar --}}
    <div class="col-md-7 col-lg-8">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title">Salary — {{ now()->format('F Y') }}</span>
                <a href="{{ route('admin.salaries.index') }}" class="dash-chart-link">View All</a>
            </div>
            <div class="dash-chart-body d-flex align-items-center justify-content-center">
                <canvas id="salaryChart" height="160"></canvas>
            </div>
            <div class="dash-chart-legend">
                <div class="legend-item"><span class="legend-dot legend-dot-paid"></span>Paid: ₹{{ number_format($salarySummary['paid'],0) }}</div>
                <div class="legend-item"><span class="legend-dot legend-dot-pending"></span>Pending: ₹{{ number_format($salarySummary['pending'],0) }}</div>
            </div>
        </div>
    </div>
    @endmodule
</div>

{{-- Bottom Row: Upcoming Exams + Pinned Notices + Quick Actions --}}
<div class="row g-3 mb-4">

    @module('exams')
    {{-- Upcoming Exams --}}
    <div class="col-md-6 col-lg-5">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-clipboard2-check me-2 text-army"></i>Upcoming Exams</span>
                <a href="{{ route('admin.exams.index') }}" class="dash-chart-link">All Exams</a>
            </div>
            <div class="dash-list-body">
                @forelse($upcomingExams as $ex)
                <div class="dash-list-row">
                    <div class="dash-list-icon exam-icon-dash"><i class="bi bi-clipboard2-check"></i></div>
                    <div class="flex-1">
                        <div class="dash-list-title">{{ $ex->name }}</div>
                        <div class="dash-list-sub">{{ $ex->subject }} &bull; {{ $ex->eduClass->name ?? '' }}</div>
                    </div>
                    <div class="dash-list-date">{{ $ex->exam_date->format('d M') }}</div>
                </div>
                @empty
                <div class="dash-empty-inline"><i class="bi bi-calendar-x me-2"></i>No upcoming exams</div>
                @endforelse
            </div>
        </div>
    </div>
    @endmodule

    @module('notices')
    {{-- Pinned Notices --}}
    <div class="col-md-6 col-lg-4">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-pin-angle-fill me-2 text-army"></i>Pinned Notices</span>
                <a href="{{ route('admin.notices.index') }}" class="dash-chart-link">Board</a>
            </div>
            <div class="dash-list-body">
                @forelse($pinnedNotices as $n)
                <div class="dash-list-row">
                    <div class="dash-list-icon notice-icon-{{ $n->type }}"><i class="bi {{ $n->typeIcon() }}"></i></div>
                    <div class="flex-1">
                        <div class="dash-list-title">{{ Str::limit($n->title, 40) }}</div>
                        <div class="dash-list-sub">{{ $n->created_at->diffForHumans() }}</div>
                    </div>
                    <span class="{{ $n->typeBadgeClass() }}">{{ ucfirst($n->type) }}</span>
                </div>
                @empty
                <div class="dash-empty-inline"><i class="bi bi-megaphone me-2"></i>No pinned notices</div>
                @endforelse
            </div>
        </div>
    </div>
    @endmodule

    {{-- Quick Actions --}}
    <div class="col-lg-3">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title">Quick Actions</span>
            </div>
            <div class="p-3 d-flex flex-column gap-2">
                <a href="{{ route('admin.classes.index') }}" class="qa-btn w-100">
                    <i class="bi bi-collection"></i><span>Classes</span>
                </a>
                @module('salaries')
                <a href="{{ route('admin.salaries.index') }}" class="qa-btn w-100">
                    <i class="bi bi-wallet2"></i><span>Salary</span>
                </a>
                @endmodule
                @module('notices')
                <a href="{{ route('admin.notices.index') }}" class="qa-btn w-100">
                    <i class="bi bi-megaphone"></i><span>Notices</span>
                </a>
                @endmodule
                @module('exams')
                <a href="{{ route('admin.exams.index') }}" class="qa-btn w-100">
                    <i class="bi bi-clipboard2-check"></i><span>Exams</span>
                </a>
                @endmodule
                <a href="{{ route('admin.users.index') }}" class="qa-btn w-100">
                    <i class="bi bi-people"></i><span>Users</span>
                </a>
                @module('fees')
                <a href="{{ route('admin.fees.index') }}" class="qa-btn w-100">
                    <i class="bi bi-cash-coin"></i><span>Fees</span>
                </a>
                @endmodule
            </div>
        </div>
    </div>
</div>

{{-- Recent Users --}}
<div class="tbl-panel">
    <div class="tbl-toolbar">
        <span class="fw-semibold">Recently Added Members</span>
        <a href="{{ route('admin.users.index') }}" class="ms-auto btn-export">View All</a>
    </div>
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Date Added</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recent_users as $user)
                <tr>
                    <td class="text-muted">{{ $loop->iteration }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar bg-{{ $user->role->avatarColor() }}">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <span class="tbl-name">{{ $user->name }}</span>
                        </div>
                    </td>
                    <td class="text-muted">{{ $user->email }}</td>
                    <td>
                        <span class="role-pill role-pill-{{ $user->role->value }}">{{ $user->roleLabel() }}</span>
                    </td>
                    <td>
                        @if($user->isActive())
                            <span class="tbl-status-dot tbl-status-active"></span><span class="tbl-status-text-active">Active</span>
                        @else
                            <span class="tbl-status-dot tbl-status-inactive"></span><span class="text-muted">Inactive</span>
                        @endif
                    </td>
                    <td class="text-muted">{{ $user->created_at->format('d M Y') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-people d-block fs-2 mb-2 opacity-25"></i>No members added yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Getting started: Hide / Show steps, remembered on this browser.
(function () {
    const card = document.getElementById('setupCard');
    if (!card) return;
    const btn = document.getElementById('setupToggle');
    const set = closed => {
        card.classList.toggle('is-collapsed', closed);
        btn.setAttribute('aria-expanded', String(!closed));
    };
    set(localStorage.getItem(card.dataset.key) === '1');
    btn.addEventListener('click', () => {
        const closed = !card.classList.contains('is-collapsed');
        localStorage.setItem(card.dataset.key, closed ? '1' : '0');
        set(closed);
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
// Follow the panel's light/dark mode (see layouts/app.blade.php)
const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';
Chart.defaults.font.family = "'Nunito', 'Inter', sans-serif";
Chart.defaults.color = isDark() ? '#888ea8' : '#506690';

// Role Distribution Donut
const roleCtx = document.getElementById('roleChart').getContext('2d');
const roleChart = new Chart(roleCtx, {
    type: 'doughnut',
    data: {
        labels: ['Teachers','Students','Employees','Parents'],
        datasets: [{
            data: [{{ implode(',', $roleCounts) }}],
            backgroundColor: ['#4361ee','#00ab55','#e2a03f','#805dca'],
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

// Salary Bar Chart
const salCanvas = document.getElementById('salaryChart'); // absent when Salaries is not in the plan
const salaryChart = salCanvas && new Chart(salCanvas.getContext('2d'), {
    type: 'bar',
    data: {
        labels: ['{{ now()->format("M Y") }}'],
        datasets: [
            { label:'Paid', data:[{{ $salarySummary['paid'] }}], backgroundColor:'#00ab55', borderRadius:6 },
            { label:'Pending', data:[{{ $salarySummary['pending'] }}], backgroundColor:'#e7515a', borderRadius:6 },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size:11 } } },
            y: { grid: { color: isDark() ? '#1b2e4b' : '#e0e6ed' }, ticks: { font: { size:11 }, callback: v => '₹' + (v>=1000 ? (v/1000)+'k' : v) } }
        }
    }
});

// Re-colour axes when the user flips light/dark mode
document.addEventListener('panel-theme-change', (e) => {
    const dark = e.detail.dark;
    Chart.defaults.color = dark ? '#888ea8' : '#506690';
    if (salaryChart) salaryChart.options.scales.y.grid.color = dark ? '#1b2e4b' : '#e0e6ed';
    [roleChart, salaryChart].filter(Boolean).forEach(c => c.update());
});
</script>
@endpush
