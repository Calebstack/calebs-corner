<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @include('partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? "Caleb's Corner" }}</title>
</head>
<body>
@php
    $navAccounts = auth()->user()?->connectedEmails()->orderByDesc('is_active')->get() ?? collect();
    $navActiveEmail = $navAccounts->firstWhere('is_active', true) ?? $navAccounts->first();
    $hasDashboard = \Illuminate\Support\Facades\Route::has('dashboard');
    $navItems = [];
    if ($hasDashboard) {
        $navItems[] = ['dashboard', 'bi-grid-1x2-fill', 'Dashboard', request()->routeIs('dashboard'), 'coral'];
    }
    $navItems[] = ['home', 'bi-stars', "Caleb's Assistant", request()->routeIs('home', 'chats.*'), 'butter'];
    $navWork = [
        ['emails.index', 'bi-envelope-paper', 'Emails', request()->routeIs('emails.*'), 'blue'],
        ['leads.index', 'bi-geo-alt', 'Leads', request()->routeIs('leads.*'), 'coral'],
        ['jobs.index', 'bi-briefcase', 'Jobs', request()->routeIs('jobs.*'), 'green'],
        ['files.index', 'bi-folder2-open', 'Files', request()->routeIs('files.*'), 'butter'],
    ];
    $initial = strtoupper(substr($navActiveEmail->email ?? 'C', 0, 1));
@endphp

<div class="mobile-topbar">
    <button class="icon-btn" type="button" data-sidebar-toggle aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
    <span class="topbar-title">{{ trim(explode('—', $title ?? "Caleb's Corner")[0]) }}</span>
    <a class="topbar-logo" href="{{ $hasDashboard ? route('dashboard') : route('home') }}" aria-label="Caleb's Corner">@include('partials.logo', ['size' => 34])</a>
</div>

<div class="app-shell">
    <aside id="app-sidebar" class="co-sidebar">
        <div class="co-sidebar-head">
            @include('partials.brand', ['size' => 40, 'tag' => 'Personal HQ', 'href' => $hasDashboard ? route('dashboard') : route('home')])
            <button class="icon-btn d-lg-none" type="button" data-sidebar-toggle aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>

        <div>
            <div class="co-nav-label">Overview</div>
            <nav class="co-nav">
                @foreach ($navItems as [$r, $icon, $label, $active, $tone])
                    <a href="{{ route($r) }}" class="co-nav-item tone-{{ $tone }} {{ $active ? 'is-active' : '' }}"><span class="ico"><i class="bi {{ $icon }}"></i></span>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div>
            <div class="co-nav-label">Workspace</div>
            <nav class="co-nav">
                @foreach ($navWork as [$r, $icon, $label, $active, $tone])
                    <a href="{{ route($r) }}" class="co-nav-item tone-{{ $tone }} {{ $active ? 'is-active' : '' }}"><span class="ico"><i class="bi {{ $icon }}"></i></span>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div>
            <div class="co-nav-label">Account</div>
            <nav class="co-nav">
                <a href="{{ route('settings.index') }}" class="co-nav-item tone-ink {{ request()->routeIs('settings.*') ? 'is-active' : '' }}"><span class="ico"><i class="bi bi-sliders2"></i></span>Settings</a>
            </nav>
        </div>

        @yield('sidebar_extra')

        <div class="co-sidebar-foot">
            <div class="dropdown dropup">
                <button class="co-account" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="co-avatar is-coral"><i class="bi bi-google"></i></span>
                    <span class="co-account-text">
                        <small>Gmail account</small>
                        <span>{{ $navActiveEmail ? $navActiveEmail->email : 'No Gmail connected' }}</span>
                    </span>
                    <i class="bi bi-chevron-expand text-muted-cc"></i>
                </button>
                <ul class="dropdown-menu w-100">
                    @forelse ($navAccounts as $acc)
                        <li>
                            <form method="POST" action="{{ route('gmail.activate', $acc) }}">
                                @csrf
                                <button class="dropdown-item d-flex align-items-center justify-content-between gap-2 small" type="submit">
                                    <span class="text-truncate">{{ $acc->email }}</span>
                                    @if ($acc->is_active)
                                        <i class="bi bi-check-circle-fill text-success"></i>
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
                <button class="co-logout" type="submit"><i class="bi bi-box-arrow-right"></i> Log out</button>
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
