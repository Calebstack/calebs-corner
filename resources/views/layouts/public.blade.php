<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (config('app.public_noindex', true))
        <meta name="robots" content="noindex,nofollow">
    @endif
    <title>{{ $title ?? "Caleb's Corner" }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar public-nav sticky-top">
    <div class="container py-1">
        <div class="d-flex align-items-center gap-3">
            <a class="nav-link fw-semibold {{ request()->routeIs('public.home') ? 'text-primary' : 'text-muted-cc' }}" href="{{ route('public.home') }}">Home</a>
            <a class="nav-link fw-semibold {{ request()->routeIs('public.about') ? 'text-primary' : 'text-muted-cc' }}" href="{{ route('public.about') }}">About</a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-secondary rounded-circle" type="button" data-theme-toggle title="Toggle light/dark mode" aria-label="Toggle theme">
                <i class="bi bi-circle-half"></i>
            </button>
            <a class="btn btn-sm btn-primary px-3 rounded-pill" href="{{ route('login') }}">Login</a>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    @yield('content')
</main>

<footer class="public-footer mt-auto">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <small class="text-muted-cc">Caleb's Corner</small>
        <div class="d-flex align-items-center gap-2">
            <a class="social-icon-link" href="{{ config('links.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
            <a class="social-icon-link" href="{{ config('links.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
            <a class="social-icon-link" href="{{ config('links.github') }}" target="_blank" rel="noopener" aria-label="GitHub" title="GitHub"><i class="bi bi-github"></i></a>
            <a class="social-icon-link" href="{{ config('links.gmail') }}" aria-label="Gmail" title="Gmail"><i class="bi bi-envelope"></i></a>
            <a class="social-icon-link" href="{{ config('links.portfolio') }}" target="_blank" rel="noopener" aria-label="Personal Portfolio" title="Personal Portfolio"><i class="bi bi-person-badge"></i></a>
            <a class="social-icon-link" href="{{ config('links.freelance') }}" target="_blank" rel="noopener" aria-label="Freelance Portfolio" title="Freelance Portfolio"><i class="bi bi-briefcase"></i></a>
        </div>
    </div>
</footer>
</body>
</html>
