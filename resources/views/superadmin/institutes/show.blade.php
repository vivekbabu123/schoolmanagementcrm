@extends('layouts.app')

@section('title', $institute->name)
@section('page_title', $institute->name)

@section('content')

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('superadmin.institutes.index') }}">Institutes</a></li>
            <li class="breadcrumb-item active">{{ $institute->name }}</li>
        </ol>
    </nav>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Institute Info --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="profile-avatar-lg">
                        {{ strtoupper(substr($institute->name, 0, 1)) }}
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">{{ $institute->name }}</h5>
                        <p class="text-muted small mb-1">
                            <i class="bi bi-envelope me-1"></i>{{ $institute->email }}
                            @if($institute->phone)
                                &nbsp;&bull;&nbsp;<i class="bi bi-telephone me-1"></i>{{ $institute->phone }}
                            @endif
                        </p>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="{{ $institute->typeBadgeClass() }}">
                                <i class="bi {{ $institute->typeIcon() }} me-1"></i>{{ $institute->typeLabel() }}
                            </span>
                            @if($institute->status === \App\Enums\Status::Pending)
                                <span class="status-dot" style="background:#d97706;"></span><span class="text-warning fw-medium small">Pending Approval</span>
                            @elseif($institute->isActive())
                                <span class="status-dot status-dot-active"></span><span class="text-success fw-medium small">Active</span>
                            @else
                                <span class="status-dot status-dot-inactive"></span><span class="text-muted small">Blocked</span>
                            @endif
                            <span class="text-muted small">· Registered {{ $institute->created_at->format('d M Y') }}</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('superadmin.institutes.edit', $institute) }}"
                       class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </a>
                    @if($institute->status === \App\Enums\Status::Pending)
                        <form method="POST" action="{{ route('superadmin.institutes.approve', $institute) }}"
                              onsubmit="return confirm('Approve {{ $institute->name }}? They will be able to log in and use the platform.')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="bi bi-check-lg me-1"></i> Approve Institute
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('superadmin.institutes.toggle-status', $institute) }}"
                              onsubmit="return confirm('{{ $institute->isActive() ? 'Block' : 'Activate' }} {{ $institute->name }}?{{ $institute->isActive() ? ' Their staff and students will not be able to log in.' : '' }}')">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $institute->isActive() ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                <i class="bi {{ $institute->isActive() ? 'bi-slash-circle' : 'bi-check-circle' }} me-1"></i>
                                {{ $institute->isActive() ? 'Block Institute' : 'Activate Institute' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-rose"><i class="bi bi-person-gear"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $institute->admins_count }}</div>
                    <div class="stat-label-v2">Admins</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-green"><i class="bi bi-person-workspace"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $institute->teachers_count }}</div>
                    <div class="stat-label-v2">Teachers</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-purple"><i class="bi bi-mortarboard"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $institute->students_count }}</div>
                    <div class="stat-label-v2">Students</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card-v2">
                <div class="stat-icon-v2 accent-amber"><i class="bi bi-briefcase"></i></div>
                <div>
                    <div class="stat-val-v2">{{ $institute->employees_count }}</div>
                    <div class="stat-label-v2">Employees</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Admins Table --}}
    <div class="card border-0 shadow-sm rounded-4" style="overflow:hidden;">
        <div class="card-section-head d-flex justify-content-between align-items-center">
            <div>
                <span class="card-section-title">Institute Admins</span>
                <p class="text-muted mb-0 text-xs">
                    These administrators manage the institute on the platform.
                </p>
            </div>
            <button class="btn btn-danger btn-sm rounded-3" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                <i class="bi bi-person-plus me-1"></i> Add Admin
            </button>
        </div>
        <div class="table-responsive">
            <table class="table-modern w-100">
                <thead>
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Added On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                        @forelse($admins as $admin)
                            <tr>
                                <td class="ps-4 text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle-sm bg-danger">
                                            {{ strtoupper(substr($admin->name, 0, 1)) }}
                                        </div>
                                        <span class="fw-medium">{{ $admin->name }}</span>
                                    </div>
                                </td>
                                <td class="text-muted">{{ $admin->email }}</td>
                                <td>
                                    @if($admin->isActive())
                                        <span class="badge bg-success bg-opacity-10 text-success fw-normal">Active</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary fw-normal">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $admin->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" title="Change Password"
                                                data-bs-toggle="modal" data-bs-target="#pwdModal{{ $admin->id }}">
                                            <i class="bi bi-key"></i>
                                        </button>
                                        <form method="POST"
                                              action="{{ route('superadmin.institutes.users.destroy', [$institute, $admin]) }}"
                                              onsubmit="return confirm('Remove {{ $admin->name }} as Admin?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>

                                    {{-- Change Password Modal --}}
                                    <div class="modal fade" id="pwdModal{{ $admin->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header border-bottom">
                                                    <h6 class="modal-title fw-bold">
                                                        <i class="bi bi-key me-2 text-secondary"></i>Change Password
                                                        <small class="text-muted fw-normal d-block text-xs">For {{ $admin->name }}</small>
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="{{ route('superadmin.institutes.users.password', [$institute, $admin]) }}">
                                                    @csrf @method('PUT')
                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-medium">New Password <span class="text-danger">*</span></label>
                                                            <input type="password" name="password" class="form-control"
                                                                   placeholder="Min 8 characters" required minlength="8">
                                                        </div>
                                                        <div class="mb-1">
                                                            <label class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
                                                            <input type="password" name="password_confirmation" class="form-control"
                                                                   placeholder="Repeat password" required minlength="8">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger">
                                                            <i class="bi bi-key me-1"></i> Update Password
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-person-gear d-block fs-2 mb-2 text-secondary"></i>
                                    No admins assigned yet.
                                    <button class="d-block mx-auto mt-1 btn btn-sm btn-link"
                                            data-bs-toggle="modal" data-bs-target="#addAdminModal">
                                        Add the first admin
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
    </div>

    {{-- Add Admin Modal --}}
    <div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-person-plus me-2 text-danger"></i>Add Institute Admin
                        <small class="text-muted fw-normal d-block text-xs">For {{ $institute->name }}</small>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('superadmin.institutes.users.store', $institute) }}">
                    @csrf
                    <input type="hidden" name="role" value="admin">
                    <div class="modal-body p-4">
                        @if($errors->any())
                            <div class="alert alert-danger py-2 mb-3">
                                <ul class="mb-0 ps-3 small">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" placeholder="Full name" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}" placeholder="admin@school.com" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Min 8 characters" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation"
                                   class="form-control" placeholder="Repeat password" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-person-plus me-1"></i> Add Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    @if($errors->any())
        document.addEventListener('DOMContentLoaded', function() {
            new bootstrap.Modal(document.getElementById('addAdminModal')).show();
        });
    @endif
</script>
@endpush
