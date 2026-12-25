<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @include('partials.head')
    @if (config('app.public_noindex', true))
        <meta name="robots" content="noindex,nofollow">
    @endif
    <title>{{ $title ?? "Caleb's Corner" }}</title>
</head>
@php
    $isHoliday = config('app.holiday_mode', true) && request()->routeIs('public.home', 'public.about');
@endphp
<body class="public-body d-flex flex-column min-vh-100 {{ $isHoliday ? 'is-holiday' : '' }}">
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
@if ($isHoliday)
    <div id="holiday-lights" class="holiday-lights" aria-hidden="true"></div>
    <div class="holiday-nye-wrap">
        <div class="holiday-nye-bar" role="timer" aria-live="off">
            <span class="holiday-nye-label">🎄 New Year 2027 in</span>
            <span id="holiday-nye-countdown" class="holiday-nye-digits">05d : 00h : 00m : 00s</span>
        </div>
    </div>
@endif

<main class="flex-grow-1">
    @yield('content')
    @if ($isHoliday)
        @include('partials.holiday')
    @endif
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
                        <div class="footer-brand-location"><span></span> Built in my bedroom</div>
                    </div>
                </div>
                <p class="footer-intro">Most times I try shit and they dont work, few times they do.</p>
            </div>
            <div class="footer-connect">
                <div class="footer-social-panel">
                    <span class="footer-kicker">Choose your portal</span>
                    <i class="bi bi-stars" aria-hidden="true"></i>
                </div>
                <div class="footer-reach">
                    <p>Want to reach the creator? <span>Try your luck.</span></p>
                </div>
                <div class="footer-social-links">
                    <a class="social-icon-link social-linkedin" href="{{ config('links.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
                    <a class="social-icon-link social-whatsapp" href="{{ config('links.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a class="social-icon-link social-github" href="{{ config('links.github') }}" target="_blank" rel="noopener" aria-label="GitHub" title="GitHub"><i class="bi bi-github"></i></a>
                    <a class="social-icon-link social-email" href="{{ config('links.gmail') }}" aria-label="Email" title="Email"><i class="bi bi-envelope"></i></a>
                    <a class="social-icon-link social-portfolio" href="{{ config('links.portfolio') }}" target="_blank" rel="noopener" aria-label="Personal Portfolio" title="Personal Portfolio"><i class="bi bi-person-badge"></i></a>
                    <a class="social-icon-link social-freelance" href="{{ config('links.freelance') }}" target="_blank" rel="noopener" aria-label="Freelance Portfolio" title="Freelance Portfolio"><i class="bi bi-briefcase"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span class="footer-copyright">&copy; {{ date('Y') }} <strong>Caleb's Corner</strong></span>
            <span class="footer-made"><span>Crafted by Caleb</span><i class="bi bi-heart-fill"></i><span>Powered by Laravel</span></span>
        </div>
    </div>
    <div class="big-word" aria-hidden="true">Caleb's CO</div>
</footer>
</body>
</html>
