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
        </div>
        <div class="table-responsive">
            <table class="table-modern w-100">
                <thead>
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Institute</th>
                        <th>Type</th>
                        <th>Email</th>
                        <th class="text-center">Admins</th>
                        <th class="text-center">Teachers</th>
                        <th class="text-center">Students</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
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
                                    <div>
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
                            <td class="text-muted small">{{ $institute->email }}</td>
                            <td class="text-center fw-semibold text-danger">{{ $institute->admins_count }}</td>
                            <td class="text-center fw-semibold text-success">{{ $institute->teachers_count }}</td>
                            <td class="text-center fw-semibold text-primary">{{ $institute->students_count }}</td>
                            <td>
                                @if($institute->status === \App\Enums\Status::Pending)
                                    <span class="status-dot" style="background:#d97706;"></span><span class="text-warning fw-medium small">Pending Approval</span>
                                @elseif($institute->isActive())
                                    <span class="status-dot status-dot-active"></span><span class="text-success fw-medium small">Active</span>
                                @else
                                    <span class="status-dot status-dot-inactive"></span><span class="text-muted small">Blocked</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="{{ route('superadmin.institutes.show', $institute) }}"
                                       class="btn btn-sm btn-outline-primary rounded-3" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('superadmin.institutes.edit', $institute) }}"
                                       class="btn btn-sm btn-outline-secondary rounded-3" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if($institute->status === \App\Enums\Status::Pending)
                                        <form method="POST" action="{{ route('superadmin.institutes.approve', $institute) }}"
                                              onsubmit="return confirm('Approve {{ $institute->name }}? They will be able to log in and use the platform.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success rounded-3" title="Approve">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('superadmin.institutes.toggle-status', $institute) }}"
                                              onsubmit="return confirm('{{ $institute->isActive() ? 'Block' : 'Activate' }} {{ $institute->name }}?{{ $institute->isActive() ? ' Their staff and students will not be able to log in.' : '' }}')">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm rounded-3 {{ $institute->isActive() ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                    title="{{ $institute->isActive() ? 'Block' : 'Activate' }}">
                                                <i class="bi {{ $institute->isActive() ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST"
                                          action="{{ route('superadmin.institutes.destroy', $institute) }}"
                                          onsubmit="return confirm('PERMANENTLY delete {{ addslashes($institute->name) }}?\n\nAll of its users (admins, teachers, students, parents), classes, attendance, exams, fee and payment records, and uploaded files will be erased. This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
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
