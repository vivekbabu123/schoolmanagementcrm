@extends('layouts.public')
@section('title', 'EduSaaS — Smart Institute Management Platform')

@section('content')

{{-- ── HERO ──────────────────────────────────────────────────────── --}}
<section class="hero-section">
    <div class="hero-mesh"></div>
    <div class="hero-blob hero-blob-1"></div>
    <div class="hero-blob hero-blob-2"></div>
    <div class="hero-blob hero-blob-3"></div>

    <div class="container hero-container">
        <div class="row align-items-center g-5 min-vh-hero">

            {{-- Left --}}
            <div class="col-lg-6">
                <div class="hero-badge">
                    <span class="hero-badge-dot"></span>
                    India's #1 Institute Management Platform
                </div>
                <h1 class="hero-title">
                    Manage Your<br>
                    <span class="hero-title-gradient">School, College</span><br>
                    <span class="hero-title-accent">All in One Place.</span>
                </h1>
                <p class="hero-subtitle">
                    Selfie attendance, fee collection, video lectures, exam results —
                    everything runs from a single dashboard. Up in 2 minutes, free forever.
                </p>
                <div class="hero-cta-row">
                    <a href="{{ route('register') }}" class="hero-btn-primary">
                        <i class="bi bi-rocket-takeoff-fill"></i>Start for Free
                    </a>
                    <a href="{{ route('login') }}" class="hero-btn-ghost">
                        <i class="bi bi-box-arrow-in-right"></i>Sign In
                    </a>
                </div>
                <div class="hero-stats-glass">
                    <div class="hero-stat-item">
                        <span class="hero-stat-num">500+</span>
                        <span class="hero-stat-label">Institutes</span>
                    </div>
                    <div class="hero-stat-sep"></div>
                    <div class="hero-stat-item">
                        <span class="hero-stat-num">50K+</span>
                        <span class="hero-stat-label">Students</span>
                    </div>
                    <div class="hero-stat-sep"></div>
                    <div class="hero-stat-item">
                        <span class="hero-stat-num">5K+</span>
                        <span class="hero-stat-label">Teachers</span>
                    </div>
                    <div class="hero-stat-sep"></div>
                    <div class="hero-stat-item">
                        <span class="hero-stat-num">99.9%</span>
                        <span class="hero-stat-label">Uptime</span>
                    </div>
                </div>
            </div>

            {{-- Right: 3D Dashboard Card --}}
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-3d-wrap">
                    <div class="hero-3d-card" id="heroCard">
                        <div class="hero-3d-topbar">
                            <div class="win-dot win-dot-red"></div>
                            <div class="win-dot win-dot-yellow"></div>
                            <div class="win-dot win-dot-green"></div>
                            <span class="hero-3d-topbar-label"><i class="bi bi-mortarboard-fill me-1"></i>EduSaaS Dashboard</span>
                        </div>
                        <div class="hero-3d-stats">
                            <div class="hero-mini-stat">
                                <div class="hero-mini-icon hmi-green"><i class="bi bi-mortarboard"></i></div>
                                <div class="hero-mini-val">1,240</div>
                                <div class="hero-mini-lbl">Students</div>
                            </div>
                            <div class="hero-mini-stat">
                                <div class="hero-mini-icon hmi-blue"><i class="bi bi-person-workspace"></i></div>
                                <div class="hero-mini-val">86</div>
                                <div class="hero-mini-lbl">Teachers</div>
                            </div>
                            <div class="hero-mini-stat">
                                <div class="hero-mini-icon hmi-gold"><i class="bi bi-cash-coin"></i></div>
                                <div class="hero-mini-val">₹2.4L</div>
                                <div class="hero-mini-lbl">Collected</div>
                            </div>
                            <div class="hero-mini-stat">
                                <div class="hero-mini-icon hmi-teal"><i class="bi bi-calendar-check"></i></div>
                                <div class="hero-mini-val">94%</div>
                                <div class="hero-mini-lbl">Attendance</div>
                            </div>
                        </div>
                        <div class="hero-chart-row">
                            <span class="hero-chart-label">Fee Collection — June 2026</span>
                            <div class="hero-chart-bars" id="heroBars">
                                @foreach([55,72,88,64,95,81,70,90,60,85,75,92] as $h)
                                <div class="hero-bar" data-h="{{ $h }}"></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="hero-3d-list">
                            @foreach([
                                ['A','Rahul Sharma','Class 10 — Fee Paid','hls-paid','Paid'],
                                ['P','Priya Singh','Class 8 — Leave Approved','hls-ok','Approved'],
                                ['R','Ravi Patel','Exam Result Uploaded','hls-new','New'],
                            ] as $r)
                            <div class="hero-list-row">
                                <div class="hero-list-av {{ $r[3] }}">{{ $r[0] }}</div>
                                <div class="hero-list-info">
                                    <div class="hero-list-name">{{ $r[1] }}</div>
                                    <div class="hero-list-sub">{{ $r[2] }}</div>
                                </div>
                                <span class="hero-list-badge hero-list-badge-{{ $r[4] }}">{{ $r[4] }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="hero-float hero-float-1"><i class="bi bi-camera-fill"></i><span>Selfie Attendance</span></div>
                    <div class="hero-float hero-float-2"><i class="bi bi-patch-check-fill"></i><span>Quiz Score: 89%</span></div>
                    <div class="hero-float hero-float-3"><i class="bi bi-bell-fill"></i><span>3 Fee Reminders Sent</span></div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ── TRUSTED STRIP ────────────────────────────────────────────── --}}
<div class="trusted-strip">
    <div class="container">
        <div class="trusted-inner">
            <span class="trusted-label-new">Trusted by</span>
            @foreach(['Sunrise Public School','Bright Future Academy','Star Coaching Center','City College of Arts','Modern International School'] as $name)
                <span class="trusted-badge"><i class="bi bi-building me-1"></i>{{ $name }}</span>
            @endforeach
        </div>
    </div>
</div>

{{-- ── STATS COUNTERS ───────────────────────────────────────────── --}}
<section class="stats-section">
    <div class="container">
        <div class="stat-counter-grid">
            <div class="stat-counter-item">
                <span class="stat-counter-icon"><i class="bi bi-building-check"></i></span>
                <span class="stat-counter-num">500+</span>
                <span class="stat-counter-lbl">Institutes Registered</span>
            </div>
            <div class="stat-counter-item">
                <span class="stat-counter-icon"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="stat-counter-num">50,000+</span>
                <span class="stat-counter-lbl">Active Students</span>
            </div>
            <div class="stat-counter-item">
                <span class="stat-counter-icon"><i class="bi bi-cash-stack"></i></span>
                <span class="stat-counter-num">₹10Cr+</span>
                <span class="stat-counter-lbl">Fees Processed</span>
            </div>
            <div class="stat-counter-item">
                <span class="stat-counter-icon"><i class="bi bi-shield-check-fill"></i></span>
                <span class="stat-counter-num">99.9%</span>
                <span class="stat-counter-lbl">Platform Uptime</span>
            </div>
        </div>
    </div>
</section>

{{-- ── FEATURE BENTO GRID ───────────────────────────────────────── --}}
<section class="showcase-section" id="features">
    <div class="showcase-glow showcase-glow-1"></div>
    <div class="showcase-glow showcase-glow-2"></div>

    <div class="container">
        <div class="text-center mb-5">
            <div class="showcase-badge mb-3"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Key Features</div>
            <h2 class="showcase-title">Everything Your Institute Needs</h2>
            <p class="showcase-subtitle">One platform. Every module built and ready. School, college, or coaching center.</p>
        </div>

        {{-- Row 1: Wide + Narrow --}}
        <div class="bento-grid mb-3">

            {{-- Large: Student + Selfie attendance --}}
            <div class="bento-card bento-span-7">
                <div class="bento-icon bi-green"><i class="bi bi-people-fill"></i></div>
                <h5 class="bento-title">Student & Teacher Management</h5>
                <p class="bento-desc">Complete profiles — admissions, documents, class history, and records all in one secure dashboard. Add unlimited users with role-based access.</p>
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    <span class="bento-tag">Admissions</span>
                    <span class="bento-tag">Documents</span>
                    <span class="bento-tag">Profiles</span>
                </div>
            </div>

            {{-- Camera attendance --}}
            <div class="bento-card bento-span-5">
                <div class="bento-icon bi-blue"><i class="bi bi-camera-fill"></i></div>
                <h5 class="bento-title">Selfie Attendance</h5>
                <p class="bento-desc">Facial-proof attendance with live camera capture. Photo stored securely. Teachers, students, and employees — all in one flow.</p>
                <span class="bento-tag">Innovation</span>
            </div>

        </div>

        {{-- Row 2: 3 equal --}}
        <div class="bento-grid mb-3">

            <div class="bento-card bento-span-4">
                <div class="bento-icon bi-gold"><i class="bi bi-receipt-cutoff"></i></div>
                <h5 class="bento-title">Fee Management</h5>
                <p class="bento-desc">Class-wise fee structures, one-click payment recording, digital receipts, and overdue tracking with automated reminders.</p>
                <span class="bento-tag">Finance</span>
            </div>

            <div class="bento-card bento-span-4">
                <div class="bento-icon bi-purple"><i class="bi bi-camera-video-fill"></i></div>
                <h5 class="bento-title">Video Lectures</h5>
                <p class="bento-desc">Teachers upload recorded lessons. Students access them anytime, organised by subject and class with full playback control.</p>
                <span class="bento-tag">Learning</span>
            </div>

            <div class="bento-card bento-span-4">
                <div class="bento-icon bi-red"><i class="bi bi-bar-chart-fill"></i></div>
                <h5 class="bento-title">Exams & Results</h5>
                <p class="bento-desc">Schedule exams, enter subject-wise marks, and auto-generate result cards for every student instantly.</p>
                <span class="bento-tag">Academic</span>
            </div>

        </div>

        {{-- Row 3: Stats + Wide --}}
        <div class="bento-grid mb-3">

            <div class="bento-card bento-span-3">
                <div class="bento-big-num">6</div>
                <div class="bento-big-lbl">Role-Based<br>Dashboards</div>
                <p class="bento-desc mt-3">Admin, Teacher, Student, Employee, Parent — each isolated and secure.</p>
            </div>

            <div class="bento-card bento-span-5">
                <div class="bento-icon bi-amber"><i class="bi bi-wallet2"></i></div>
                <h5 class="bento-title">Salary Management</h5>
                <p class="bento-desc">Process monthly salaries for teaching and non-teaching staff. Generate digital payslips, track history, and handle attendance-based deductions.</p>
                <span class="bento-tag">HR</span>
            </div>

            <div class="bento-card bento-span-4">
                <div class="bento-icon bi-teal"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                <h5 class="bento-title">Study Materials</h5>
                <p class="bento-desc">Teachers share PDFs, notes, and presentations. Students download class-specific resources. Verified document storage.</p>
                <span class="bento-tag">Learning</span>
            </div>

        </div>

        {{-- Row 4: Wide + Stats --}}
        <div class="bento-grid">

            <div class="bento-card bento-span-8">
                <div class="bento-icon bi-indigo"><i class="bi bi-shield-check-fill"></i></div>
                <h5 class="bento-title">Multi-Institute, Role-Based Access & Analytics</h5>
                <p class="bento-desc">One Super Admin can manage multiple schools or colleges — each institute fully isolated with its own data. Real-time dashboards give you attendance trends, fee health, and performance insights. Parents, students, and staff each get their own secure portal.</p>
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    <span class="bento-tag">Multi-tenant</span>
                    <span class="bento-tag">Analytics</span>
                    <span class="bento-tag">Parent Portal</span>
                    <span class="bento-tag">Secure</span>
                </div>
            </div>

            <div class="bento-card bento-span-4">
                <div class="bento-big-num">2min</div>
                <div class="bento-big-lbl">Setup Time</div>
                <p class="bento-desc mt-3">Register, add your team, and start managing. No technical knowledge required.</p>
                <a href="{{ route('register') }}" class="hero-btn-primary mt-3 d-inline-flex">
                    <i class="bi bi-rocket-takeoff-fill"></i>Start Now
                </a>
            </div>

        </div>
    </div>
</section>

{{-- ── FULL FEATURES ────────────────────────────────────────────── --}}
<section class="py-6 full-feat-section" id="all-features">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge-army mb-3"><i class="bi bi-list-check me-1"></i> Complete Feature List</span>
            <h2 class="section-title-army">Every Module, Built & Ready</h2>
            <p class="section-subtitle-army">Nothing to configure — all modules are live from day one.</p>
        </div>

        <h5 class="feature-group-title"><i class="bi bi-book-half me-2"></i>Academic Management</h5>
        <div class="row g-3 mb-4">
            @foreach([
                ['feat-icon-green','bi-people-fill','Student Management','Complete student profiles — admission records, documents, and class history all in one place.'],
                ['feat-icon-green','bi-person-workspace','Teacher Management','Manage teacher profiles, assigned subjects, and classes with ease from a central panel.'],
                ['feat-icon-green','bi-clipboard2-check-fill','Admission Management','Online admission forms, document uploads, and approval workflows — fully paperless.'],
                ['feat-icon-green','bi-calendar-check-fill','Attendance Tracking','Mark daily attendance digitally with selfie proof. Parents receive instant notifications.'],
                ['feat-icon-green','bi-table','Classes & Timetable','Organise classes, sections, subjects, and timetables in a structured, searchable format.'],
                ['feat-icon-green','bi-bar-chart-fill','Exams & Results','Schedule exams, enter marks, and auto-generate report cards for every student.'],
            ] as $f)
            <div class="col-md-6 col-lg-4">
                <div class="feat-card h-100">
                    <div class="feat-icon {{ $f[0] }}"><i class="bi {{ $f[1] }}"></i></div>
                    <h6 class="feat-title">{{ $f[2] }}</h6>
                    <p class="feat-desc">{{ $f[3] }}</p>
                </div>
            </div>
            @endforeach
        </div>

        <h5 class="feature-group-title"><i class="bi bi-laptop me-2"></i>Digital Learning</h5>
        <div class="row g-3 mb-4">
            @foreach([
                ['feat-icon-khaki','bi-camera-video-fill','Video Lectures','Teachers upload recorded lessons; students watch anytime, organised by subject and class.'],
                ['feat-icon-khaki','bi-patch-question-fill','Online Quiz','Create MCQ quizzes with auto-grading and instant results. Track student performance.'],
                ['feat-icon-khaki','bi-journal-bookmark-fill','Homework Assignment','Assign homework with deadlines, track submissions, and review work — all online.'],
                ['feat-icon-khaki','bi-file-earmark-pdf-fill','Study Material','Teachers share PDFs, notes, and presentations; students download class-specific materials.'],
                ['feat-icon-khaki','bi-megaphone-fill','Notice Board','Publish institute-wide or class-specific notices visible to teachers, students, and parents.'],
                ['feat-icon-khaki','bi-chat-dots-fill','Communication','Direct messaging between teachers, students, and parents with SMS and email notifications.'],
            ] as $f)
            <div class="col-md-6 col-lg-4">
                <div class="feat-card h-100">
                    <div class="feat-icon {{ $f[0] }}"><i class="bi {{ $f[1] }}"></i></div>
                    <h6 class="feat-title">{{ $f[2] }}</h6>
                    <p class="feat-desc">{{ $f[3] }}</p>
                </div>
            </div>
            @endforeach
        </div>

        <h5 class="feature-group-title"><i class="bi bi-cash-coin me-2"></i>Finance Management</h5>
        <div class="row g-3 mb-4">
            @foreach([
                ['feat-icon-gold','bi-receipt-cutoff','Fee Management','Set class-wise fee structures, record payments, generate receipts, and track outstanding dues.'],
                ['feat-icon-gold','bi-wallet2','Teacher Salary','Process monthly salaries, generate payslips, and maintain a full payment history.'],
                ['feat-icon-gold','bi-briefcase-fill','Employee Salary','Manage non-teaching staff payroll with attendance-based deductions and automated payslips.'],
                ['feat-icon-gold','bi-graph-up-arrow','Financial Reports','Monthly income, expenses, and fee collection reports with visual analytics dashboards.'],
                ['feat-icon-gold','bi-file-earmark-text-fill','Expense Tracking','Record every institute expense with full audit trail.'],
                ['feat-icon-gold','bi-bell-fill','Fee Reminders','Automated SMS and WhatsApp reminders to parents before and after fee due dates.'],
            ] as $f)
            <div class="col-md-6 col-lg-4">
                <div class="feat-card h-100">
                    <div class="feat-icon {{ $f[0] }}"><i class="bi {{ $f[1] }}"></i></div>
                    <h6 class="feat-title">{{ $f[2] }}</h6>
                    <p class="feat-desc">{{ $f[3] }}</p>
                </div>
            </div>
            @endforeach
        </div>

        <h5 class="feature-group-title"><i class="bi bi-people me-2"></i>HR & People Management</h5>
        <div class="row g-3">
            @foreach([
                ['feat-icon-teal','bi-person-badge-fill','Employee HR','Designation, department, joining date, and employee documents — complete HR records.'],
                ['feat-icon-teal','bi-people-fill','Parent Portal','Parents check attendance, fees, results, and homework status anytime, anywhere.'],
                ['feat-icon-teal','bi-shield-check','Role-Based Access','6 secure dashboards — SuperAdmin, Admin, Teacher, Student, Employee, Parent.'],
                ['feat-icon-teal','bi-building-check','Multi-Institute','One Super Admin manages multiple schools or colleges. Each institute remains fully isolated.'],
                ['feat-icon-teal','bi-phone-fill','Mobile Friendly','Works perfectly on any device — phones, tablets, and desktops.'],
                ['feat-icon-teal','bi-bar-chart-line-fill','Analytics & Reports','Performance insights, attendance trends, and financial health at a glance.'],
            ] as $f)
            <div class="col-md-6 col-lg-4">
                <div class="feat-card h-100">
                    <div class="feat-icon {{ $f[0] }}"><i class="bi {{ $f[1] }}"></i></div>
                    <h6 class="feat-title">{{ $f[2] }}</h6>
                    <p class="feat-desc">{{ $f[3] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── HOW IT WORKS ─────────────────────────────────────────────── --}}
<section class="py-6 bg-sage" id="how-it-works">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge-army mb-3"><i class="bi bi-lightning-charge-fill me-1"></i> Quick Start</span>
            <h2 class="section-title-army">Ready in 3 Simple Steps</h2>
            <p class="section-subtitle-army">No technical knowledge required. Get your institute online in under 5 minutes.</p>
        </div>
        <div class="row g-4 justify-content-center mb-5">
            @foreach([
                ['1','bi-building-add','Register Your Institute','Enter your institute name and basic details. Takes less than 2 minutes. No credit card required.'],
                ['2','bi-person-plus-fill','Add Your Team','Invite teachers, add students, employees, and parents. Roles and permissions set automatically.'],
                ['3','bi-rocket-takeoff-fill','Start Managing','Collect fees, upload video lectures, create quizzes, view reports — all in one place.'],
            ] as $s)
            <div class="col-md-4">
                <div class="step-card-army text-center">
                    <div class="step-num-army">{{ $s[0] }}</div>
                    <div class="step-icon-army"><i class="bi {{ $s[1] }}"></i></div>
                    <h5 class="step-title-army">{{ $s[2] }}</h5>
                    <p class="step-desc-army">{{ $s[3] }}</p>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center">
            <a href="{{ route('register') }}" class="btn btn-army btn-lg px-5">
                <i class="bi bi-rocket-takeoff me-2"></i>Get Started Now — It's Free
            </a>
            <p class="text-muted small mt-2">No credit card · Always free for small institutes</p>
        </div>
    </div>
</section>

{{-- ── ROLES ────────────────────────────────────────────────────── --}}
<section class="py-6 bg-white" id="roles">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge-army mb-3"><i class="bi bi-person-circle me-1"></i> Role-Based Access</span>
            <h2 class="section-title-army">A Dedicated Dashboard for Everyone</h2>
            <p class="section-subtitle-army">Every member of your institute gets their own secure, role-based portal.</p>
        </div>
        <div class="row g-3">
            @foreach([
                ['role-superadmin','bi-shield-fill-check','Super Admin',['Create and manage multiple institutes','Assign institute administrators','Platform-wide analytics','Manage subscriptions and billing']],
                ['role-admin','bi-person-gear','Institute Admin',['Add teachers, students, and staff','Manage fees and salaries','Approve admissions','Access reports and analytics']],
                ['role-teacher','bi-person-workspace','Teacher',['Upload video lectures','Create quizzes and homework','Mark attendance','Enter exam results']],
                ['role-student','bi-mortarboard-fill','Student',['Watch videos and study materials','Attempt quizzes and submit homework','Check fee status','View results and attendance']],
                ['role-employee','bi-briefcase-fill','Employee',['View salary slips','Check attendance records','Apply for leave','Access HR documents']],
                ['role-parent','bi-people-fill','Parent / Guardian',['Monitor child\'s academic progress','Check daily attendance','View fee status and payments','Communicate with teachers']],
            ] as $role)
            <div class="col-md-6 col-lg-4">
                <div class="role-card-army {{ $role[0] }}">
                    <div class="role-icon-army"><i class="bi {{ $role[1] }}"></i></div>
                    <h6 class="role-title-army">{{ $role[2] }}</h6>
                    <ul class="role-list-army">
                        @foreach($role[3] as $item)
                            <li><i class="bi bi-check-circle-fill role-check"></i>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── TESTIMONIALS ─────────────────────────────────────────────── --}}
<section class="testimonial-section">
    <div class="testimonial-bg-glow"></div>
    <div class="container">
        <div class="text-center mb-5">
            <div class="showcase-badge mb-3"><i class="bi bi-chat-quote-fill me-2"></i>What They Say</div>
            <h2 class="showcase-title">Loved by Institutes Across India</h2>
        </div>
        <div class="testi-grid">
            <div class="testi-card-item testi-featured">
                <div class="testi-stars">★★★★★</div>
                <p class="testi-text">"EduSaaS transformed how we manage our 3 branches. The selfie attendance and fee tracking alone saved us hours every week. Setup took literally 5 minutes."</p>
                <div class="testi-author">
                    <div class="testi-av testi-av-green">R</div>
                    <div>
                        <div class="testi-name">Ramesh Kumar</div>
                        <div class="testi-role">Principal, Sunrise Public School, Delhi</div>
                    </div>
                </div>
            </div>
            <div class="testi-card-item">
                <div class="testi-stars">★★★★★</div>
                <p class="testi-text">"Our teachers were uploading video lectures the same day we registered. Parents love the real-time updates on their phones — it built trust immediately."</p>
                <div class="testi-author">
                    <div class="testi-av testi-av-blue">P</div>
                    <div>
                        <div class="testi-name">Priya Mehta</div>
                        <div class="testi-role">Director, Bright Future Academy, Mumbai</div>
                    </div>
                </div>
            </div>
            <div class="testi-card-item">
                <div class="testi-stars">★★★★★</div>
                <p class="testi-text">"Fee collection is 100% digital. No more manual registers, no more confusion. Exam results are published online instantly. Our staff is 40% more productive."</p>
                <div class="testi-author">
                    <div class="testi-av testi-av-gold">A</div>
                    <div>
                        <div class="testi-name">Amit Sharma</div>
                        <div class="testi-role">Administrator, Star Coaching Center, Jaipur</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── PRICING ──────────────────────────────────────────────────── --}}
<section class="py-6 bg-sage" id="pricing">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge-army mb-3"><i class="bi bi-tag-fill me-1"></i> Pricing</span>
            <h2 class="section-title-army">Simple & Transparent Pricing</h2>
            <p class="section-subtitle-army">Start free, scale as you grow. No hidden charges, ever.</p>
        </div>
        <div class="row justify-content-center g-4">
            <div class="col-md-4">
                <div class="price-card">
                    <div class="price-plan">Starter</div>
                    <div class="price-amount">Free</div>
                    <p class="price-desc">Perfect for small institutes — completely free, no time limit.</p>
                    <ul class="price-features">
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Up to 50 students</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>5 teacher accounts</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Basic dashboard</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Attendance tracking</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Email support</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-army-outline w-100">Get Started Free</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="price-card price-card-popular">
                    <div class="price-popular-tag">Most Popular</div>
                    <div class="price-plan">Growth</div>
                    <div class="price-amount">₹999<span class="price-period">/month</span></div>
                    <p class="price-desc">For growing institutes that need the full feature set.</p>
                    <ul class="price-features">
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Up to 500 students</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Unlimited teachers</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Video lectures</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Quiz & homework</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Fee management</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Salary management</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Parent portal</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Advanced reports</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-army w-100">Start Free Trial</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="price-card">
                    <div class="price-plan">Enterprise</div>
                    <div class="price-amount">Custom</div>
                    <p class="price-desc">For large institutes and multi-branch organisations.</p>
                    <ul class="price-features">
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Unlimited students</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Multiple institutes</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Custom branding</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>API access</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>Dedicated support</li>
                        <li><i class="bi bi-check-circle-fill text-army me-2"></i>White labelling</li>
                    </ul>
                    <a href="#" class="btn btn-army-outline w-100">Contact Sales</a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── CTA ──────────────────────────────────────────────────────── --}}
<section class="cta-section py-6">
    <div class="cta-blob cta-blob-1"></div>
    <div class="cta-blob cta-blob-2"></div>
    <div class="container text-center">
        <div class="cta-icon-wrap mb-4"><i class="bi bi-mortarboard-fill"></i></div>
        <h2 class="cta-title mb-3">Take Your Institute Digital — Starting Today</h2>
        <p class="cta-subtitle mb-4">Join 500+ institutes already on EduSaaS. Register in 2 minutes and see the difference.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="{{ route('register') }}" class="btn btn-light btn-lg px-5 fw-bold text-army">
                <i class="bi bi-rocket-takeoff me-2"></i>Get Started for Free
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </a>
        </div>
        <p class="cta-note">No credit card required · Always free for small institutes · Setup in 2 minutes</p>
    </div>
</section>

@endsection

@push('scripts')
<script>
/* Chart bars */
document.querySelectorAll('.hero-bar').forEach(b => { b.style.height = b.dataset.h + '%'; });

/* Intersection reveal */
const io = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
}, { threshold: 0.08 });
document.querySelectorAll('.feat-card, .step-card-army, .role-card-army, .bento-card, .testi-card-item').forEach(el => io.observe(el));

/* Hero card tilt on mouse move */
const heroCard = document.getElementById('heroCard');
const heroWrap = heroCard?.closest('.hero-3d-wrap');
if (heroWrap && heroCard) {
    heroWrap.addEventListener('mousemove', e => {
        const r = heroCard.getBoundingClientRect();
        const rx = -((e.clientY - r.top - r.height/2) / r.height * 14);
        const ry =  (e.clientX - r.left - r.width/2)  / r.width  * 14;
        heroCard.style.transform = `perspective(1100px) rotateX(${rx}deg) rotateY(${ry}deg) translateZ(12px)`;
    });
    heroWrap.addEventListener('mouseleave', () => {
        heroCard.style.transform = 'perspective(1100px) rotateY(-10deg) rotateX(3deg)';
    });
}

/* Bento card appear animation */
document.querySelectorAll('.bento-card').forEach((card, i) => {
    card.style.transitionDelay = (i * 0.06) + 's';
});
</script>
@endpush
