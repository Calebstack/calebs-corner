<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (env('PUBLIC_NOINDEX', true))<meta name="robots" content="noindex,nofollow">@endif
    <title>About Caleb</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<nav><a href="{{ route('public.home') }}">Home</a><a href="{{ route('public.about') }}">About</a><a href="{{ route('login') }}">Login</a></nav>
<main>
    <h1>Caleb</h1>
    <section class="timeline">
        <p><strong>2024</strong> — B.Sc. Computer Science, Redeemer's University</p>
        <p>Software Development Certificate — Moat Academy</p>
        <p>Remote UI Designer — HOPn, Germany</p>
        <p>NYSC — Powersoft Integrated Solutions Ltd, Lagos</p>
    </section>
</main>
</body>
</html>
