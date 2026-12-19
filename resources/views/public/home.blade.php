<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (env('PUBLIC_NOINDEX', true))<meta name="robots" content="noindex,nofollow">@endif
    <title>Caleb's Corner</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<nav><a href="{{ route('public.home') }}">Home</a><a href="{{ route('public.about') }}">About</a><a href="{{ route('login') }}">Login</a></nav>
<main class="hero">
    <h1>Caleb</h1>
    <p>Welcome to Caleb's Corner. This is where I chill and get my work done.</p>
    <p>No login for you guys. VIP only.</p>
    <a href="{{ route('public.about') }}">About</a>
</main>
<footer>
    <a href="{{ config('links.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
    <a href="{{ config('links.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
    <a href="{{ config('links.github') }}" target="_blank" rel="noopener" aria-label="GitHub"><i class="bi bi-github"></i></a>
    <a href="{{ config('links.gmail') }}" aria-label="Gmail"><i class="bi bi-envelope"></i></a>
    <a href="{{ config('links.portfolio') }}" target="_blank" rel="noopener" aria-label="Portfolio"><i class="bi bi-person-badge"></i></a>
    <a href="{{ config('links.freelance') }}" target="_blank" rel="noopener" aria-label="Freelance portfolio"><i class="bi bi-briefcase"></i></a>
</footer>
</body>
</html>
