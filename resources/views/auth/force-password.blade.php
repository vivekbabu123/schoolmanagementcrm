@extends('layouts.auth')
@section('title', 'Set Your Password')

@section('content')

<div class="auth-split">
    <div class="auth-right" style="flex:1">
        <div class="auth-form-wrap">

            <div class="auth-brand auth-brand-mobile d-flex">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name-dark">{{ config('app.brand') }}</span>
            </div>

            <div class="auth-form-header">
                <h3 class="auth-form-title">Set your own password</h3>
                <p class="auth-form-sub">
                    Hi {{ $user->name }}, your account was set up with a password chosen by your institute.
                    Please choose a new one that only you know.
                </p>
            </div>

            @if($errors->any())
                <div class="auth-alert auth-alert-danger">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.force.update') }}">
                @csrf

                <div class="auth-field">
                    <label class="auth-label">Your Login ID</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-person-badge auth-input-icon"></i>
                        <input type="text" class="auth-input" value="{{ $user->username }}" readonly>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label">New Password</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-lock auth-input-icon"></i>
                        <input type="password" name="password" id="newPassword" class="auth-input"
                               placeholder="Min 8 characters" minlength="8" autocomplete="new-password" required autofocus>
                        <button type="button" class="auth-input-toggle" onclick="togglePass('newPassword',this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label">Confirm New Password</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-lock-fill auth-input-icon"></i>
                        <input type="password" name="password_confirmation" class="auth-input"
                               placeholder="Type it again" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>

                <button type="submit" class="auth-btn-primary">
                    <i class="bi bi-check2-circle me-2"></i>Save &amp; Continue
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="auth-footer-link">
                @csrf
                <button type="submit" class="btn btn-link p-0 text-decoration-none" style="font-size:inherit;color:inherit;">
                    Not you? Sign out
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const icon = btn.querySelector('i');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    icon.className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
@endpush
