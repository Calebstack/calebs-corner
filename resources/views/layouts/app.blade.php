<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? "Caleb's Corner" }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="chat-sidebar">
        <strong>Caleb's Corner</strong>
        <nav class="d-grid gap-2 mt-4">
            <a href="{{ route('home') }}">Home</a><a href="{{ route('emails.index') }}">Emails</a><a href="{{ route('jobs.index') }}">Jobs</a><a href="{{ route('leads.index') }}">Leads</a><a href="{{ route('files.index') }}">Files</a><a href="{{ route('settings.index') }}">Settings</a>
        </nav>
        <button class="btn btn-sm btn-outline-secondary mt-4" data-theme-toggle><i class="bi bi-circle-half"></i> Theme</button>
    </aside>
    <main class="workspace p-3 p-lg-5">@yield('content')</main>
</div>
</body>
</html>
