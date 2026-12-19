<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Caleb's Corner</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="login-shell">
    <form method="POST" action="{{ route('login') }}" class="login-card">
        @csrf
        <h1>Caleb's Corner</h1>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label>Password<input type="password" name="password" required></label>
        @foreach ($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
        <button type="submit">Login</button>
    </form>
</main>
</body>
</html>
