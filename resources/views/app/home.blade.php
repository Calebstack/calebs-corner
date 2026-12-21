@extends('layouts.app', ['title' => "Caleb's Assistant — Caleb's Corner"])

@section('sidebar_extra')
    <div class="co-side-section">
        <div class="co-nav-label mb-0">Assistant chats</div>
        <a class="btn btn-primary btn-sm w-100" href="{{ route('home') }}?new=1">
            <i class="bi bi-plus-lg me-1"></i> New chat
        </a>
        <div class="d-grid gap-1 overflow-y-auto overflow-x-hidden" style="max-height: 30vh;">
            @forelse ($conversations as $chat)
                <div class="chat-history-item {{ $conversation?->id === $chat->id ? 'active' : '' }}">
                    <a href="{{ route('chats.show', $chat) }}" title="{{ $chat->title }}">{{ $chat->title }}</a>
                    <div class="dropdown flex-shrink-0">
                        <button class="chat-history-dots" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Chat options">
                            <i class="bi bi-three-dots"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end chat-history-menu">
                            <li>
                                <button class="dropdown-item" type="button" data-rename-url="{{ route('chats.update', $chat) }}" data-rename-title="{{ $chat->title }}" onclick="renameChat(this)">
                                    <i class="bi bi-pencil"></i><span>Rename</span>
                                </button>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('chats.destroy', $chat) }}" onsubmit="return confirm('Delete this conversation?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="dropdown-item is-danger" type="submit">
                                        <i class="bi bi-trash"></i><span>Delete</span>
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
<div class="page assistant-wrap">
    <div class="page-head">
        <div>
            <span class="eyebrow">Your sidekick</span>
            <h1>Caleb's Assistant</h1>
            <p>Check emails, hunt leads, extract jobs, export PDFs and draft follow-ups, all by just asking.</p>
        </div>
    </div>

    @if ($dueReminders->isNotEmpty())
        <div class="card panel mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="section-title mb-0"><span class="ico is-butter"><i class="bi bi-bell"></i></span> Due follow-ups</h2>
                <span class="pill is-cooling">{{ $dueReminders->count() }} due</span>
            </div>
            @foreach ($dueReminders as $reminder)
                <div class="mini-row">
                    <div>
                        <a class="fw-semibold text-decoration-none" href="{{ route('leads.show', $reminder->lead) }}">{{ $reminder->lead->business_name }}</a>
                        <span class="text-muted-cc ms-1 small">due {{ $reminder->due_at->diffForHumans() }}</span>
                    </div>
                    <span class="badge {{ $reminder->status === 'drafted' ? 'text-bg-warning' : 'text-bg-secondary' }}">{{ $reminder->status }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div id="pending-actions-container" class="d-grid gap-2 mb-3">
        @foreach ($pendingActions as $action)
            @php
                $isEmailAction = in_array($action->type, ['send_email', 'send_followup', 'draft_reply'], true);
            @endphp
            <div class="pending-action-card p-3 ps-4" id="pending-action-{{ $action->id }}">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <span class="badge text-bg-warning me-1">Approval required</span>
                        <strong class="small">{{ str_replace('_', ' ', ucfirst($action->type)) }}</strong>
                    </div>
                </div>
                @if ($isEmailAction)
                    <form method="POST" action="{{ route('pending-actions.approve', $action) }}" class="d-grid gap-2 mb-2">
                        @csrf
                        <input class="form-control form-control-sm" type="email" name="to" value="{{ $action->payload['to'] ?? '' }}" placeholder="Recipient email" required>
                        <input class="form-control form-control-sm" type="text" name="subject" value="{{ $action->payload['subject'] ?? '' }}" placeholder="Subject" required>
                        <div class="position-relative">
                            <textarea id="pending-body-{{ $action->id }}" class="form-control form-control-sm pe-5" name="body" rows="4" placeholder="Email body...">{{ $action->payload['body'] ?? '' }}</textarea>
                            <button class="icon-btn position-absolute top-0 end-0 m-1" type="button" data-voice-mic data-voice-target="#pending-body-{{ $action->id }}" title="Edit body by voice">
                                <i class="bi bi-mic"></i>
                            </button>
                        </div>
                        @php
                            $sigIncluded = array_key_exists('include_signature', $action->payload ?? []) ? (bool) $action->payload['include_signature'] : true;
                        @endphp
                        <div class="form-check form-switch mb-1">
                            <input type="hidden" name="include_signature" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="include_signature" value="1" id="pending-sig-{{ $action->id }}" {{ $sigIncluded ? 'checked' : '' }}>
                            <label class="form-check-label small" for="pending-sig-{{ $action->id }}">Include HTML signature</label>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-success" type="submit" name="action_mode" value="send">
                                <i class="bi bi-send me-1"></i>Send Now
                            </button>
                            <button class="btn btn-sm btn-outline-secondary" type="submit" name="action_mode" value="draft">
                                <i class="bi bi-file-earmark-text me-1"></i>Save Draft
                            </button>
                            <button class="btn btn-sm btn-outline-danger ms-auto" type="submit" form="reject-pending-{{ $action->id }}">
                                <i class="bi bi-x-lg me-1"></i>Reject
                            </button>
                        </div>
                    </form>
                    <form id="reject-pending-{{ $action->id }}" method="POST" action="{{ route('pending-actions.reject', $action) }}">@csrf</form>
                @else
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
                @endif
            </div>
        @endforeach
    </div>

    <div class="card chat-card">
        <div id="messages" class="chat-stream">
            @forelse (($conversation?->messages ?? collect()) as $message)
                <div class="{{ $message->role === 'user' ? 'ms-auto chat-bubble-user' : 'me-auto chat-bubble-assistant' }} p-3">
                    <div>{{ $message->content }}</div>
                    @if (!empty($message->meta['attachments']))
                        <div class="chat-msg-attachments mt-2">
                            @foreach ($message->meta['attachments'] as $att)
                                @if (!empty($att['is_image']))
                                    <a href="{{ $att['url'] }}" target="_blank" rel="noopener">
                                        <img src="{{ $att['url'] }}" alt="{{ $att['name'] }}" class="chat-msg-thumb">
                                    </a>
                                @else
                                    <a href="{{ $att['url'] }}" target="_blank" rel="noopener" class="chat-attachment-chip">
                                        <i class="bi bi-file-earmark-text"></i> {{ $att['name'] }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    @if ($message->role === 'assistant' && $message->provider)
                        <div class="small text-muted-cc mt-1" style="font-size: 0.72rem;">via {{ $message->provider }}</div>
                    @endif
                </div>
            @empty
                <div id="empty-chat-hint" class="chat-intro">
                    @include('partials.logo', ['size' => 64])
                    <h2>Welcome back, Caleb.</h2>
                    <p class="text-muted-cc mb-0">What are we getting done today? Pick a starter or just type.</p>
                    <div class="chip-row">
                        <button type="button" class="prompt-chip" data-prompt-chip="Check my latest emails and summarise anything important.">Check my emails</button>
                        <button type="button" class="prompt-chip" data-prompt-chip="Find me new leads for businesses without a website.">Find leads</button>
                        <button type="button" class="prompt-chip" data-prompt-chip="Draft a friendly follow-up for my leads that haven't replied.">Draft a follow-up</button>
                        <button type="button" class="prompt-chip" data-prompt-chip="Show me remote Laravel jobs I should apply to.">Hunt jobs</button>
                    </div>
                </div>
            @endforelse
        </div>

        <form id="assistant-form" class="composer" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="conversation_id" value="{{ request()->boolean('new') ? '' : $conversation?->id }}">
            <input type="file" id="chat-attachments-input" name="attachments[]" multiple accept="image/*,.txt,.csv,.md,.json" class="d-none">
            <div class="composer-box">
                <div id="chat-attachment-preview" class="chat-attachment-preview d-none"></div>
                <textarea name="message" class="form-control" rows="2" placeholder="Ask Caleb's Corner anything..."></textarea>
                <div class="composer-bar">
                    <div class="d-flex align-items-center gap-2">
                        <button class="icon-btn" type="button" id="chat-attach-btn" title="Attach image or file">
                            <i class="bi bi-paperclip"></i>
                        </button>
                        <button class="icon-btn" type="button" data-voice-mic title="Speak">
                            <i class="bi bi-mic"></i>
                        </button>
                        <label class="read-aloud" data-read-aloud-wrap>
                            <input class="form-check-input" type="checkbox" data-read-aloud>
                            <span><i class="bi bi-volume-up me-1"></i>Read aloud</span>
                        </label>
                    </div>
                    <button id="assistant-send-btn" class="btn btn-primary send-btn px-4" type="submit">
                        Send <i class="bi bi-arrow-up-right"></i>
                    </button>
                </div>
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
    card.className = 'pending-action-card p-3 ps-4';
    card.id = `pending-action-${action.id}`;

    const header = document.createElement('div');
    header.className = 'd-flex justify-content-between align-items-start gap-2 mb-2';
    const headerInner = document.createElement('div');
    headerInner.innerHTML = '<span class="badge text-bg-warning me-1">Approval required</span>';
    const title = document.createElement('strong');
    title.className = 'small';
    title.textContent = action.type.replaceAll('_', ' ');
    headerInner.append(title);
    header.append(headerInner);

    const isEmail = ['send_email', 'send_followup', 'draft_reply'].includes(action.type);

    if (isEmail) {
        const approveForm = document.createElement('form');
        approveForm.method = 'POST';
        approveForm.action = action.approve_url;
        approveForm.className = 'd-grid gap-2 mb-2';

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrf;

        const toInput = document.createElement('input');
        toInput.type = 'email';
        toInput.name = 'to';
        toInput.required = true;
        toInput.className = 'form-control form-control-sm';
        toInput.placeholder = 'Recipient email';
        toInput.value = action.payload?.to || '';

        const subjectInput = document.createElement('input');
        subjectInput.type = 'text';
        subjectInput.name = 'subject';
        subjectInput.required = true;
        subjectInput.className = 'form-control form-control-sm';
        subjectInput.placeholder = 'Subject';
        subjectInput.value = action.payload?.subject || '';

        const bodyWrap = document.createElement('div');
        bodyWrap.className = 'position-relative';
        const bodyInput = document.createElement('textarea');
        bodyInput.id = `pending-body-${action.id}`;
        bodyInput.name = 'body';
        bodyInput.rows = 4;
        bodyInput.className = 'form-control form-control-sm pe-5';
        bodyInput.placeholder = 'Email body...';
        bodyInput.value = action.payload?.body || '';

        const micBtn = document.createElement('button');
        micBtn.type = 'button';
        micBtn.className = 'icon-btn position-absolute top-0 end-0 m-1';
        micBtn.setAttribute('data-voice-mic', '');
        micBtn.setAttribute('data-voice-target', `#pending-body-${action.id}`);
        micBtn.title = 'Edit body by voice';
        micBtn.innerHTML = '<i class="bi bi-mic"></i>';
        bodyWrap.append(bodyInput, micBtn);

        const sigWrap = document.createElement('div');
        sigWrap.className = 'form-check form-switch mb-1';
        const sigHidden = document.createElement('input');
        sigHidden.type = 'hidden';
        sigHidden.name = 'include_signature';
        sigHidden.value = '0';
        const sigInput = document.createElement('input');
        sigInput.type = 'checkbox';
        sigInput.role = 'switch';
        sigInput.className = 'form-check-input';
        sigInput.name = 'include_signature';
        sigInput.value = '1';
        sigInput.id = `pending-sig-${action.id}`;
        sigInput.checked = action.payload?.include_signature !== undefined ? Boolean(action.payload.include_signature) : true;
        const sigLabel = document.createElement('label');
        sigLabel.className = 'form-check-label small';
        sigLabel.setAttribute('for', sigInput.id);
        sigLabel.textContent = 'Include HTML signature';
        sigWrap.append(sigHidden, sigInput, sigLabel);

        const actionsRow = document.createElement('div');
        actionsRow.className = 'd-flex flex-wrap gap-2';

        const sendBtn = document.createElement('button');
        sendBtn.type = 'submit';
        sendBtn.name = 'action_mode';
        sendBtn.value = 'send';
        sendBtn.className = 'btn btn-sm btn-success';
        sendBtn.innerHTML = '<i class="bi bi-send me-1"></i>Send Now';

        const draftBtn = document.createElement('button');
        draftBtn.type = 'submit';
        draftBtn.name = 'action_mode';
        draftBtn.value = 'draft';
        draftBtn.className = 'btn btn-sm btn-outline-secondary';
        draftBtn.innerHTML = '<i class="bi bi-file-earmark-text me-1"></i>Save Draft';

        const rejectBtn = document.createElement('button');
        rejectBtn.type = 'submit';
        rejectBtn.setAttribute('form', `reject-pending-${action.id}`);
        rejectBtn.className = 'btn btn-sm btn-outline-danger ms-auto';
        rejectBtn.innerHTML = '<i class="bi bi-x-lg me-1"></i>Reject';

        actionsRow.append(sendBtn, draftBtn, rejectBtn);
        approveForm.append(csrfInput, toInput, subjectInput, bodyWrap, sigWrap, actionsRow);

        const rejectForm = document.createElement('form');
        rejectForm.id = `reject-pending-${action.id}`;
        rejectForm.method = 'POST';
        rejectForm.action = action.reject_url;
        const rejectCsrf = document.createElement('input');
        rejectCsrf.type = 'hidden';
        rejectCsrf.name = '_token';
        rejectCsrf.value = csrf;
        rejectForm.append(rejectCsrf);

        card.append(header, approveForm, rejectForm);
        container.prepend(card);
        window.initVoiceButtons?.(card);
        return;
    }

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
const attachBtn = document.getElementById('chat-attach-btn');
const attachInput = document.getElementById('chat-attachments-input');
const attachPreview = document.getElementById('chat-attachment-preview');
let selectedFiles = [];

function syncAttachInput() {
    if (!attachInput) return;
    const dt = new DataTransfer();
    selectedFiles.forEach((f) => dt.items.add(f));
    attachInput.files = dt.files;
}

function renderAttachPreview() {
    if (!attachPreview) return;
    attachPreview.innerHTML = '';
    if (selectedFiles.length === 0) {
        attachPreview.classList.add('d-none');
        return;
    }
    attachPreview.classList.remove('d-none');
    selectedFiles.forEach((file, idx) => {
        const chip = document.createElement('div');
        chip.className = 'chat-attachment-chip';
        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.onload = () => URL.revokeObjectURL(img.src);
            chip.append(img);
        } else {
            const icon = document.createElement('i');
            icon.className = 'bi bi-file-earmark-text';
            chip.append(icon);
        }
        const name = document.createElement('span');
        name.textContent = file.name;
        const rm = document.createElement('button');
        rm.type = 'button';
        rm.className = 'btn-close btn-close-sm';
        rm.setAttribute('aria-label', 'Remove attachment');
        rm.addEventListener('click', () => {
            selectedFiles.splice(idx, 1);
            syncAttachInput();
            renderAttachPreview();
        });
        chip.append(name, rm);
        attachPreview.append(chip);
    });
}

attachBtn?.addEventListener('click', () => attachInput?.click());
attachInput?.addEventListener('change', () => {
    const added = Array.from(attachInput.files || []);
    selectedFiles = [...selectedFiles, ...added].slice(0, 5);
    syncAttachInput();
    renderAttachPreview();
});

form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    window.resetVoiceFor?.(form);

    const box = document.getElementById('messages');
    const sendBtn = document.getElementById('assistant-send-btn');
    const textarea = form.querySelector('[name=message]');
    const text = textarea.value.trim();
    if (!text && selectedFiles.length === 0) return;

    document.getElementById('empty-chat-hint')?.remove();

    const userBubble = document.createElement('div');
    userBubble.className = 'ms-auto chat-bubble-user p-3';
    const userMsgEl = document.createElement('div');
    userMsgEl.textContent = text || 'Please inspect the attached file(s).';
    userBubble.append(userMsgEl);

    if (selectedFiles.length > 0) {
        const attWrap = document.createElement('div');
        attWrap.className = 'chat-msg-attachments mt-2';
        selectedFiles.forEach((file) => {
            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                img.className = 'chat-msg-thumb';
                attWrap.append(img);
            } else {
                const span = document.createElement('span');
                span.className = 'chat-attachment-chip';
                span.innerHTML = `<i class="bi bi-file-earmark-text"></i> ${file.name}`;
                attWrap.append(span);
            }
        });
        userBubble.append(attWrap);
    }

    box.append(userBubble);

    const thinking = document.createElement('div');
    thinking.className = 'me-auto chat-bubble-assistant p-3 text-muted-cc';
    thinking.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Thinking…';
    box.append(thinking);
    box.scrollTop = box.scrollHeight;

    const formData = new FormData(form);
    textarea.value = '';
    selectedFiles = [];
    if (attachInput) attachInput.value = '';
    renderAttachPreview();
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
