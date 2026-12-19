@extends('layouts.app', ['title' => "Home — Caleb's Corner"])

@section('sidebar_extra')
    <div class="pt-2 border-top d-flex flex-column gap-2 overflow-hidden">
        <a class="btn btn-primary btn-sm w-100" href="{{ route('home') }}?new=1">
            <i class="bi bi-plus-lg me-1"></i> New chat
        </a>
        <div class="small text-uppercase text-muted-cc fw-semibold px-1" style="font-size: 0.7rem;">Recent chats</div>
        <div class="d-grid gap-1 overflow-y-auto" style="max-height: 36vh;">
            @forelse ($conversations as $chat)
                <div class="chat-history-item {{ $conversation?->id === $chat->id ? 'active' : '' }}">
                    <a href="{{ route('chats.show', $chat) }}" title="{{ $chat->title }}">{{ $chat->title }}</a>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-link text-muted-cc p-0 px-1" type="button" data-bs-toggle="dropdown" aria-label="Chat options">
                            <i class="bi bi-three-dots"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li>
                                <button class="dropdown-item small" type="button" data-rename-url="{{ route('chats.update', $chat) }}" data-rename-title="{{ $chat->title }}" onclick="renameChat(this)">
                                    <i class="bi bi-pencil me-1"></i> Rename
                                </button>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('chats.destroy', $chat) }}" onsubmit="return confirm('Delete this conversation?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="dropdown-item small text-danger" type="submit">
                                        <i class="bi bi-trash me-1"></i> Delete
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            @empty
                <div class="small text-muted-cc px-1">No conversations yet.</div>
            @endforelse
        </div>
    </div>
@endsection

@section('content')
<div class="mx-auto" style="max-width: 920px;">
    @if ($dueReminders->isNotEmpty())
        <div class="card p-3 mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-bell text-primary me-1"></i> Due follow-ups</h2>
                <span class="badge text-bg-primary">{{ $dueReminders->count() }}</span>
            </div>
            <div class="d-grid gap-2">
                @foreach ($dueReminders as $reminder)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small border-top pt-2">
                        <div>
                            <a class="fw-semibold text-decoration-none" href="{{ route('leads.show', $reminder->lead) }}">{{ $reminder->lead->business_name }}</a>
                            <span class="text-muted-cc ms-1">· due {{ $reminder->due_at->diffForHumans() }}</span>
                        </div>
                        <span class="badge {{ $reminder->status === 'drafted' ? 'text-bg-warning' : 'text-bg-secondary' }}">{{ $reminder->status }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div id="pending-actions-container" class="d-grid gap-2 mb-3">
        @foreach ($pendingActions as $action)
            <div class="pending-action-card p-3" id="pending-action-{{ $action->id }}">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <span class="badge text-bg-warning me-1">Approval required</span>
                        <strong class="small">{{ str_replace('_', ' ', ucfirst($action->type)) }}</strong>
                    </div>
                </div>
                <div class="small mb-2">
                    @if (!empty($action->payload['to']))<div><strong>To:</strong> {{ $action->payload['to'] }}</div>@endif
                    @if (!empty($action->payload['subject']))<div><strong>Subject:</strong> {{ $action->payload['subject'] }}</div>@endif
                    @if (!empty($action->payload['body']))<div class="mt-1 p-2 rounded surface border" style="white-space: pre-wrap;">{{ $action->payload['body'] }}</div>@endif
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('pending-actions.approve', $action) }}">
                        @csrf
                        <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Approve</button>
                    </form>
                    <form method="POST" action="{{ route('pending-actions.reject', $action) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-x-lg me-1"></i>Reject</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card p-3 p-lg-4">
        <div id="messages" class="d-flex flex-column gap-3 mb-4" style="min-height: 52vh; max-height: 62vh; overflow-y: auto;">
            @forelse (($conversation?->messages ?? collect()) as $message)
                <div class="{{ $message->role === 'user' ? 'ms-auto chat-bubble-user' : 'me-auto chat-bubble-assistant' }} p-3">
                    <div>{{ $message->content }}</div>
                    @if ($message->role === 'assistant' && $message->provider)
                        <div class="small text-muted-cc mt-1" style="font-size: 0.72rem;">via {{ $message->provider }}</div>
                    @endif
                </div>
            @empty
                <div id="empty-chat-hint" class="text-center text-muted-cc my-auto py-5">
                    <i class="bi bi-stars fs-1 text-primary d-block mb-2"></i>
                    <h2 class="h5 fw-bold text-body mb-1">Welcome back, Caleb</h2>
                    <p class="small mb-0">Ask me to check emails, find leads, extract a job URL, export PDFs, or draft a follow-up.</p>
                </div>
            @endforelse
        </div>

        <form id="assistant-form" class="d-flex flex-column gap-2">
            @csrf
            <input type="hidden" name="conversation_id" value="{{ request()->boolean('new') ? '' : $conversation?->id }}">
            <textarea name="message" class="form-control" rows="2" placeholder="Ask Caleb's Corner..." required></textarea>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-primary" type="button" data-voice-mic title="Speak">
                        <i class="bi bi-mic"></i>
                    </button>
                    <label class="form-check form-check-inline mb-0 small" data-read-aloud-wrap>
                        <input class="form-check-input" type="checkbox" data-read-aloud>
                        <span class="form-check-label">Read aloud</span>
                    </label>
                </div>
                <button id="assistant-send-btn" class="btn btn-primary px-4" type="submit">
                    <i class="bi bi-send me-1"></i> Send
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function renameChat(button) {
    const next = prompt('Rename conversation:', button.dataset.renameTitle || '');
    if (!next || !next.trim()) return;
    fetch(button.dataset.renameUrl, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ title: next.trim() })
    }).then(() => location.reload()).catch(() => window.showToast('Could not rename chat.', 'error'));
}

function typeText(target, text, done) {
    let i = 0;
    const step = Math.max(1, Math.ceil(text.length / 80));
    const timer = setInterval(() => {
        i += step;
        target.textContent = text.slice(0, i);
        if (i >= text.length) {
            clearInterval(timer);
            if (done) done();
        }
    }, 16);
}

function renderPendingActionCard(action) {
    const container = document.getElementById('pending-actions-container');
    if (!container || !action) return;

    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const card = document.createElement('div');
    card.className = 'pending-action-card p-3';
    card.id = `pending-action-${action.id}`;

    const header = document.createElement('div');
    header.className = 'mb-2';
    header.innerHTML = '<span class="badge text-bg-warning me-1">Approval required</span>';
    const title = document.createElement('strong');
    title.className = 'small';
    title.textContent = action.type.replaceAll('_', ' ');
    header.append(title);

    const details = document.createElement('div');
    details.className = 'small mb-2';
    if (action.payload?.to) {
        const d = document.createElement('div');
        d.textContent = `To: ${action.payload.to}`;
        details.append(d);
    }
    if (action.payload?.subject) {
        const d = document.createElement('div');
        d.textContent = `Subject: ${action.payload.subject}`;
        details.append(d);
    }
    if (action.payload?.body) {
        const d = document.createElement('div');
        d.className = 'mt-1 p-2 rounded surface border';
        d.style.whiteSpace = 'pre-wrap';
        d.textContent = action.payload.body;
        details.append(d);
    }

    const actionsRow = document.createElement('div');
    actionsRow.className = 'd-flex gap-2';

    const makeForm = (url, label, cls) => {
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = url;
        const t = document.createElement('input');
        t.type = 'hidden';
        t.name = '_token';
        t.value = csrf;
        const b = document.createElement('button');
        b.type = 'submit';
        b.className = `btn btn-sm ${cls}`;
        b.textContent = label;
        f.append(t, b);
        return f;
    };

    actionsRow.append(
        makeForm(action.approve_url, 'Approve', 'btn-success'),
        makeForm(action.reject_url, 'Reject', 'btn-outline-danger')
    );

    card.append(header, details, actionsRow);
    container.prepend(card);
}

const form = document.getElementById('assistant-form');
form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const box = document.getElementById('messages');
    const sendBtn = document.getElementById('assistant-send-btn');
    const textarea = form.querySelector('[name=message]');
    const text = textarea.value.trim();
    if (!text) return;

    document.getElementById('empty-chat-hint')?.remove();

    const userBubble = document.createElement('div');
    userBubble.className = 'ms-auto chat-bubble-user p-3';
    userBubble.textContent = text;
    box.append(userBubble);

    const thinking = document.createElement('div');
    thinking.className = 'me-auto chat-bubble-assistant p-3 text-muted-cc';
    thinking.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Thinking…';
    box.append(thinking);
    box.scrollTop = box.scrollHeight;

    const formData = new FormData(form);
    textarea.value = '';
    sendBtn.disabled = true;

    try {
        const response = await fetch('{{ route('assistant.messages') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json'
            },
            body: formData
        });
        const payload = await response.json();
        thinking.remove();

        const bubble = document.createElement('div');
        bubble.className = 'me-auto chat-bubble-assistant p-3';
        const textEl = document.createElement('div');
        bubble.append(textEl);
        box.append(bubble);

        const replyText = payload.reply || payload.error || 'The assistant is unavailable.';
        typeText(textEl, replyText, () => {
            if (payload.provider) {
                const meta = document.createElement('div');
                meta.className = 'small text-muted-cc mt-1';
                meta.style.fontSize = '0.72rem';
                meta.textContent = `via ${payload.provider}`;
                bubble.append(meta);
            }
            box.scrollTop = box.scrollHeight;
        });

        if (payload.conversation_id) {
            form.querySelector('[name=conversation_id]').value = payload.conversation_id;
        }
        if (payload.pending_action) {
            renderPendingActionCard(payload.pending_action);
        }
        if (form.querySelector('[data-read-aloud]')?.checked && 'speechSynthesis' in window) {
            speechSynthesis.speak(new SpeechSynthesisUtterance(replyText));
        }
    } catch (err) {
        thinking.remove();
        window.showToast('Failed to reach assistant.', 'error');
    } finally {
        sendBtn.disabled = false;
    }
});
</script>
@endpush
