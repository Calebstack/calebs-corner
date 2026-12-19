@extends('layouts.app', ['title' => "Dashboard — Caleb's Corner"])

@section('content')
@php
    $hour = (int) now('Africa/Lagos')->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $maxBar = max(1, collect($activity)->map(fn ($d) => max($d['leads'] ?? 0, $d['emails'] ?? 0))->max());
    $pipeTotal = max(1, array_sum($pipeline));
    $pipeColors = ['new' => 'var(--co-sand-2)', 'messaged' => 'var(--co-blue)', 'replied' => 'var(--co-green)', 'closed' => 'var(--co-coral)'];
    $kpis = [
        ['Leads', $stats['leads_total'], '+'.$stats['leads_week'].' this week', 'bi-geo-alt-fill', 'ico-coral', 'var(--co-coral-soft)'],
        ['Emails sent', $stats['emails_sent'], '+'.$stats['emails_week'].' this week', 'bi-send-fill', 'ico-ink', 'var(--co-sand-2)'],
        ['Replies', $stats['replies'], $stats['emails_sent'] > 0 ? round($stats['replies'] / max(1, $stats['emails_sent']) * 100).'% reply rate' : 'No sends yet', 'bi-reply-fill', 'ico-green', 'var(--co-green-soft)'],
        ['Jobs applied', $stats['jobs_applied'], $stats['jobs_total'].' saved in total', 'bi-briefcase-fill', 'ico-blue', 'var(--co-blue-soft)'],
        ['Files', $stats['files'], 'exports ready', 'bi-folder-fill', 'ico-butter', 'var(--co-butter-soft)'],
    ];
@endphp

<div class="page">
    <section class="dash-hero mb-4">
        <span class="eyebrow">{{ now('Africa/Lagos')->format('l, M j') }}</span>
        <h1>{{ $greeting }}, Caleb.</h1>
        <p>
            @if ($pendingActions > 0)
                {{ $pendingActions }} {{ \Illuminate\Support\Str::plural('action', $pendingActions) }} waiting for your approval.
            @else
                Nothing is waiting on you. Go find some new leads.
            @endif
            @if (count($dueReminders) > 0) {{ count($dueReminders) }} follow-up(s) are due. @endif
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a class="quick-btn is-primary" href="{{ route('leads.index') }}"><i class="bi bi-geo-alt"></i> Find leads</a>
            <a class="quick-btn" href="{{ route('emails.index') }}"><i class="bi bi-envelope-paper"></i> Open inbox</a>
            <a class="quick-btn" href="{{ route('jobs.index') }}"><i class="bi bi-briefcase"></i> Hunt jobs</a>
            <a class="quick-btn" href="{{ route('home') }}"><i class="bi bi-stars"></i> Ask the assistant</a>
        </div>
    </section>

    <div class="row g-3 mb-4">
        @foreach ($kpis as [$label, $value, $note, $icon, $icoClass, $tint])
            <div class="col-6 col-lg">
                <div class="card kpi" style="--tint: {{ $tint }}">
                    <span class="ico {{ $icoClass }}"><i class="bi {{ $icon }}"></i></span>
                    <div class="label">{{ $label }}</div>
                    <div class="value" data-count="{{ $value }}">{{ $value }}</div>
                    <span class="delta {{ str_starts_with($note, '+0') ? 'is-flat' : '' }}">{{ $note }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card panel-lg h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="section-title mb-0"><span class="ico"><i class="bi bi-bar-chart-line"></i></span> Last 14 days</h2>
                    <div class="d-flex gap-3">
                        <span class="legend"><i style="background:var(--co-coral)"></i> Leads added</span>
                        <span class="legend"><i style="background:var(--co-ink)"></i> Emails sent</span>
                    </div>
                </div>
                <div class="bars">
                    @foreach ($activity as $i => $day)
                        <div class="bar-col" title="{{ $day['date'] }}: {{ $day['leads'] }} leads, {{ $day['emails'] }} emails">
                            <span class="bar is-leads" style="height: {{ max(1.5, ($day['leads'] / $maxBar) * 100) }}%; animation-delay: {{ $i * 35 }}ms"></span>
                            <span class="bar is-emails" style="height: {{ max(1.5, ($day['emails'] / $maxBar) * 100) }}%; animation-delay: {{ $i * 35 + 60 }}ms"></span>
                        </div>
                    @endforeach
                </div>
                <div class="bar-labels">
                    @foreach ($activity as $day)<span>{{ $day['label'] }}</span>@endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card panel-lg h-100">
                <h2 class="section-title"><span class="ico is-blue"><i class="bi bi-funnel"></i></span> Lead pipeline</h2>
                <div class="pipeline mb-3">
                    @foreach ($pipeline as $key => $n)
                        @if ($n > 0)<span style="width: {{ ($n / $pipeTotal) * 100 }}%; background: {{ $pipeColors[$key] ?? 'var(--co-sand-2)' }}"></span>@endif
                    @endforeach
                </div>
                @foreach ($pipeline as $key => $n)
                    <div class="mini-row">
                        <span class="d-flex align-items-center gap-2"><i style="width:10px;height:10px;border-radius:3px;display:inline-block;background:{{ $pipeColors[$key] ?? 'var(--co-sand-2)' }}"></i> {{ ucfirst($key) }}</span>
                        <strong>{{ $n }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card panel-lg h-100">
                <h2 class="section-title"><span class="ico is-green"><i class="bi bi-activity"></i></span> Recent activity</h2>
                <div class="feed">
                    @forelse ($recent as $item)
                        <a class="feed-item" href="{{ $item['url'] ?? '#' }}">
                            <span class="dot {{ $item['tint'] ?? 'ico-coral' }}"><i class="bi {{ $item['icon'] ?? 'bi-dot' }}"></i></span>
                            <span>
                                <div class="title">{{ $item['title'] }}</div>
                                <div class="meta">{{ $item['meta'] ?? '' }}</div>
                            </span>
                        </a>
                    @empty
                        <div class="empty-state" style="padding:1.5rem"><span class="ico"><i class="bi bi-activity"></i></span><p class="small mb-0">Nothing yet. Activity shows up as you work.</p></div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card panel-lg mb-3">
                <h2 class="section-title"><span class="ico is-butter"><i class="bi bi-bell"></i></span> Due follow-ups</h2>
                @forelse ($dueReminders as $reminder)
                    <div class="mini-row">
                        <a class="lead-name" href="{{ route('leads.show', $reminder->lead) }}">{{ $reminder->lead->business_name }}</a>
                        <span class="small text-muted-cc">{{ $reminder->due_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="small text-muted-cc mb-0">All caught up. Nice.</p>
                @endforelse
            </div>

            <div class="card panel-lg">
                <h2 class="section-title"><span class="ico is-ink"><i class="bi bi-cpu"></i></span> AI providers</h2>
                @forelse ($providers as $provider)
                    @php
                        $cooling = $provider->state?->cooldown_until?->isFuture() ?? false;
                        $enabled = (bool) config("ai.providers.{$provider->provider}.enabled", false);
                    @endphp
                    <div class="mini-row">
                        <span class="fw-semibold">{{ ucfirst($provider->provider) }}</span>
                        @if (! $enabled)<span class="pill is-disabled">Disabled</span>
                        @elseif ($cooling)<span class="pill is-cooling">Cooling</span>
                        @else<span class="pill is-ready">Ready</span>@endif
                    </div>
                @empty
                    <p class="small text-muted-cc mb-0">No providers configured.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
