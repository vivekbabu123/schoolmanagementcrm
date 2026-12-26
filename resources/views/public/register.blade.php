@extends('layouts.auth')
@section('title', 'Register Your Institute')

@section('content')

<div class="auth-split auth-split-register">

    {{-- ── LEFT PANEL ──────────────────────────────────────────────── --}}
    <div class="auth-left d-none d-lg-flex">
        <div class="auth-left-inner">

            <a href="{{ route('home') }}" class="auth-brand">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name">{{ config('app.brand') }}</span>
            </a>

            <div class="auth-left-headline">
                <h2>Start managing your<br>institute <span class="auth-highlight">today.</span></h2>
                <p>Free trial to start. No credit card needed. Goes live in 2 minutes.</p>
            </div>

            <div class="auth-features">
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-lightning-charge-fill"></i></div>
                    <div>
                        <div class="auth-feature-title">Setup in 2 minutes</div>
                        <div class="auth-feature-sub">Your institute goes live instantly after registration</div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="auth-feature-title">Every role gets a login</div>
                        <div class="auth-feature-sub">Teachers, students, parents and staff - parents are free</div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-shield-fill-check"></i></div>
                    <div>
                        <div class="auth-feature-title">Secure & isolated</div>
                        <div class="auth-feature-sub">Your data never mixes with other institutes</div>
                    </div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-gift-fill"></i></div>
                    <div>
                        <div class="auth-feature-title">Free to start</div>
                        <div class="auth-feature-sub">Try every feature before you pay</div>
                    </div>
                </div>
            </div>

            {{-- Stats --}}
            <div class="auth-stats">
                <div class="auth-stat">
                    <div class="auth-stat-val">{{ count(\App\Support\Modules::ALL) }}</div>
                    <div class="auth-stat-lbl">Modules</div>
                </div>
                <div class="auth-stat">
                    <div class="auth-stat-val">5</div>
                    <div class="auth-stat-lbl">Logins</div>
                </div>
                <div class="auth-stat">
                    <div class="auth-stat-val">2 min</div>
                    <div class="auth-stat-lbl">Sign-up</div>
                </div>
            </div>

        </div>
    </div>

    {{-- ── RIGHT PANEL: Form ──────────────────────────────────────── --}}
    <div class="auth-right auth-right-scroll">
        <div class="auth-form-wrap auth-form-wrap-lg">

            {{-- Mobile logo --}}
            <a href="{{ route('home') }}" class="auth-brand auth-brand-mobile d-flex d-lg-none">
                <div class="auth-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <span class="auth-brand-name-dark">{{ config('app.brand') }}</span>
            </a>

            <div class="auth-form-header">
                <h3 class="auth-form-title">Register Your Institute</h3>
                <p class="auth-form-sub">You'll be the admin — add teachers & students after setup</p>
            </div>

            @if($errors->any())
                <div class="auth-alert auth-alert-danger mb-3">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    <ul class="mb-0 ps-2 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}">
                @csrf

                {{-- Section: Institute --}}
                <div class="auth-section-label">
                    <i class="bi bi-building me-2"></i>Institute Details
                </div>

                <div class="auth-field">
                    <label class="auth-label">Institute / School Name <span class="text-danger">*</span></label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-building auth-input-icon"></i>
                        <input type="text" name="institute_name"
                               class="auth-input @error('institute_name') is-invalid @enderror"
                               value="{{ old('institute_name') }}"
                               placeholder="e.g. Sunrise Public School" required autofocus>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-sm-7">
                        <div class="auth-field">
                            <label class="auth-label">Institute Email <span class="text-danger">*</span></label>
                            <div class="auth-input-wrap">
                                <i class="bi bi-envelope auth-input-icon"></i>
                                <input type="email" name="institute_email"
                                       class="auth-input @error('institute_email') is-invalid @enderror"
                                       value="{{ old('institute_email') }}"
                                       placeholder="school@example.com" required>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-5">
                        <div class="auth-field">
                            <label class="auth-label">Phone</label>
                            <div class="auth-input-wrap">
                                <i class="bi bi-telephone auth-input-icon"></i>
                                <input type="text" name="institute_phone"
                                       class="auth-input @error('institute_phone') is-invalid @enderror"
                                       value="{{ old('institute_phone') }}"
                                       placeholder="Phone number">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section: Account --}}
                <div class="auth-section-label mt-2">
                    <i class="bi bi-person-circle me-2"></i>Your Admin Account
                </div>

                <div class="auth-field">
                    <label class="auth-label">Your Full Name <span class="text-danger">*</span></label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-person auth-input-icon"></i>
                        <input type="text" name="name"
                               class="auth-input @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="Your full name" required>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-label">Your Email Address <span class="text-danger">*</span></label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-envelope auth-input-icon"></i>
                        <input type="email" name="email"
                               class="auth-input @error('email') is-invalid @enderror"
                               value="{{ old('email') }}"
                               placeholder="you@example.com" required>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-sm-6">
                        <div class="auth-field">
                            <label class="auth-label">Password <span class="text-danger">*</span></label>
                            <div class="auth-input-wrap">
                                <i class="bi bi-lock auth-input-icon"></i>
                                <input type="password" name="password" id="regPass"
                                       class="auth-input @error('password') is-invalid @enderror"
                                       placeholder="Min 8 characters" required>
                                <button type="button" class="auth-input-toggle" onclick="togglePass('regPass',this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="auth-field">
                            <label class="auth-label">Confirm Password <span class="text-danger">*</span></label>
                            <div class="auth-input-wrap">
                                <i class="bi bi-lock-fill auth-input-icon"></i>
                                <input type="password" name="password_confirmation" id="regPass2"
                                       class="auth-input" placeholder="Repeat password" required>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="auth-btn-primary mt-2">
                    <i class="bi bi-rocket-takeoff me-2"></i>Register My Institute — It's Free
                </button>

            </form>

            <div class="auth-divider"><span>Already have an account?</span></div>

            <a href="{{ route('login') }}" class="auth-btn-secondary">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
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
    inp.type = inp.type === 'password' ? 'text' : 'password';
    icon.className = inp.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>
@endpush
