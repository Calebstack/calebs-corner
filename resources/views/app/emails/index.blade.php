@extends('layouts.app', ['title' => "Emails — Caleb's Corner"])

@section('content')
<div class="page">
<div class="page-head">
    <div>
        <span class="eyebrow">Inbox</span>
        <h1>Emails</h1>
        <p>
            @if ($activeAccount)
                Active account: <strong>{{ $activeAccount->email }}</strong>
                @if ($activeAccount->needs_reconnect)
                    <span class="pill is-rejected ms-1">Needs reconnect</span>
                @endif
            @else
                No Gmail account connected yet
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        @if ($activeAccount)
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('emails.index', array_filter(['q' => $query, 'message' => $selected['id'] ?? null, 'refresh' => 1])) }}">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </a>
        @endif
        <a class="btn btn-primary btn-sm" href="{{ route('gmail.connect') }}">
            <i class="bi bi-google me-1"></i> Connect Gmail
        </a>
    </div>
</div>

@if ($error)
    <div class="alert alert-warning small">{{ $error }}</div>
@endif

@if ($pendingEmailActions->isNotEmpty())
    <div class="card panel mb-4">
        <h2 class="section-title"><span class="ico is-butter"><i class="bi bi-shield-check"></i></span> Pending email approvals</h2>
        @foreach ($pendingEmailActions as $action)
            <div class="pending-action-card p-3 ps-4 mb-2">
                @php
                    $sigIncluded = array_key_exists('include_signature', $action->payload ?? []) ? (bool) $action->payload['include_signature'] : true;
                @endphp
                <div class="small mb-2">
                    <strong>{{ str_replace('_', ' ', ucfirst($action->type)) }}</strong>
                    @if (!empty($action->payload['to'])) — To: {{ $action->payload['to'] }} @endif
                    @if (!empty($action->payload['subject'])) ({{ $action->payload['subject'] }}) @endif
                    <span class="badge {{ $sigIncluded ? 'text-bg-primary-subtle text-primary-emphasis' : 'text-bg-secondary' }} ms-1">
                        {{ $sigIncluded ? 'Signature attached' : 'No signature' }}
                    </span>
                </div>
                @if (!empty($action->payload['body']))
                    <div class="small p-2 surface border rounded mb-2" style="white-space: pre-wrap;">{{ $action->payload['body'] }}</div>
                @endif
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="POST" action="{{ route('pending-actions.approve', $action) }}" class="d-flex flex-wrap align-items-center gap-3">
                        @csrf
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="include_signature" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="include_signature" value="1" id="email-pending-sig-{{ $action->id }}" {{ $sigIncluded ? 'checked' : '' }}>
                            <label class="form-check-label small" for="email-pending-sig-{{ $action->id }}">Signature</label>
                        </div>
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
    <div class="card empty-state">
        <span class="ico"><i class="bi bi-envelope-open"></i></span>
        <h3>No inbox connected yet</h3>
        <p class="mb-2">Connect a Google account to read, search, draft, and reply to emails right here.</p>
        <div><a class="btn btn-primary" href="{{ route('gmail.connect') }}">Connect Gmail</a></div>
    </div>
@else
    <form class="card panel mb-3 d-flex flex-row gap-2" style="padding:.75rem" method="GET" action="{{ route('emails.index') }}">
        <input class="form-control" name="q" value="{{ $query }}" placeholder="Search Gmail (e.g. from:alice subject:project)...">
        <button class="btn btn-primary px-4 text-nowrap" type="submit"><i class="bi bi-search me-1"></i> Search</button>
    </form>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card mail-list">
                @forelse ($messages as $msg)
                    <a class="mail-item {{ ($selected['id'] ?? null) === $msg['id'] ? 'is-active' : '' }}"
                       href="{{ route('emails.index', ['q' => $query, 'message' => $msg['id']]) }}">
                        <span class="co-avatar flex-none">{{ strtoupper(substr(trim(preg_replace('/[<"].*/', '', $msg['from'])) ?: $msg['from'], 0, 1)) }}</span>
                        <span style="min-width:0">
                            <div class="subject text-truncate">{{ $msg['subject'] }}</div>
                            <div class="from text-truncate">{{ $msg['from'] }}</div>
                            <div class="snip text-truncate">{{ $msg['snippet'] }}</div>
                        </span>
                    </a>
                @empty
                    <div class="empty-state" style="padding:2rem 1rem"><span class="ico"><i class="bi bi-inbox"></i></span><h3>Nothing here</h3><p class="small mb-0">No messages found.</p></div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card panel-lg">
                @if ($selected)
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h2 class="h4 mb-2">{{ $selected['subject'] }}</h2>
                            <div class="small text-muted-cc">
                                <div><strong>From:</strong> {{ $selected['from'] }}</div>
                                <div><strong>Date:</strong> {{ $selected['date'] }}</div>
                            </div>
                        </div>
                        @if (!empty($selected['body_html']))
                            <div class="btn-group btn-group-sm" role="group" aria-label="Email view mode">
                                <button type="button" class="btn btn-primary" data-email-view="html">Design</button>
                                <button type="button" class="btn btn-outline-secondary" data-email-view="text">Plain text</button>
                            </div>
                        @endif
                    </div>

                    @if (!empty($selected['body_html']))
                        @php
                            $safeSrcdoc = '<base target="_blank">' . $selected['body_html'];
                        @endphp
                        <div id="email-html-view" class="mb-4">
                            <iframe
                                sandbox="allow-popups allow-popups-to-escape-sandbox"
                                referrerpolicy="no-referrer"
                                srcdoc="{{ $safeSrcdoc }}"
                                title="Email content"
                                class="w-100 rounded border"
                                style="height: 460px; background: #ffffff; resize: vertical;"
                            ></iframe>
                        </div>
                        <div id="email-text-view" class="p-3 rounded border surface mb-4 d-none" style="white-space: pre-wrap; max-height: 420px; overflow-y: auto;">{{ $selected['body'] ?: $selected['snippet'] }}</div>
                    @else
                        <div class="p-3 rounded border surface mb-4" style="white-space: pre-wrap; max-height: 420px; overflow-y: auto;">{{ $selected['body'] ?: $selected['snippet'] }}</div>
                    @endif
                    <h3 class="h6 fw-bold mb-2">Reply (queues for approval)</h3>
                @else
                    <h2 class="h6 fw-bold mb-3">Compose email (queues for approval)</h2>
                @endif

                <div class="ai-box mb-4"><div class="inner">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h6 fw-bold mb-0"><i class="bi bi-stars text-primary me-1"></i> AI Email Assistant</h3>
                        <span id="email-ai-provider" class="small text-muted-cc"></span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="btn-ai-chip" data-ai-chip="Summarize this email in 3 short bullet points.">Summarize</button>
                        <button type="button" class="btn-ai-chip" data-ai-chip="Draft a clear, friendly, professional reply to this email.">Smart reply</button>
                        <button type="button" class="btn-ai-chip" data-ai-chip="Draft a polite decline to this email.">Polite decline</button>
                        <button type="button" class="btn-ai-chip" data-ai-chip="Draft a brief follow-up email checking in on this thread.">Follow-up</button>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <div class="position-relative">
                            <textarea id="email-ai-prompt" class="form-control form-control-sm pe-5" rows="2" placeholder="Tell AI what to do (e.g. 'Reply saying I am free Tuesday at 2pm' or 'Make the draft shorter')..."></textarea>
                            <button class="icon-btn position-absolute top-0 end-0 m-1" type="button" data-voice-mic data-voice-target="#email-ai-prompt" title="Speak prompt">
                                <i class="bi bi-mic"></i>
                            </button>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary" id="email-ai-fill-btn">
                                <i class="bi bi-magic me-1"></i> Ask AI &amp; Fill Form
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="email-ai-queue-btn">
                                <i class="bi bi-shield-check me-1"></i> Draft &amp; Queue Approval
                            </button>
                            <label class="read-aloud ms-auto" data-read-aloud-wrap>
                                <input class="form-check-input" type="checkbox" id="email-read-aloud" data-read-aloud>
                                <span><i class="bi bi-volume-up me-1"></i>Read aloud</span>
                            </label>
                        </div>
                        <div id="email-ai-summary" class="small p-2 rounded surface border d-none" style="white-space: pre-wrap;"></div>
                    </div>
                </div></div>

                <form id="email-compose-form" method="POST" action="{{ route('emails.send') }}">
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
                    <div class="mb-2 position-relative">
                        <textarea id="email-compose-body" class="form-control pe-5" name="body" rows="5" placeholder="Write your message..." required></textarea>
                        <button class="icon-btn position-absolute top-0 end-0 m-2" type="button" data-voice-mic data-voice-target="#email-compose-body" title="Dictate email body">
                            <i class="bi bi-mic"></i>
                        </button>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="include_signature" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="include_signature" value="1" id="email-include-signature" checked>
                        <label class="form-check-label small" for="email-include-signature">Include saved HTML signature</label>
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
</div>
@endsection

@push('scripts')
@if ($activeAccount)
<script>
(() => {
    const promptEl = document.getElementById('email-ai-prompt');
    const summaryEl = document.getElementById('email-ai-summary');
    const providerEl = document.getElementById('email-ai-provider');
    const fillBtn = document.getElementById('email-ai-fill-btn');
    const queueBtn = document.getElementById('email-ai-queue-btn');
    const form = document.getElementById('email-compose-form');
    const selectedMessageId = @json($selected['id'] ?? null);

    document.querySelectorAll('[data-ai-chip]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (promptEl) promptEl.value = chip.dataset.aiChip;
        });
    });

    async function runEmailAi(queue) {
        const prompt = (promptEl?.value || '').trim();
        if (!prompt) {
            window.showToast('Type what you want the AI to do first.', 'info');
            return;
        }

        fillBtn.disabled = true;
        queueBtn.disabled = true;
        summaryEl.classList.remove('d-none');
        summaryEl.textContent = 'Thinking…';

        try {
            const res = await fetch('{{ route('emails.ai.assist') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ prompt, message_id: selectedMessageId, queue })
            });
            const data = await res.json();

            if (!res.ok || !data.ok) {
                summaryEl.textContent = data.error || 'AI could not complete that request.';
                window.showToast(data.error || 'AI unavailable.', 'error');
                return;
            }

            providerEl.textContent = data.provider ? `via ${data.provider}` : '';
            summaryEl.textContent = data.summary || 'Done.';

            if (data.to && form.querySelector('[name=to]')) form.querySelector('[name=to]').value = data.to;
            if (data.subject && form.querySelector('[name=subject]')) form.querySelector('[name=subject]').value = data.subject;
            if (data.body && form.querySelector('[name=body]')) form.querySelector('[name=body]').value = data.body;

            const readAloud = document.getElementById('email-read-aloud')?.checked;
            if (readAloud && 'speechSynthesis' in window) {
                const spoken = [data.summary, data.body].filter(Boolean).join('. ');
                if (spoken) speechSynthesis.speak(new SpeechSynthesisUtterance(spoken));
            }

            if (data.queued) {
                window.showToast('Queued for approval! Refreshing to show Approve card…', 'success');
                setTimeout(() => location.reload(), 900);
            } else {
                window.showToast('AI draft filled into the form.', 'success');
            }
        } catch (err) {
            summaryEl.textContent = 'Could not reach the AI assistant.';
            window.showToast('Network error.', 'error');
        } finally {
            fillBtn.disabled = false;
            queueBtn.disabled = false;
        }
    }

    document.querySelectorAll('[data-email-view]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.emailView;
            const htmlView = document.getElementById('email-html-view');
            const textView = document.getElementById('email-text-view');
            if (!htmlView || !textView) return;

            htmlView.classList.toggle('d-none', mode !== 'html');
            textView.classList.toggle('d-none', mode !== 'text');

            document.querySelectorAll('[data-email-view]').forEach((other) => {
                const active = other.dataset.emailView === mode;
                other.classList.toggle('btn-primary', active);
                other.classList.toggle('btn-outline-secondary', !active);
            });
        });
    });

    fillBtn?.addEventListener('click', () => runEmailAi(false));
    queueBtn?.addEventListener('click', () => runEmailAi(true));
})();
</script>
@endif
@endpush
