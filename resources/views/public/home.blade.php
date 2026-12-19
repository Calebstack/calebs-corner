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
</body>
</html>
