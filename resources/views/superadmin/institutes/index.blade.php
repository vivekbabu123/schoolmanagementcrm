@extends('layouts.app')

@section('title', 'Institutes')
@section('page_title', 'Institutes')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">All Institutes</h4>
        <p class="text-muted small mb-0">Institutes registered on the platform via self-signup.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 col-num">#</th>
                            <th>Institute</th>
                            <th>Type</th>
                            <th>Email</th>
                            <th class="text-center">Admins</th>
                            <th class="text-center">Teachers</th>
                            <th class="text-center">Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($institutes as $institute)
                            <tr>
                                <td class="ps-4 text-muted">{{ $institutes->firstItem() + $loop->index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle-sm bg-primary">
                                            {{ strtoupper(substr($institute->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-medium">{{ $institute->name }}</div>
                                            <div class="text-muted text-xs">{{ $institute->slug }}</div>
                                        </div>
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
                                    @if($institute->isActive())
                                        <span class="badge bg-success bg-opacity-10 text-success fw-normal">Active</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary fw-normal">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('superadmin.institutes.show', $institute) }}"
                                           class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('superadmin.institutes.edit', $institute) }}"
                                           class="btn btn-sm btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('superadmin.institutes.destroy', $institute) }}"
                                              onsubmit="return confirm('Delete {{ $institute->name }}? Sab users bhi delete ho jayenge.')">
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
                                <td colspan="9" class="text-center text-muted py-5">
                                    <i class="bi bi-building d-block fs-2 mb-2 text-secondary"></i>
                                    No institutes yet. Institutes are created when users register.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
