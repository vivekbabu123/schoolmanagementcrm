@extends('layouts.app')

@section('title', 'Super Admin Dashboard')
@section('page_title', 'Super Admin Dashboard')

@section('content')

    <div class="dash-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1 class="dash-title">Platform Overview</h1>
            <p class="dash-subtitle">Manage all institutes and monitor platform activity.</p>
        </div>
        <a href="{{ route('superadmin.institutes.index') }}" class="btn btn-dark btn-sm d-flex align-items-center gap-2 px-3">
            <i class="bi bi-building-fill-check"></i> Manage Institutes
        </a>
    </div>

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

    {{-- Recent Institutes --}}
    <div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
        <div class="card-section-head">
            <h6 class="card-section-title">Recently Registered Institutes</h6>
            <a href="{{ route('superadmin.institutes.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;font-size:0.78rem;">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table-modern w-100">
                <thead>
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Institute</th>
                        <th>Type</th>
                        <th class="text-center">Admins</th>
                        <th class="text-center">Teachers</th>
                        <th class="text-center">Students</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent_institutes as $institute)
                        <tr>
                            <td class="ps-4 text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="table-avatar bg-primary">
                                        {{ strtoupper(substr($institute->name, 0, 1)) }}
                                    </div>
                                    <span class="fw-medium">{{ $institute->name }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="{{ $institute->typeBadgeClass() }}">
                                    <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="fw-semibold text-danger">{{ $institute->admins_count }}</span>
                            </td>
                            <td class="text-center">
                                <span class="fw-semibold text-success">{{ $institute->teachers_count }}</span>
                            </td>
                            <td class="text-center">
                                <span class="fw-semibold text-primary">{{ $institute->students_count }}</span>
                            </td>
                            <td>
                                @if($institute->isActive())
                                    <span class="status-dot status-dot-active"></span><span class="text-success fw-medium" style="font-size:0.83rem;">Active</span>
                                @else
                                    <span class="status-dot status-dot-inactive"></span><span class="text-muted" style="font-size:0.83rem;">Inactive</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $institute->created_at->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('superadmin.institutes.show', $institute) }}"
                                   class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-building d-block fs-1 mb-2 opacity-25"></i>
                                No institutes registered yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
