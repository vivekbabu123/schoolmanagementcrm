@extends('layouts.app')

@section('title', 'Edit User')
@section('page_title', 'Edit User')

@section('content')

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
            <li class="breadcrumb-item active">Edit {{ $user->name }}</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0">
                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit User
                    </h6>
                    <span class="role-pill role-pill-{{ $user->role->value }}">{{ $user->roleLabel() }}</span>
                </div>
                <div class="card-body p-4">

                    @if($errors->any())
                        <div class="alert alert-danger py-2 mb-4">
                            <ul class="mb-0 ps-3 small">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $user->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">Mobile Number</label>
                            <input type="tel" name="phone" inputmode="tel" maxlength="20"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone', $user->phone) }}" placeholder="10-digit mobile, e.g. 98765 43210">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Used for SMS/WhatsApp alerts. +91, spaces and dashes are fine.</div>
                        </div>

                        @if($user->eduClass)
                            <p class="text-muted small mb-4">
                                Class: <strong>{{ $user->eduClass->name }}{{ $user->section ? ' - '.$user->section->name : '' }}</strong>
                                (change class through Promotion).
                            </p>
                        @endif

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i>Save Changes
                            </button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-semibold mb-0">
                        <i class="bi bi-key me-2 text-warning"></i>Reset Password
                    </h6>
                </div>
                <div class="card-body p-4">
                    @if(session('success') && str_contains(session('success'), 'Password for'))
                        <div class="alert alert-success py-2 small mb-3">{{ session('success') }}</div>
                    @endif
                    <p class="text-muted small mb-3">
                        For users who forgot their password and can't use the email reset link.
                        They will be signed out of all devices.
                    </p>
                    <form method="POST" action="{{ route('admin.users.password', $user) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                       placeholder="New password (min 8)" minlength="8" required autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <input type="password" name="password_confirmation" class="form-control"
                                       placeholder="Confirm new password" minlength="8" required autocomplete="new-password">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning px-4"
                                onclick="return confirm('Reset the password for {{ addslashes($user->name) }}?')">
                            <i class="bi bi-key me-1"></i>Reset Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
