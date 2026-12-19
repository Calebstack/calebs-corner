@extends('layouts.app', ['title' => "Emails — Caleb's Corner"])

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Emails</h1>
        <small class="text-muted-cc">
            @if ($activeAccount)
                Active account: <strong>{{ $activeAccount->email }}</strong>
                @if ($activeAccount->needs_reconnect)
                    <span class="badge text-bg-danger ms-1">Needs reconnect</span>
                @endif
            @else
                No Gmail account connected yet
            @endif
        </small>
    </div>
    <a class="btn btn-primary btn-sm" href="{{ route('gmail.connect') }}">
        <i class="bi bi-google me-1"></i> Connect Gmail
    </a>
</div>

@if ($error)
    <div class="alert alert-warning small">{{ $error }}</div>
@endif

@if ($pendingEmailActions->isNotEmpty())
    <div class="card p-3 mb-4">
        <h2 class="h6 fw-bold mb-2">Pending email approvals</h2>
        @foreach ($pendingEmailActions as $action)
            <div class="pending-action-card p-3 mb-2">
                <div class="small mb-2">
                    <strong>{{ str_replace('_', ' ', ucfirst($action->type)) }}</strong>
                    @if (!empty($action->payload['to'])) — To: {{ $action->payload['to'] }} @endif
                    @if (!empty($action->payload['subject'])) ({{ $action->payload['subject'] }}) @endif
                </div>
                @if (!empty($action->payload['body']))
                    <div class="small p-2 surface border rounded mb-2" style="white-space: pre-wrap;">{{ $action->payload['body'] }}</div>
                @endif
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('pending-actions.approve', $action) }}">
                        @csrf
                        <button class="btn btn-sm btn-success" type="submit">Approve &amp; Send</button>
                    </form>
                    <form method="POST" action="{{ route('pending-actions.reject', $action) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if (! $activeAccount)
    <div class="card p-5 text-center">
        <i class="bi bi-envelope-open fs-1 text-primary mb-2"></i>
        <p class="text-muted-cc mb-3">Connect a Google account to read, search, draft, and reply to emails right here.</p>
        <div><a class="btn btn-primary" href="{{ route('gmail.connect') }}">Connect Gmail</a></div>
    </div>
@else
    <form class="card p-3 mb-3 d-flex flex-row gap-2" method="GET" action="{{ route('emails.index') }}">
        <input class="form-control" name="q" value="{{ $query }}" placeholder="Search Gmail (e.g. from:alice subject:project)...">
        <button class="btn btn-primary px-4" type="submit">Search</button>
    </form>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card p-2">
                @forelse ($messages as $msg)
                    <a class="d-block p-3 rounded text-decoration-none text-reset {{ ($selected['id'] ?? null) === $msg['id'] ? 'bg-primary-subtle' : '' }} border-bottom"
                       href="{{ route('emails.index', ['q' => $query, 'message' => $msg['id']]) }}">
                        <div class="fw-semibold text-truncate">{{ $msg['subject'] }}</div>
                        <div class="small text-muted-cc text-truncate">{{ $msg['from'] }}</div>
                        <div class="small text-muted-cc text-truncate">{{ $msg['snippet'] }}</div>
                    </a>
                @empty
                    <div class="p-4 text-center small text-muted-cc">No messages found.</div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card p-4">
                @if ($selected)
                    <h2 class="h5 fw-bold mb-1">{{ $selected['subject'] }}</h2>
                    <div class="small text-muted-cc mb-3">
                        <div><strong>From:</strong> {{ $selected['from'] }}</div>
                        <div><strong>Date:</strong> {{ $selected['date'] }}</div>
                    </div>
                    <div class="p-3 rounded border surface mb-4" style="white-space: pre-wrap; max-height: 360px; overflow-y: auto;">{{ $selected['body'] ?: $selected['snippet'] }}</div>
                    <h3 class="h6 fw-bold mb-2">Reply (queues for approval)</h3>
                @else
                    <h2 class="h6 fw-bold mb-3">Compose email (queues for approval)</h2>
                @endif

                <form method="POST" action="{{ route('emails.send') }}">
                    @csrf
                    @if ($selected)
                        <input type="hidden" name="thread_id" value="{{ $selected['thread_id'] }}">
                        <input type="hidden" name="in_reply_to" value="{{ $selected['message_id_header'] }}">
                    @endif
                    <div class="mb-2">
                        <input class="form-control" type="email" name="to" placeholder="Recipient email" value="{{ $selected && preg_match('/<([^>]+)>/', $selected['from'], $m) ? $m[1] : ($selected['from'] ?? '') }}" required>
                    </div>
                    <div class="mb-2">
                        <input class="form-control" name="subject" placeholder="Subject" value="{{ $selected ? 'Re: '.preg_replace('/^Re:\s*/i', '', $selected['subject']) : '' }}" required>
                    </div>
                    <div class="mb-3">
                        <textarea class="form-control" name="body" rows="5" placeholder="Write your message..." required></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-shield-check me-1"></i> Queue to Send</button>
                        <button class="btn btn-outline-secondary" type="submit" formaction="{{ route('emails.draft') }}"><i class="bi bi-file-earmark-text me-1"></i> Save Gmail Draft</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
