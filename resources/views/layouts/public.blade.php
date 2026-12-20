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
    <div class="footer-orb footer-orb-one" aria-hidden="true"></div>
    <div class="footer-orb footer-orb-two" aria-hidden="true"></div>
    <div class="container footer-content">
        <div class="footer-main">
            <div class="footer-brand-block">
                <div class="footer-brand">
                    @include('partials.logo', ['size' => 54])
                    <div>
                        <div class="footer-brand-name">Caleb's Corner</div>
                        <div class="footer-brand-location"><span></span> Built in Nigeria</div>
                    </div>
                </div>
                <p class="footer-intro">Where thoughtful ideas become useful digital things. Stay curious. Make something excellent.</p>
                <a class="footer-email" href="{{ config('links.gmail') }}">
                    <span>Say hello</span>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>
            <div class="footer-social-panel">
                <div class="footer-social-heading">
                    <div>
                        <span class="footer-kicker">Find me online</span>
                        <h2>Let's stay connected.</h2>
                    </div>
                    <i class="bi bi-stars" aria-hidden="true"></i>
                </div>
                <div class="footer-social-links">
                    <a class="social-icon-link social-linkedin" href="{{ config('links.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin"></i><span>LinkedIn</span></a>
                    <a class="social-icon-link social-whatsapp" href="{{ config('links.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i><span>WhatsApp</span></a>
                    <a class="social-icon-link social-github" href="{{ config('links.github') }}" target="_blank" rel="noopener" aria-label="GitHub" title="GitHub"><i class="bi bi-github"></i><span>GitHub</span></a>
                    <a class="social-icon-link social-email" href="{{ config('links.gmail') }}" aria-label="Email" title="Email"><i class="bi bi-envelope"></i><span>Email</span></a>
                    <a class="social-icon-link social-portfolio" href="{{ config('links.portfolio') }}" target="_blank" rel="noopener" aria-label="Personal Portfolio" title="Personal Portfolio"><i class="bi bi-person-badge"></i><span>Portfolio</span></a>
                    <a class="social-icon-link social-freelance" href="{{ config('links.freelance') }}" target="_blank" rel="noopener" aria-label="Freelance Portfolio" title="Freelance Portfolio"><i class="bi bi-briefcase"></i><span>Freelance</span></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} Caleb's Corner</span>
            <span class="footer-made">Made with <i class="bi bi-heart-fill"></i> and Laravel</span>
        </div>
    </div>
    <div class="big-word" aria-hidden="true">Caleb's CO</div>
</footer>
</body>
</html>
