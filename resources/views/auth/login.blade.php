@extends('layouts.auth')
@section('title', 'Sign In')

@section('content')

<div class="auth-split">

    {{-- ── LEFT PANEL: Branding ──────────────────────────────────── --}}
    <div class="auth-left d-none d-lg-flex">
        <div class="auth-left-inner">

            {{-- Logo --}}
            <a href="{{ route('home') }}" class="auth-brand">
                <div class="auth-brand-icon">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <span class="auth-brand-name">{{ config('app.brand') }}</span>
            </a>

            {{-- Headline --}}
            <div class="auth-left-headline">
                <h2>Everything your institute<br>needs in one place.</h2>
                <p>From student management to exam results — run your entire operation from a single, powerful dashboard.</p>
            </div>

            {{-- Features --}}
            <div class="auth-features">
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="auth-feature-title">Multi-role access</div>
                        <div class="auth-feature-sub">Admin, Teacher, Student, Employee — all in one</div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-camera-fill"></i></div>
                    <div>
                        <div class="auth-feature-title">Selfie attendance</div>
                        <div class="auth-feature-sub">Facial-proof attendance with photo capture</div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-shield-fill-check"></i></div>
                    <div>
                        <div class="auth-feature-title">Fully secure & private</div>
                        <div class="auth-feature-sub">Each institute's data is completely isolated</div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <div class="auth-feature-title">Real-time analytics</div>
                        <div class="auth-feature-sub">Charts, reports and insights at a glance</div>
                    </div>
                </div>
            </div>

            {{-- Highlight (real features, no invented reviews) --}}
            <div class="auth-testimonial">
                <div class="auth-testimonial-stars">
                    <i class="bi bi-patch-check-fill"></i>
                </div>
                <p class="auth-testimonial-text">Fees, attendance, results and parent logins - your whole school in one app, on any phone.</p>
                <div class="auth-testimonial-author">
                    <div class="auth-testimonial-avatar"><i class="bi bi-mortarboard-fill"></i></div>
                    <div>
                        <div class="auth-testimonial-name">{{ config('app.brand') }}</div>
                        <div class="auth-testimonial-role">School Management Software</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- ── RIGHT PANEL: Form ──────────────────────────────────────── --}}
    <div class="auth-right">
        <div class="auth-form-wrap">

            {{-- Mobile logo --}}
            <a href="{{ route('home') }}" class="auth-brand auth-brand-mobile d-flex d-lg-none">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name-dark">{{ config('app.brand') }}</span>
            </a>

            <div class="auth-form-header">
                <h3 class="auth-form-title">Welcome back</h3>
                <p class="auth-form-sub">Sign in to your institute dashboard</p>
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

            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="auth-field">
                    <label class="auth-label">Email, Login ID or Mobile</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-person auth-input-icon"></i>
                        <input type="text" name="login" class="auth-input @error('login') is-invalid @enderror"
                               value="{{ old('login') }}" placeholder="you@example.com / RPS-1001 / 98765 43210"
                               autocomplete="username" autocapitalize="off" spellcheck="false" required autofocus>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label">Password</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-lock auth-input-icon"></i>
                        <input type="password" name="password" id="loginPassword"
                               class="auth-input" placeholder="Your password" required>
                        <button type="button" class="auth-input-toggle" onclick="togglePass('loginPassword',this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <label class="auth-remember">
                        <input type="checkbox" name="remember" class="auth-check">
                        <span>Remember me</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
                </div>

                <button type="submit" class="auth-btn-primary">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Dashboard
                </button>

            </form>

            <div class="auth-divider"><span>New to {{ config('app.brand') }}?</span></div>

            <a href="{{ route('register') }}" class="auth-btn-secondary">
                <i class="bi bi-building-add me-2"></i>Register Your Institute Free
            </a>

            <p class="auth-footer-link">
                <a href="{{ route('home') }}"><i class="bi bi-arrow-left me-1"></i>Back to homepage</a>
            </p>

        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
@endpush
