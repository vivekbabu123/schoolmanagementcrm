@extends('layouts.public')
@section('title', config('app.brand').' — Smart School Management Software')

@php
    $trialDays = optional($plans->firstWhere('is_default', true))->duration_days;
    $modules = collect(\App\Support\Modules::ALL)->map(fn ($m) => ['label' => $m[0], 'icon' => $m[1], 'text' => $m[2]]);
@endphp

@section('content')

{{-- ── HERO ──────────────────────────────────────────────────────── --}}
<section class="s-hero s-grid-bg">
    <div class="container">
        <div class="row align-items-center g-5">

            <div class="col-lg-6">
                <span class="s-pill"><i class="bi bi-stars"></i>Made in India for schools, colleges &amp; coaching</span>
                <h1 class="s-hero-title">
                    Manage Your<br>
                    <span class="s-blue">School, <span class="s-underline">College
                        <svg viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9 C 60 2, 140 2, 198 7" stroke="#f59e0b" stroke-width="4" fill="none" stroke-linecap="round"/></svg>
                    </span></span><br>
                    All in One Place.
                </h1>
                <p class="s-hero-sub">
                    Selfie attendance, fee collection, video lectures, exam results — everything runs from a single dashboard.
                    Up in 2 minutes{{ $trialDays ? ', free for '.$trialDays.' days' : '' }}.
                </p>
                <div class="s-hero-cta">
                    <a href="{{ route('register') }}" class="s-btn s-btn-primary s-btn-lg">Start for Free <i class="bi bi-arrow-right"></i></a>
                    <a href="{{ route('login') }}" class="s-btn s-btn-outline s-btn-lg"><i class="bi bi-box-arrow-in-right"></i>Sign In</a>
                </div>
                <div class="s-hero-stats">
                    <div class="s-hero-stat"><b>{{ count(\App\Support\Modules::ALL) }}</b><span>Modules</span></div>
                    <div class="s-hero-stat"><b>5</b><span>Logins</span></div>
                    <div class="s-hero-stat"><b>1-Click</b><span>Receipts</span></div>
                    <div class="s-hero-stat"><b>100%</b><span>Mobile</span></div>
                </div>
            </div>

            {{-- Dashboard preview (sample numbers, shown as an illustration) --}}
            <div class="col-lg-6 d-none d-lg-block">
                <div class="s-mock-wrap">
                    <div class="s-mock">
                        <div class="s-mock-bar"><span></span><span></span><span></span></div>
                        <div class="s-mock-head">
                            <h6>{{ config('app.brand') }} Dashboard</h6>
                            <div class="s-mock-search"><i class="bi bi-search"></i>Search</div>
                            <i class="bi bi-bell text-secondary"></i>
                            <span class="s-mock-avatar">A</span>
                        </div>
                        <div class="s-mock-body">
                            <div class="s-mock-card">
                                <h6>Analytics</h6>
                                <div class="s-mock-stats">
                                    <div class="s-mock-stat"><i class="bi bi-people"></i><b>1,240</b><span>Students</span></div>
                                    <div class="s-mock-stat"><i class="bi bi-person-video3"></i><b>86</b><span>Teachers</span></div>
                                    <div class="s-mock-stat"><i class="bi bi-graph-up-arrow"></i><b>₹2.4L</b><span>Collected</span></div>
                                    <div class="s-ring">
                                        <svg viewBox="0 0 36 36"><circle cx="18" cy="18" r="15.5" fill="none" stroke="#dbeafe" stroke-width="3.5"/><circle cx="18" cy="18" r="15.5" fill="none" stroke="#2563eb" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="91.5 97.4"/></svg>
                                        <div><b>94%</b><span>Attendance</span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="s-mock-grid">
                                <div class="s-mock-card">
                                    <h6>Selfie Attendance</h6>
                                    <div class="s-person"><span class="s-person-av">RS</span><div><b>Rahul Sharma</b><span>Class 10</span></div></div>
                                    <div class="s-person"><span class="s-person-av alt">PS</span><div><b>Priya Singh</b><span>Class 8</span></div></div>
                                    <div class="s-person"><span class="s-person-av">AK</span><div><b>Amit Kumar</b><span>Class 6</span></div></div>
                                </div>
                                <div class="s-mock-card">
                                    <h6>Fee Collection</h6>
                                    <div class="s-bars">
                                        @foreach([38, 22, 60, 30, 78, 46, 54, 34, 70, 40, 92, 58] as $h)<i style="height: {{ $h }}%"></i>@endforeach
                                    </div>
                                </div>
                                <div class="s-mock-card">
                                    <h6>Recent Activities</h6>
                                    <div class="s-activity"><div><b>Rahul Sharma</b><span>Class 10 — Fee Paid</span></div><span class="s-tag s-tag-green">Paid</span></div>
                                    <div class="s-activity"><div><b>Priya Singh</b><span>Leave approved</span></div><span class="s-tag s-tag-green">Done</span></div>
                                    <div class="s-activity"><div><b>Ravi Patel</b><span>Result Uploaded</span></div><span class="s-tag s-tag-blue">New</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="s-float s-float-score"><i class="bi bi-bullseye"></i>Quiz Score: 89%<div class="s-progress"><span></span></div></div>
                    <div class="s-float s-float-icon one"><i class="bi bi-mortarboard-fill"></i></div>
                    <div class="s-float s-float-icon two"><i class="bi bi-calendar2-check"></i></div>
                    <div class="s-float s-float-bell"><i class="bi bi-bell-fill"></i>3 Fee Reminders Sent</div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ── BUILT FOR ─────────────────────────────────────────────────── --}}
<div class="s-strip">
    <div class="container s-strip-inner">
        <span class="s-strip-label">Built for</span>
        @foreach(['bi-building' => 'Schools', 'bi-mortarboard' => 'Colleges', 'bi-journal-bookmark' => 'Coaching Centres', 'bi-bank' => 'Universities'] as $icon => $name)
            <span class="s-strip-item"><i class="bi {{ $icon }}"></i>{{ $name }}</span>
        @endforeach
    </div>
</div>

{{-- ── FEATURES ──────────────────────────────────────────────────── --}}
<section class="s-section" id="features">
    <div class="container">
        <div class="s-head">
            <span class="s-eyebrow"><i class="bi bi-grid-3x3-gap-fill"></i>Features</span>
            <h2 class="s-title">Everything Your Institute Needs, <span class="s-blue">Ready on Day One</span></h2>
            <p class="s-sub">Students, teachers, parents and staff, plus {{ $modules->count() }} modules you can switch on or off for your school.</p>
        </div>
        <div class="row g-3">
            @foreach([
                ['bi-person-vcard', 'Students & Admissions', 'One form admits the student and creates the parent login. Admission numbers are given automatically.'],
                ['bi-people', 'Teachers & Staff', 'Teachers with subjects and class teacher duty, employees with designations, each with their own login.'],
                ['bi-diagram-3', 'Classes & Sections', 'Add Nursery to Class 12 in one click, then assign class teachers.'],
            ] as [$icon, $label, $text])
                <div class="col-md-6 col-lg-4">
                    <div class="s-card"><div class="s-icon"><i class="bi {{ $icon }}"></i></div><h3>{{ $label }}</h3><p>{{ $text }}</p></div>
                </div>
            @endforeach
            @foreach($modules as $m)
                <div class="col-md-6 col-lg-4">
                    <div class="s-card">
                        <div class="s-icon {{ $loop->even ? '' : 'orange' }}"><i class="bi {{ $m['icon'] }}"></i></div>
                        <h3>{{ $m['label'] }}</h3>
                        <p>{{ $m['text'] }}.</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── HOW IT WORKS ──────────────────────────────────────────────── --}}
<section class="s-section s-section-white" id="how-it-works">
    <div class="container">
        <div class="s-head">
            <span class="s-eyebrow"><i class="bi bi-lightning-charge-fill"></i>How It Works</span>
            <h2 class="s-title">Ready in <span class="s-blue">3 Simple Steps</span></h2>
            <p class="s-sub">No technical knowledge needed. A setup checklist on your dashboard guides you.</p>
        </div>
        <div class="row g-4">
            @foreach([
                ['Register your institute', 'Enter your institute name and contact details. It takes about 2 minutes.'],
                ['Add classes and people', 'Create standard classes in one click, then add teachers, students and staff.'],
                ['Run your school', 'Mark attendance, collect fees with printed receipts, publish results and notices.'],
            ] as $i => [$title, $text])
                <div class="col-md-4">
                    <div class="s-step">
                        <div class="s-step-num">{{ $i + 1 }}</div>
                        <h5 class="fw-bold">{{ $title }}</h5>
                        <p class="text-secondary mb-0">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── ROLES ─────────────────────────────────────────────────────── --}}
<section class="s-section" id="roles">
    <div class="container">
        <div class="s-head">
            <span class="s-eyebrow"><i class="bi bi-person-badge"></i>5 Logins</span>
            <h2 class="s-title">A Dashboard for <span class="s-blue">Everyone</span></h2>
            <p class="s-sub">Each person signs in with email, mobile number or login ID and sees only what is meant for them.</p>
        </div>
        <div class="row g-3 justify-content-center">
            @foreach([
                ['bi-person-gear', 'Admin', ['Add classes, teachers and students', 'Collect fees and pay salaries', 'Reports and defaulter lists']],
                ['bi-person-video3', 'Teacher', ['Mark class attendance', 'Enter exam marks', 'Share videos, notes and quizzes']],
                ['bi-mortarboard', 'Student', ['Timetable and notices', 'Fees and results', 'Videos, notes and quizzes']],
                ['bi-people', 'Parent', ['Child\'s attendance', 'Fee status and receipts', 'Results and teacher tasks']],
                ['bi-briefcase', 'Employee', ['Selfie attendance', 'Salary slips', 'Leave requests']],
            ] as [$icon, $title, $items])
                <div class="col-md-6 col-lg-4">
                    <div class="s-card s-role">
                        <div class="s-icon {{ $loop->odd ? '' : 'orange' }}"><i class="bi {{ $icon }}"></i></div>
                        <h3>{{ $title }}</h3>
                        <ul>
                            @foreach($items as $item)<li><i class="bi bi-check-circle-fill"></i>{{ $item }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── WHY US ────────────────────────────────────────────────────── --}}
<section class="s-section s-section-white">
    <div class="container">
        <div class="s-head">
            <span class="s-eyebrow"><i class="bi bi-patch-check-fill"></i>Why {{ config('app.brand') }}</span>
            <h2 class="s-title">Made for How <span class="s-blue">Indian Schools</span> Work</h2>
        </div>
        <div class="row g-3">
            @foreach([
                ['bi-receipt', 'Fees without the headache', 'Printed receipts with your logo, bank and UPI details, late fines added automatically, and a defaulter list in one click.'],
                ['bi-phone', 'Parents stay informed', 'Admit a student and the parent login is created from the same form. Parents see attendance, fees and results on their phone.'],
                ['bi-headset', 'Local support, real people', 'We set up your school with you and train your staff. Call us directly - no ticket queue.'],
            ] as [$icon, $title, $text])
                <div class="col-md-4">
                    <div class="s-card"><div class="s-icon {{ $loop->iteration === 2 ? 'orange' : '' }}"><i class="bi {{ $icon }}"></i></div><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── PRICING (from the SuperAdmin's plans) ─────────────────────── --}}
<section class="s-section" id="pricing">
    <div class="container">
        <div class="s-head">
            <span class="s-eyebrow"><i class="bi bi-tag-fill"></i>Pricing</span>
            <h2 class="s-title">Simple &amp; <span class="s-blue">Transparent</span> Pricing</h2>
            <p class="s-sub">Start with a free trial, then pick the plan that fits your school.</p>
        </div>
        <div class="row g-4 justify-content-center">
            @foreach($plans as $plan)
                @php
                    $featured = $plans->count() > 1 && $loop->last && ! $plan->is_default;
                    $free = $plan->price !== null && (float) $plan->price === 0.0;
                    $mods = collect($plan->moduleKeys())->map(fn ($k) => \App\Support\Modules::label($k));
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="s-card s-price {{ $featured ? 's-price-featured' : '' }}">
                        @if($featured)<span class="s-price-tag">Full features</span>@endif
                        <div class="s-price-name">{{ $plan->name }}</div>
                        <div class="s-price-amount">
                            @if($plan->price === null) Custom
                            @elseif($free) ₹0 <small>{{ $plan->duration_days ? 'for '.$plan->duration_days.' days' : '' }}</small>
                            @else ₹{{ number_format((float) $plan->price) }} <small>{{ $plan->periodLabel() }}</small>
                            @endif
                        </div>
                        <p class="mb-0">{{ $plan->description }}</p>
                        <ul>
                            <li><i class="bi bi-check-circle-fill"></i>{{ $plan->max_students === null ? 'Unlimited' : 'Up to '.$plan->max_students }} students</li>
                            <li><i class="bi bi-check-circle-fill"></i>{{ $plan->max_staff === null ? 'Unlimited' : 'Up to '.$plan->max_staff }} staff (teachers + employees)</li>
                            <li><i class="bi bi-check-circle-fill"></i>Parent logins free</li>
                            @foreach($mods->take(6) as $m)<li><i class="bi bi-check-circle-fill"></i>{{ $m }}</li>@endforeach
                            @if($mods->count() > 6)<li><i class="bi bi-plus-circle-fill"></i>{{ $mods->count() - 6 }} more modules</li>@endif
                        </ul>
                        <a href="{{ route('register') }}" class="s-btn {{ $featured || $free ? 's-btn-primary' : 's-btn-outline' }} w-100">
                            {{ $free ? 'Start Free Trial' : 'Get Started' }}
                        </a>
                    </div>
                </div>
            @endforeach
            <div class="col-md-6 col-lg-4">
                <div class="s-card s-price">
                    <div class="s-price-name">Bigger school?</div>
                    <div class="s-price-amount">Let's talk</div>
                    <p class="mb-0">More students, several branches, or a special requirement - we'll suggest the right plan.</p>
                    <ul>
                        <li><i class="bi bi-check-circle-fill"></i>Free setup with your data</li>
                        <li><i class="bi bi-check-circle-fill"></i>Staff training at your school</li>
                        <li><i class="bi bi-check-circle-fill"></i>Direct phone support</li>
                    </ul>
                    @if(config('app.support_phone'))
                        <a href="tel:{{ preg_replace('/\D+/', '', config('app.support_phone')) }}" class="s-btn s-btn-outline w-100"><i class="bi bi-telephone"></i>Call {{ config('app.support_phone') }}</a>
                    @elseif(config('app.support_email'))
                        <a href="mailto:{{ config('app.support_email') }}" class="s-btn s-btn-outline w-100"><i class="bi bi-envelope"></i>Email us</a>
                    @else
                        <a href="{{ route('register') }}" class="s-btn s-btn-outline w-100">Register &amp; we'll call you</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── CTA ───────────────────────────────────────────────────────── --}}
<section class="pb-5">
    <div class="container">
        <div class="s-cta">
            <h2 class="mb-3">Take Your Institute Digital — Starting Today</h2>
            <p class="mb-4 fs-5">Register in 2 minutes - classes, staff and students can be set up the same day.</p>
            <div class="s-hero-cta">
                <a href="{{ route('register') }}" class="s-btn s-btn-white s-btn-lg">Get Started for Free <i class="bi bi-arrow-right"></i></a>
                <a href="{{ route('login') }}" class="s-btn s-btn-ghost-light s-btn-lg"><i class="bi bi-box-arrow-in-right"></i>Sign In</a>
            </div>
        </div>
    </div>
</section>

@endsection
