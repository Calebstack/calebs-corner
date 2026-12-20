<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @include('partials.head')
    @if (config('app.public_noindex', true))
        <meta name="robots" content="noindex,nofollow">
    @endif
    <title>{{ $title ?? "Caleb's Corner" }}</title>
</head>
<body class="public-body d-flex flex-column min-vh-100">
<header class="co-pubnav">
    <div class="container inner">
        @include('partials.brand', ['size' => 38, 'tag' => 'Est. 2026', 'href' => route('public.home')])

        <nav class="co-pill" aria-label="Main">
            <a href="{{ route('public.home') }}" class="{{ request()->routeIs('public.home') ? 'is-active' : '' }}">Home</a>
            <a href="{{ route('public.about') }}" class="{{ request()->routeIs('public.about') ? 'is-active' : '' }}">About</a>
        </nav>

        <a class="btn-login-nav" href="{{ route('login') }}">Login <i class="bi bi-arrow-right"></i></a>

        <button class="nav-burger" type="button" data-pubnav-toggle aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
    <div class="container">
        <div class="nav-sheet">
            <a href="{{ route('public.home') }}" class="{{ request()->routeIs('public.home') ? 'is-active' : '' }}"><i class="bi bi-house-heart"></i> Home <i class="bi bi-chevron-right ms-auto"></i></a>
            <a href="{{ route('public.about') }}" class="{{ request()->routeIs('public.about') ? 'is-active' : '' }}"><i class="bi bi-person-hearts"></i> About <i class="bi bi-chevron-right ms-auto"></i></a>
            <a href="{{ route('login') }}" class="is-login"><i class="bi bi-key-fill"></i> Login <i class="bi bi-arrow-right ms-auto"></i></a>
        </div>
    </div>
</header>

<main class="flex-grow-1">
    @yield('content')
</main>

<footer class="co-footer">
    <div class="container pt-5">
        <div class="row g-4 align-items-center pb-4">
            <div class="col-lg-6">
                <div class="d-flex align-items-center gap-3 mb-3">
                    @include('partials.logo', ['size' => 48])
                    <div>
                        <div class="fw-bold fs-5" style="font-family:var(--font-display);letter-spacing:-.03em">Caleb's Corner</div>
                        <div class="muted small">Built by hand, in Nigeria, with too much coffee.</div>
                    </div>
                </div>
                <p class="muted mb-0" style="max-width:44ch">Come say hi. The door's open, but the back office is VIP only.</p>
            </div>
            <div class="col-lg-6 d-flex align-items-lg-end flex-column">
                <div class="footer-social-label">Find me online</div>
                <div class="footer-social-links">
                    <a class="social-icon-link" href="{{ config('links.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
                    <a class="social-icon-link" href="{{ config('links.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a class="social-icon-link" href="{{ config('links.github') }}" target="_blank" rel="noopener" aria-label="GitHub" title="GitHub"><i class="bi bi-github"></i></a>
                    <a class="social-icon-link" href="{{ config('links.gmail') }}" aria-label="Gmail" title="Gmail"><i class="bi bi-envelope"></i></a>
                    <a class="social-icon-link" href="{{ config('links.portfolio') }}" target="_blank" rel="noopener" aria-label="Personal Portfolio" title="Personal Portfolio"><i class="bi bi-person-badge"></i></a>
                    <a class="social-icon-link" href="{{ config('links.freelance') }}" target="_blank" rel="noopener" aria-label="Freelance Portfolio" title="Freelance Portfolio"><i class="bi bi-briefcase"></i></a>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-between gap-2 py-3 small muted" style="border-top:1px solid rgba(255,255,255,.12)">
            <span>&copy; {{ date('Y') }} Caleb's Corner</span>
            <span>Made with <i class="bi bi-heart-fill" style="color:var(--co-coral)"></i> and Laravel</span>
        </div>
    </div>
    <div class="big-word" aria-hidden="true">Caleb's CO</div>
</footer>
</body>
</html>
