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
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="section-title mb-0"><span class="ico is-coral"><i class="bi bi-gift-fill"></i></span> Visitor Christmas notes</h2>
                    @if ($unreadHolidayNotes > 0)
                        <span class="badge rounded-pill text-bg-danger">{{ $unreadHolidayNotes }} new</span>
                    @endif
                </div>
                @forelse ($holidayNotes as $note)
                    <div class="mini-row align-items-start gap-2 {{ $note->is_read ? 'opacity-75' : '' }}">
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span>{{ $note->stamp }}</span>
                                <strong class="small">{{ $note->name ?? 'Mystery Visitor' }}</strong>
                                <span class="badge text-bg-light border" style="font-size:.68rem">{{ $note->page }}</span>
                                <span class="small text-muted-cc">{{ $note->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="small mb-0 mt-1" style="word-break:break-word">{{ $note->message }}</p>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <form method="POST" action="{{ route('holiday-notes.read', $note) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="{{ $note->is_read ? 'Mark unread' : 'Mark read' }}">
                                    <i class="bi {{ $note->is_read ? 'bi-envelope' : 'bi-check2' }}"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('holiday-notes.destroy', $note) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete note">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="small text-muted-cc mb-0">No holiday notes yet. Visitors can drop one from Home or About!</p>
                @endforelse
            </div>

            <div class="card panel-lg mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="section-title mb-0"><span class="ico is-butter"><i class="bi bi-trophy-fill"></i></span> Know Caleb? Quiz</h2>
                    @if ($quizWinner)
                        <span class="badge rounded-pill text-bg-success">Winner: {{ $quizWinner->name }}</span>
                    @else
                        <span class="badge rounded-pill text-bg-light border">₦5,000 Unclaimed</span>
                    @endif
                </div>
                @if ($quizWinner)
                    <div class="alert alert-success py-2 px-3 small mb-2">
                        🏆 <strong>{{ $quizWinner->name }}</strong> (Snap: <code>{{ '@' . $quizWinner->snap_username }}</code>) won the ₦5,000 gift in {{ $quizWinner->duration_seconds }}s!
                    </div>
                @endif
                @forelse ($quizAttempts as $attempt)
                    <div class="mini-row">
                        <div style="min-width:0">
                            <div class="small fw-semibold">
                                {{ $attempt->name }}
                                <span class="text-muted-cc">({{ '@' . $attempt->snap_username }})</span>
                                @if ($attempt->is_winner) 👑 @endif
                            </div>
                            <div class="small text-muted-cc">{{ $attempt->duration_seconds }}s &middot; {{ $attempt->created_at->diffForHumans() }}</div>
                        </div>
                        <span class="badge rounded-pill {{ $attempt->score === 7 ? 'text-bg-success' : 'text-bg-dark' }}">{{ $attempt->score }}/7</span>
                    </div>
                @empty
                    <p class="small text-muted-cc mb-0">No quiz attempts yet.</p>
                @endforelse
            </div>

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
