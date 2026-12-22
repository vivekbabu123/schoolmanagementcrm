@extends('layouts.app')

@section('title', 'Institutes')
@section('page_title', 'Institutes')

@section('content')

    <div class="dash-header">
        <h1 class="dash-title">All Institutes</h1>
        <p class="dash-subtitle">Institutes registered on the platform via self-signup.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4" style="overflow:hidden;">
        <div class="card-section-head">
            <span class="card-section-title">
                <i class="bi bi-building me-2 text-primary"></i>All Institutes
                <span class="badge bg-primary ms-2">{{ $institutes->total() }}</span>
            </span>
            {{-- Columns picker + Print (public/assets/js/table-tools.js) --}}
            <div data-table-tools="institutesTable"></div>
        </div>
        <div class="table-responsive">
            <table class="table-modern w-100" id="institutesTable" data-print-title="All Institutes">
                <thead>
                    <tr>
                        <th class="ps-4" data-no-toggle>#</th>
                        <th>Institute</th>
                        <th>Type</th>
                        <th>Email</th>
                        <th data-hidden>Phone</th>
                        <th class="text-center">Admins</th>
                        <th class="text-center">Teachers</th>
                        <th class="text-center">Students</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th data-hidden>Registered</th>
                        <th class="text-end pe-4" data-no-print>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($institutes as $institute)
                        <tr>
                            <td class="ps-4 text-muted">{{ $institutes->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="table-avatar bg-primary">
                                        {{ strtoupper(substr($institute->name, 0, 1)) }}
                                    </div>
                                    <div class="text-nowrap">
                                        <div class="fw-semibold">{{ $institute->name }}</div>
                                        <div class="text-muted text-xs">{{ $institute->slug }}</div>
                                    </div>
                                    @if($institute->created_at->gt(now()->subDays(7)))
                                        <span class="badge bg-success bg-opacity-10 text-success fw-normal ms-1">New</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="{{ $institute->typeBadgeClass() }}">
                                    <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
                                </span>
                            </td>
                            <td class="text-muted small nowrap">{{ $institute->email }}</td>
                            <td class="text-muted small nowrap">{{ $institute->phone ? \App\Support\Phone::format($institute->phone) : '—' }}</td>
                            <td class="text-center fw-semibold text-danger">{{ $institute->admins_count }}</td>
                            <td class="text-center fw-semibold text-success">{{ $institute->teachers_count }}</td>
                            <td class="text-center fw-semibold text-primary">{{ $institute->students_count }}</td>
                            <td class="nowrap">
                                <div class="fw-semibold small">{{ $institute->plan?->name ?? '—' }}</div>
                                @if($institute->planExpired())
                                    <div class="text-xs text-danger">Expired {{ $institute->plan_expires_at->format('d M Y') }}</div>
                                @elseif($institute->plan_expires_at)
                                    <div class="text-xs {{ $institute->planDaysLeft() <= 15 ? 'text-warning' : 'text-muted' }}">till {{ $institute->plan_expires_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td>
                                @if($institute->status === \App\Enums\Status::Pending)
                                    <span class="status-pill status-pill-pending">Pending</span>
                                @elseif($institute->isActive())
                                    <span class="status-pill status-pill-active">Active</span>
                                @else
                                    <span class="status-pill status-pill-blocked">Blocked</span>
                                @endif
                            </td>
                            <td class="text-muted small nowrap">{{ $institute->created_at->format('d M Y') }}</td>
                            <td class="text-end pe-4">
                                <div class="row-actions">
                                    <a href="{{ route('superadmin.institutes.show', $institute) }}"
                                       class="btn btn-sm btn-outline-primary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('superadmin.institutes.edit', $institute) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if($institute->status === \App\Enums\Status::Pending)
                                        <form method="POST" action="{{ route('superadmin.institutes.approve', $institute) }}"
                                              onsubmit="return confirm('Approve {{ $institute->name }}? They will be able to log in and use the platform.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                <i class="bi bi-check-lg"></i><span>Approve</span>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('superadmin.institutes.toggle-status', $institute) }}"
                                              onsubmit="return confirm('{{ $institute->isActive() ? 'Block' : 'Activate' }} {{ $institute->name }}?{{ $institute->isActive() ? ' Their staff and students will not be able to log in.' : '' }}')">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm {{ $institute->isActive() ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                    title="{{ $institute->isActive() ? 'Block' : 'Activate' }}">
                                                <i class="bi {{ $institute->isActive() ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST"
                                          action="{{ route('superadmin.institutes.destroy', $institute) }}"
                                          onsubmit="return confirm('PERMANENTLY delete {{ addslashes($institute->name) }}?\n\nAll of its users (admins, teachers, students, parents), classes, attendance, exams, fee and payment records, and uploaded files will be erased. This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-5">
                                <i class="bi bi-building d-block fs-2 mb-2 text-secondary"></i>
                                No institutes yet. Institutes are created when users register.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($institutes->hasPages())
            <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center">
                <span class="text-muted small">
                    Showing {{ $institutes->firstItem() }}–{{ $institutes->lastItem() }} of {{ $institutes->total() }}
                </span>
                {{ $institutes->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

@endsection
