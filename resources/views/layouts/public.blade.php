<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.brand'))</title>
    <meta name="description" content="{{ config('app.brand') }} - school management software for schools, colleges and coaching centres: attendance, fees, exams, salaries and parent logins in one app.">
    <meta name="theme-color" content="#2563eb">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}?v={{ filemtime(public_path('assets/css/site.css')) }}">
</head>
<body class="public-body">

    <div class="s-nav-wrap" id="mainNav">
        <div class="container">
            <nav class="navbar navbar-expand-lg s-nav">
                <a class="navbar-brand" href="{{ url('/') }}">
                    <span class="s-logo-icon"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="s-logo-text">{{ config('app.brand') }}</span>
                </a>

                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-label="Menu">
                    <i class="bi bi-list fs-3"></i>
                </button>

                <div class="collapse navbar-collapse" id="navMenu">
                    <ul class="navbar-nav mx-auto">
                        <li class="nav-item"><a class="nav-link" href="{{ url('/') }}#features">Features</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ url('/') }}#how-it-works">How It Works</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ url('/') }}#pricing">Pricing</a></li>
                    </ul>
                    <div class="d-flex gap-2">
                        <a href="{{ route('login') }}" class="s-btn s-btn-outline">Login</a>
                        <a href="{{ route('register') }}" class="s-btn s-btn-primary">Get Started Free <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </nav>
        </div>
    </div>

    @yield('content')

    <footer class="s-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="s-logo-icon"><i class="bi bi-mortarboard-fill"></i></span>
                        <span class="s-logo-text">{{ config('app.brand') }}</span>
                    </div>
                    <p class="mb-0" style="max-width: 360px;">
                        School management software for schools, colleges and coaching centres - attendance, fees, exams and parent logins in one app.
                    </p>
                </div>
                <div class="col-6 col-lg-3">
                    <h6>Product</h6>
                    <ul>
                        <li><a href="{{ url('/') }}#features">Features</a></li>
                        <li><a href="{{ url('/') }}#how-it-works">How It Works</a></li>
                        <li><a href="{{ url('/') }}#pricing">Pricing</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h6>Get started</h6>
                    <ul>
                        <li><a href="{{ route('register') }}">Register your institute</a></li>
                        <li><a href="{{ route('login') }}">Login</a></li>
                        @if(config('app.support_phone'))
                            <li><a href="tel:{{ preg_replace('/\D+/', '', config('app.support_phone')) }}"><i class="bi bi-telephone me-1"></i>{{ config('app.support_phone') }}</a></li>
                        @endif
                        @if(config('app.support_email'))
                            <li><a href="mailto:{{ config('app.support_email') }}"><i class="bi bi-envelope me-1"></i>{{ config('app.support_email') }}</a></li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="s-footer-bottom d-flex justify-content-between flex-wrap gap-2">
                <span>&copy; {{ date('Y') }} {{ config('app.brand') }}. All rights reserved.</span>
                <span>Made in India for educators</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const nav = document.getElementById('mainNav');
        window.addEventListener('scroll', () => nav.classList.toggle('scrolled', window.scrollY > 40));
    </script>
    @stack('scripts')
</body>
</html>
