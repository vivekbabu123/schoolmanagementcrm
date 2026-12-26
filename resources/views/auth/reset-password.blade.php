@extends('layouts.auth')
@section('title', 'Reset Password')

@section('content')

<div class="auth-split">
    <div class="auth-right" style="flex:1">
        <div class="auth-form-wrap">

            <a href="{{ route('home') }}" class="auth-brand auth-brand-mobile d-flex">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name-dark">{{ config('app.brand') }}</span>
            </a>

            <div class="auth-form-header">
                <h3 class="auth-form-title">Set a new password</h3>
                <p class="auth-form-sub">Choose a password with at least 8 characters.</p>
            </div>

            @if($errors->any())
                <div class="auth-alert auth-alert-danger">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="auth-field">
                    <label class="auth-label">Email Address</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-envelope auth-input-icon"></i>
                        <input type="email" name="email" class="auth-input" value="{{ old('email', $email) }}" required>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label">New Password</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-lock auth-input-icon"></i>
                        <input type="password" name="password" class="auth-input" placeholder="Min 8 characters" minlength="8" required autofocus>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label">Confirm New Password</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-lock-fill auth-input-icon"></i>
                        <input type="password" name="password_confirmation" class="auth-input" placeholder="Type it again" minlength="8" required>
                    </div>
                </div>

                <button type="submit" class="auth-btn-primary">
                    <i class="bi bi-check2-circle me-2"></i>Reset Password
                </button>
            </form>

            <p class="auth-footer-link">
                <a href="{{ route('password.request') }}">Request a new link</a> &nbsp;·&nbsp;
                <a href="{{ route('login') }}">Back to sign in</a>
            </p>
        </div>
    </div>
</div>

@endsection
