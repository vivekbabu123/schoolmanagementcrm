@extends('layouts.app')
@section('title', 'My Profile')
@section('page_title', 'Profile & Settings')

@section('content')
<div class="dash-header">
    <h1 class="dash-title">My Profile</h1>
    <p class="dash-subtitle">Update your account information and password.</p>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row g-4 align-items-start">

    {{-- Profile Info --}}
    <div class="col-lg-6">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-person-circle me-2 text-army"></i>Profile Information</span>
            </div>
            <div class="dash-chart-body p-4">
                <div class="text-center mb-4">
                    <div class="tbl-avatar tbl-avatar-army tbl-avatar-profile mx-auto mb-2">
                        {{ strtoupper(substr($user->name,0,1)) }}
                    </div>
                    <div class="fw-bold">{{ $user->name }}</div>
                    <div class="tbl-sub-text">{{ $user->roleLabel() }}</div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PATCH')

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="Your full name" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Login ID</label>
                        <input type="text" value="{{ $user->username }}" class="form-control" readonly>
                        <div class="form-text">Use this, your email or your mobile to log in. Ask your admin to change it.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="{{ ($user->isAdmin() || $user->isSuperAdmin()) ? 'Your email' : 'Optional' }}"
                               {{ ($user->isAdmin() || $user->isSuperAdmin()) ? 'required' : '' }}>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Mobile Number</label>
                        <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror"
                               placeholder="10-digit mobile, e.g. 98765 43210" inputmode="tel" maxlength="20">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Used for fee and attendance alerts from your institute.</div>
                    </div>

                    <div class="dash-list-row border-top pt-3 mb-2">
                        <span class="tbl-sub-text">Institute</span>
                        <span class="tbl-name">{{ $institute?->name ?? '—' }}</span>
                    </div>
                    <div class="dash-list-row">
                        <span class="tbl-sub-text">Role</span>
                        <span class="tbl-name">{{ $user->roleLabel() }}</span>
                    </div>
                    <div class="dash-list-row">
                        <span class="tbl-sub-text">Member Since</span>
                        <span class="tbl-name">{{ $user->created_at->format('d M Y') }}</span>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-army w-100 rounded-3">
                            <i class="bi bi-check2 me-2"></i>Save Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Change Password --}}
    <div class="col-lg-6">
        <div class="dash-chart-card">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-shield-lock me-2 text-army"></i>Change Password</span>
            </div>
            <div class="dash-chart-body p-4">
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf @method('PATCH')

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Current Password</label>
                        <input type="password" name="current_password"
                               class="form-control @error('current_password') is-invalid @enderror"
                               placeholder="Enter current password" required>
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Password</label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Minimum 8 characters" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Confirm New Password</label>
                        <input type="password" name="password_confirmation"
                               class="form-control"
                               placeholder="Repeat new password" required>
                    </div>

                    <div class="mod-alert" style="background:#fff8ed;border:1px solid #fcd34d;border-radius:10px;padding:.7rem 1rem;margin-bottom:1rem;">
                        <i class="bi bi-info-circle me-2" style="color:#d97706;"></i>
                        <small>After changing password, you will need to log in again.</small>
                    </div>

                    <button type="submit" class="btn btn-army w-100 rounded-3">
                        <i class="bi bi-lock me-2"></i>Change Password
                    </button>
                </form>
            </div>
        </div>

        {{-- Logout --}}
        <div class="dash-chart-card mt-3">
            <div class="dash-chart-head">
                <span class="dash-chart-title"><i class="bi bi-door-open me-2 text-army"></i>Session</span>
            </div>
            <div class="p-4">
                <p class="tbl-sub-text mb-3">You are currently logged in as <strong>{{ $user->name }}</strong>.</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100 rounded-3">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
