@extends('layouts.auth')
@section('title', 'Verify Your Email')

@section('content')
<div class="auth-split">

    <div class="auth-left d-none d-lg-flex">
        <div class="auth-left-inner">
            <a href="{{ route('home') }}" class="auth-brand">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name">{{ config('app.brand') }}</span>
            </a>
            <div class="auth-left-headline">
                <h2>Almost there.</h2>
                <p>Just a couple of quick checks before your institute goes live.</p>
            </div>
        </div>
    </div>

    <div class="auth-right">
        <div class="auth-form-wrap">

            <a href="{{ route('home') }}" class="auth-brand auth-brand-mobile d-flex d-lg-none">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name-dark">{{ config('app.brand') }}</span>
            </a>

            @if(session('success'))
                <div class="auth-alert auth-alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                </div>
            @endif

            @if(! $user->hasVerifiedEmail())
                <div class="auth-form-header">
                    <h3 class="auth-form-title">Verify your email</h3>
                    <p class="auth-form-sub">
                        We sent a verification link and a 6-digit code to <strong>{{ $user->email }}</strong>.
                        Click the link, or enter the code below.
                    </p>
                </div>

                @if($errors->any())
                    <div class="auth-alert auth-alert-danger">
                        <i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.verify-otp') }}">
                    @csrf
                    <div class="auth-field">
                        <label class="auth-label">Verification Code</label>
                        <div class="auth-input-wrap">
                            <i class="bi bi-shield-lock auth-input-icon"></i>
                            <input type="text" name="code" class="auth-input" placeholder="6-digit code"
                                   inputmode="numeric" pattern="[0-9]*" maxlength="6" autofocus required>
                        </div>
                    </div>
                    <button type="submit" class="auth-btn-primary">
                        <i class="bi bi-check2-circle me-2"></i>Verify Code
                    </button>
                </form>

                <div class="auth-divider"><span>Didn't get it?</span></div>

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="auth-btn-secondary w-100">
                        <i class="bi bi-envelope-paper me-2"></i>Resend Link &amp; Code
                    </button>
                </form>
            @elseif($user->institute && ! $user->institute->isActive())
                <div class="auth-form-header">
                    <h3 class="auth-form-title">Pending approval</h3>
                    <p class="auth-form-sub">
                        <i class="bi bi-check-circle-fill text-success me-1"></i>Your email is verified.<br><br>
                        <strong>{{ $user->institute->name }}</strong> is waiting for approval from our team.
                        We'll email you as soon as it's ready — usually within a day.
                    </p>
                </div>
            @endif

            <div class="auth-divider"><span>Wrong account?</span></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="auth-btn-secondary w-100">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </button>
            </form>

        </div>
    </div>

</div>
@endsection
