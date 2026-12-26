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

    {{-- Subscription: plan, usage, expiry --}}
    @php
        $plan      = $institute->plan;
        $students  = $institute->studentCount();
        $staff     = $institute->staffCount();
        $daysLeft  = $institute->planDaysLeft();
        $pct       = fn ($used, $max) => $max ? min(100, (int) round($used * 100 / max(1, $max))) : 0;
        $barClass  = fn ($p) => $p >= 100 ? 'bg-danger' : ($p >= 80 ? 'bg-warning' : 'bg-success');
    @endphp
    <div class="card border-0 shadow-sm mb-4" id="subscription">
        <div class="card-section-head">
            <span class="card-section-title"><i class="bi bi-gem me-2 text-primary"></i>Subscription</span>
            @if($institute->planExpired())
                <span class="status-pill status-pill-blocked" style="color:#dc2626;background:rgba(231,81,90,.12)">Expired</span>
            @elseif($institute->status === \App\Enums\Status::Pending && ! $institute->plan_expires_at)
                <span class="status-pill status-pill-pending">Starts on approval</span>
            @elseif($daysLeft !== null && $daysLeft <= 15)
                <span class="status-pill status-pill-pending">{{ $daysLeft }} day(s) left</span>
            @else
                <span class="status-pill status-pill-active">Active</span>
            @endif
        </div>
        <div class="card-body">
            <div class="row g-4 align-items-start">
                <div class="col-md-5">
                    <div class="text-muted small mb-1">Current plan</div>
                    <div class="fs-5 fw-bold mb-1">{{ $plan?->name ?? 'No plan' }}</div>
                    <div class="small text-muted mb-3">
                        @if($institute->plan_expires_at)
                            {{ $institute->planExpired() ? 'Expired on' : 'Valid till' }} <strong>{{ $institute->plan_expires_at->format('d M Y') }}</strong>
                        @elseif($institute->status === \App\Enums\Status::Pending && $plan?->duration_days)
                            {{ $plan->duration_days }}-day clock starts when you approve this institute
                        @else
                            Never expires
                        @endif
                    </div>

                    @foreach([['Students', $students, $institute->studentLimit()], ['Staff (teachers + employees)', $staff, $institute->staffLimit()]] as [$label, $used, $max])
                        <div class="d-flex justify-content-between small mb-1">
                            <span>{{ $label }}</span>
                            <span class="fw-semibold">{{ $used }} / {{ \App\Models\Plan::limitLabel($max) }}</span>
                        </div>
                        <div class="progress mb-3" style="height:6px;">
                            <div class="progress-bar {{ $barClass($pct($used, $max)) }}" style="width: {{ $max === null ? 0 : $pct($used, $max) }}%"></div>
                        </div>
                    @endforeach
                    <div class="text-muted text-xs">Parents and admins are not counted.</div>
                </div>

                <div class="col-md-7">
                    <form method="POST" action="{{ route('superadmin.institutes.plan', $institute) }}" class="p-3 rounded-3" style="background:var(--t-soft-bg,#f6f8fc)">
                        @csrf @method('PATCH')
                        <div class="fw-semibold mb-3"><i class="bi bi-arrow-repeat me-1"></i>Change plan / renew</div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-medium">Plan</label>
                                <select name="plan_id" class="form-select" id="planSelect">
                                    @foreach($plans as $p)
                                        <option value="{{ $p->id }}" data-days="{{ $p->duration_days }}" {{ $plan?->id === $p->id ? 'selected' : '' }}>
                                            {{ $p->name }} ({{ \App\Models\Plan::limitLabel($p->max_students) }} students, {{ \App\Models\Plan::limitLabel($p->max_staff) }} staff)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-medium">Valid till</label>
                                <input type="date" name="plan_expires_at" id="planExpiry" class="form-control @error('plan_expires_at') is-invalid @enderror"
                                       value="{{ old('plan_expires_at', $institute->plan_expires_at?->format('Y-m-d')) }}">
                                <div class="form-text">Blank = never expires.</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="extendBtn">
                                <i class="bi bi-calendar-plus me-1"></i>Set to today + plan validity
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary ms-auto">
                                <i class="bi bi-check-lg me-1"></i>Save Subscription
                            </button>
                        </div>
                    </form>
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
    {{-- Re-open the Add Admin modal for its own errors, not the Subscription form's --}}
    @if($errors->any() && ! $errors->hasAny(['plan_id', 'plan_expires_at']))
        document.addEventListener('DOMContentLoaded', function() {
            new bootstrap.Modal(document.getElementById('addAdminModal')).show();
        });
    @endif

    // "Today + plan validity" helper for the Subscription form
    document.getElementById('extendBtn')?.addEventListener('click', () => {
        const days = Number(document.getElementById('planSelect').selectedOptions[0].dataset.days || 0);
        const input = document.getElementById('planExpiry');
        if (!days) { input.value = ''; return; }
        const d = new Date();
        d.setDate(d.getDate() + days);
        input.value = d.toISOString().slice(0, 10);
    });
</script>
@endpush
