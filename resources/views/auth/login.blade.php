<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (config('app.public_noindex', true))
        <meta name="robots" content="noindex,nofollow">
    @endif
    <title>Login — Caleb's Corner</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="login-shell">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width:48px;height:48px;background:rgba(99,91,255,.12);color:var(--cc-primary);">
                <i class="bi bi-lock-fill fs-5"></i>
            </div>
            <h1 class="h4 fw-bold mb-1">Caleb's Corner</h1>
            <p class="small text-muted-cc mb-0">VIP access only</p>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="email">Email</label>
                <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="password">Password</label>
                <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
            </div>

            @foreach ($errors->all() as $error)
                <div class="alert alert-danger py-2 small mb-3">{{ $error }}</div>
            @endforeach

            <button class="btn btn-primary w-100 py-2 fw-semibold" type="submit">Login</button>
        </form>
    </div>
</main>
</body>
</html>
