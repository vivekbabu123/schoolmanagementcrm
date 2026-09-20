<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Institute CRM') — The Smart Institute Management Platform</title>
    <meta name="description" content="Manage your school, college or coaching center — teachers, students, and operations all in one place.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="public-body">

    {{-- ── NAVBAR ─────────────────────────────────────────────── --}}
    <nav class="navbar navbar-expand-lg public-nav fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
                <div class="nav-logo-icon">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <span class="nav-logo-text">EduSaaS</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto gap-1">
                    <li class="nav-item">
                        <a class="nav-link px-3" href="{{ url('/') }}#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="{{ url('/') }}#how-it-works">How It Works</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="{{ url('/') }}#pricing">Pricing</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('login') }}" class="btn btn-army-outline btn-sm px-3">Login</a>
                    <a href="{{ route('register') }}" class="btn btn-army btn-sm px-3">Get Started Free</a>
                </div>
            </div>
        </div>
    </nav>
    {{-- ── END NAVBAR ──────────────────────────────────────────── --}}

    {{-- Page Content --}}
    @yield('content')

    {{-- ── FOOTER ─────────────────────────────────────────────── --}}
    <footer class="public-footer">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="nav-logo-icon nav-logo-icon-sm">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <span class="nav-logo-text text-white">EduSaaS</span>
                    </div>
                    <p class="footer-desc">
                        The complete platform for modern institutes. Manage everything from a single dashboard.
                    </p>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Product</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">Features</a></li>
                        <li><a href="#">Pricing</a></li>
                        <li><a href="#">Changelog</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Company</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">About</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Legal</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Support</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Documentation</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="footer-copy">&copy; {{ date('Y') }} EduSaaS. All rights reserved.</span>
                <span class="footer-copy">Made with <i class="bi bi-heart-fill text-danger"></i> for educators</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        const nav = document.getElementById('mainNav');
        window.addEventListener('scroll', () => {
            nav.classList.toggle('scrolled', window.scrollY > 40);
        });
    </script>
    @stack('scripts')
</body>
</html>
