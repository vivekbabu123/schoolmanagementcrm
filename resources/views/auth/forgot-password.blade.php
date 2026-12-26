@extends('layouts.auth')
@section('title', 'Forgot Password')

@section('content')

<div class="auth-split">
    <div class="auth-right" style="flex:1">
        <div class="auth-form-wrap">

            <a href="{{ route('home') }}" class="auth-brand auth-brand-mobile d-flex">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name-dark">{{ config('app.brand') }}</span>
            </a>

            <div class="auth-form-header">
                <h3 class="auth-form-title">Forgot your password?</h3>
                <p class="auth-form-sub">Enter your account email and we'll send you a link to set a new password.</p>
            </div>

            @if($errors->any())
                <div class="auth-alert auth-alert-danger">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}
                </div>
            @endif

            @if(session('success'))
                <div class="auth-alert auth-alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="auth-field">
                    <label class="auth-label">Email Address</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-envelope auth-input-icon"></i>
                        <input type="email" name="email" class="auth-input" value="{{ old('email') }}"
                               placeholder="you@example.com" required autofocus>
                    </div>
                </div>

                <button type="submit" class="auth-btn-primary">
                    <i class="bi bi-send me-2"></i>Send Reset Link
                </button>
            </form>

            <p class="auth-form-sub mt-4 mb-0 small">
                <i class="bi bi-info-circle me-1"></i>
                Students, parents and staff without access to their email can ask their institute admin to reset the password.
            </p>

            <p class="auth-footer-link">
                <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a>
            </p>
        </div>
    </div>
</div>

@endsection
