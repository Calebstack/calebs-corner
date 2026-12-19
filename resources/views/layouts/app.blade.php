<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? "Caleb's Corner" }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $navAccounts = auth()->user()?->connectedEmails()->orderByDesc('is_active')->get() ?? collect();
    $navActiveEmail = $navAccounts->firstWhere('is_active', true) ?? $navAccounts->first();
@endphp

<div class="mobile-topbar">
    <button class="btn btn-sm btn-outline-secondary" type="button" data-sidebar-toggle aria-label="Menu">
        <i class="bi bi-list fs-5"></i>
    </button>
    <span class="fw-bold">Caleb's Corner</span>
    <button class="btn btn-sm btn-outline-secondary" type="button" data-theme-toggle aria-label="Toggle theme">
        <i class="bi bi-circle-half"></i>
    </button>
</div>

<div class="app-shell">
    <aside id="app-sidebar" class="chat-sidebar">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <a class="sidebar-brand" href="{{ route('home') }}">
                <i class="bi bi-stars text-primary me-1"></i>Caleb's Corner
            </a>
            <div class="d-flex gap-1">
                <button class="btn btn-sm btn-outline-secondary" type="button" data-theme-toggle title="Toggle light/dark mode">
                    <i class="bi bi-circle-half"></i>
                </button>
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-sidebar-toggle aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <nav class="sidebar-nav d-grid gap-1">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home', 'chats.*') ? 'active' : '' }}"><i class="bi bi-chat-dots"></i> Home</a>
            <a href="{{ route('emails.index') }}" class="{{ request()->routeIs('emails.*') ? 'active' : '' }}"><i class="bi bi-envelope"></i> Emails</a>
            <a href="{{ route('jobs.index') }}" class="{{ request()->routeIs('jobs.*') ? 'active' : '' }}"><i class="bi bi-briefcase"></i> Jobs</a>
            <a href="{{ route('leads.index') }}" class="{{ request()->routeIs('leads.*') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i> Leads</a>
            <a href="{{ route('files.index') }}" class="{{ request()->routeIs('files.*') ? 'active' : '' }}"><i class="bi bi-folder2-open"></i> Files</a>
            <a href="{{ route('settings.index') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}"><i class="bi bi-gear"></i> Settings</a>
        </nav>

        @yield('sidebar_extra')

        <div class="mt-auto pt-3 border-top">
            <div class="dropdown mb-2">
                <button class="btn btn-sm btn-outline-secondary w-100 d-flex align-items-center justify-content-between text-start dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="text-truncate" style="max-width: 195px;">
                        <i class="bi bi-google me-1"></i>
                        {{ $navActiveEmail ? $navActiveEmail->email : 'No Gmail connected' }}
                    </span>
                </button>
                <ul class="dropdown-menu w-100 shadow-sm">
                    @forelse ($navAccounts as $acc)
                        <li>
                            <form method="POST" action="{{ route('gmail.activate', $acc) }}">
                                @csrf
                                <button class="dropdown-item d-flex align-items-center justify-content-between gap-2 small" type="submit">
                                    <span class="text-truncate">{{ $acc->email }}</span>
                                    @if ($acc->is_active)
                                        <i class="bi bi-check2-circle text-success"></i>
                                    @endif
                                </button>
                            </form>
                        </li>
                    @empty
                        <li><span class="dropdown-item-text small text-muted-cc">No Gmail accounts yet</span></li>
                    @endforelse
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item small" href="{{ route('gmail.connect') }}"><i class="bi bi-plus-lg me-1"></i>Connect Gmail</a></li>
                </ul>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-danger w-100" type="submit">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <main class="workspace">
        @if (session('success'))
            <div class="d-none" data-flash-toast="{{ session('success') }}" data-flash-variant="success"></div>
        @endif
        @if (session('error'))
            <div class="d-none" data-flash-toast="{{ session('error') }}" data-flash-variant="error"></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger py-2 small mb-3">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</div>

<div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;"></div>
@stack('scripts')
</body>
</html>
