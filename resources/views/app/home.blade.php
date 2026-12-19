<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Home - Caleb's Corner</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="chat-sidebar">
        <div class="d-flex justify-content-between align-items-center mb-3"><strong>Caleb's Corner</strong><button class="btn btn-sm btn-outline-secondary" data-theme-toggle title="Toggle theme"><i class="bi bi-circle-half"></i></button></div>
        <a class="btn btn-primary w-100 mb-3" href="{{ route('home') }}"><i class="bi bi-plus-lg"></i> New chat</a>
        <div class="small text-uppercase text-muted mb-2">Recent chats</div>
        @foreach($conversations as $chat)
            <a class="d-block text-decoration-none text-reset p-2 rounded {{ ($conversation?->id === $chat->id) ? 'bg-primary-subtle' : '' }}" href="{{ route('chats.show', $chat) }}">{{ $chat->title }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<button class="btn btn-link text-danger p-0">Logout</button></form>
    </aside>
    <main class="workspace p-3 p-lg-5">
        <div class="card p-3 p-lg-4 mx-auto" style="max-width:900px">
            <div id="messages" class="d-flex flex-column gap-3 mb-4" style="min-height:55vh">
                @foreach(($conversation?->messages ?? collect()) as $message)
                    <div class="{{ $message->role === 'user' ? 'ms-auto bg-primary text-white' : 'me-auto surface border' }} p-3" style="max-width:78%;border-radius:16px">{{ $message->content }}</div>
                @endforeach
            </div>
            <form id="assistant-form" class="d-flex gap-2">
                <input type="hidden" name="conversation_id" value="{{ $conversation?->id }}">
                <textarea name="message" class="form-control" rows="2" placeholder="Ask Caleb's Corner..." required></textarea>
                <button class="btn btn-outline-primary" type="button" data-voice-mic title="Speak"><i class="bi bi-mic"></i></button>
                <label class="form-check align-self-center text-nowrap"><input class="form-check-input" type="checkbox" data-read-aloud> Read aloud</label>
                <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i></button>
            </form>
        </div>
    </main>
</div>
<script>
document.getElementById('assistant-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget, data = new FormData(form), box = document.getElementById('messages');
    const text = data.get('message');
    box.insertAdjacentHTML('beforeend', `<div class="ms-auto bg-primary text-white p-3" style="max-width:78%;border-radius:16px"></div>`);
    box.lastElementChild.textContent = text;
    const pending = document.createElement('div'); pending.className='me-auto surface border p-3'; pending.textContent='Thinking…'; box.append(pending);
    const response = await fetch('{{ route('assistant.messages') }}', {method:'POST', headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}, body:data});
    const payload = await response.json(); pending.remove();
    const reply = document.createElement('div'); reply.className='me-auto surface border p-3'; reply.style.maxWidth='78%'; reply.style.borderRadius='16px'; reply.textContent=payload.reply || 'The assistant is unavailable.'; box.append(reply);
    if (form.querySelector('[data-read-aloud]').checked && 'speechSynthesis' in window) speechSynthesis.speak(new SpeechSynthesisUtterance(payload.reply || ''));
    form.querySelector('[name=conversation_id]').value=payload.conversation_id; form.querySelector('[name=message]').value='';
});
</script>
</body>
</html>
