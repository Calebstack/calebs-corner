@extends('layouts.app', ['title' => "Settings — Caleb's Corner"])

@section('content')
<h1 class="h3 fw-bold mb-4">Settings</h1>

<div class="card p-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Connected Gmail accounts</h2>
        <a class="btn btn-primary btn-sm" href="{{ route('gmail.connect') }}">
            <i class="bi bi-plus-lg me-1"></i> Add Gmail account
        </a>
    </div>

    @forelse ($accounts as $account)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top py-3">
            <div>
                <div class="fw-semibold">
                    {{ $account->email }}
                    @if ($account->is_active)
                        <span class="badge text-bg-success ms-1">Active</span>
                    @endif
                    @if ($account->needs_reconnect)
                        <span class="badge text-bg-danger ms-1">Needs reconnect</span>
                    @endif
                </div>
                @if ($account->name)
                    <div class="small text-muted-cc">{{ $account->name }}</div>
                @endif
            </div>
            <div class="d-flex gap-2">
                @if (! $account->is_active)
                    <form method="POST" action="{{ route('gmail.activate', $account) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary" type="submit">Switch active</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('gmail.disconnect', $account) }}" onsubmit="return confirm('Disconnect {{ $account->email }}?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit">Disconnect</button>
                </form>
            </div>
        </div>
    @empty
        <p class="small text-muted-cc mb-0">No Gmail accounts connected yet.</p>
    @endforelse
</div>

<div class="card p-4 mb-3">
    <h2 class="h5 fw-bold mb-3">AI provider order &amp; status</h2>
    @foreach ($providers as $index => $provider)
        @php
            $cooling = $provider->state?->cooldown_until?->isFuture() ?? false;
            $enabled = (bool) config("ai.providers.{$provider->provider}.enabled", false);
        @endphp
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top py-2">
            <div>
                <strong>{{ $index + 1 }}. {{ ucfirst($provider->provider) }}</strong>
                <span class="small text-muted-cc ms-1">{{ config("ai.providers.{$provider->provider}.model") }}</span>
                @if ($cooling && $provider->state?->last_error)
                    <div class="small text-danger">{{ str($provider->state->last_error)->limit(140) }}</div>
                @endif
            </div>
            <div>
                @if (! $enabled)
                    <span class="badge text-bg-secondary">Disabled</span>
                @elseif ($cooling)
                    <span class="badge text-bg-warning">Cooling down until {{ $provider->state->cooldown_until->format('M j H:i') }}</span>
                @else
                    <span class="badge text-bg-success">Ready</span>
                @endif
            </div>
        </div>
    @endforeach
</div>

<div class="card p-4" style="max-width: 520px;">
    <h2 class="h5 fw-bold mb-3">Change password</h2>
    <form method="POST" action="{{ route('settings.password') }}">
        @csrf
        @method('PATCH')
        <div class="mb-2">
            <label class="form-label small">Current password</label>
            <input class="form-control" name="current_password" type="password" required>
        </div>
        <div class="mb-2">
            <label class="form-label small">New password</label>
            <input class="form-control" name="password" type="password" required>
        </div>
        <div class="mb-3">
            <label class="form-label small">Confirm new password</label>
            <input class="form-control" name="password_confirmation" type="password" required>
        </div>
        <button class="btn btn-primary" type="submit">Change password</button>
    </form>
</div>

<div class="card p-4 mt-3">
    <h2 class="h5 fw-bold mb-2">Email signature</h2>
    <p class="small text-muted-cc mb-3">
        Paste trusted HTML for the signature automatically appended to Gmail drafts and sent messages (you can toggle it off per email). Logo images should use public HTTPS URLs.
    </p>
    <form method="POST" action="{{ route('settings.signature') }}">
        @csrf
        @method('PATCH')
        <textarea id="signature-html" class="form-control font-monospace small" name="email_signature_html" rows="8" maxlength="30000" placeholder="Paste your HTML email signature here...">{{ auth()->user()->email_signature_html }}</textarea>
        <div class="mt-3">
            <div class="small fw-semibold mb-2">Live preview</div>
            <iframe
                id="signature-preview"
                title="Email signature preview"
                class="border rounded bg-white w-100"
                style="height: 220px;"
                sandbox="allow-popups allow-popups-to-escape-sandbox"
                referrerpolicy="no-referrer"
            ></iframe>
        </div>
        <button class="btn btn-primary mt-3" type="submit">Save signature</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const signatureInput = document.getElementById('signature-html');
    const signaturePreview = document.getElementById('signature-preview');
    if (!signatureInput || !signaturePreview) return;

    const updateSignaturePreview = () => {
        const html = signatureInput.value.trim();
        signaturePreview.srcdoc = html
            ? `<!doctype html><html><head><base target="_blank"><style>body{margin:16px;background:#fff;}</style></head><body>${html}</body></html>`
            : '<!doctype html><html><body style="margin:16px;font-family:Arial,sans-serif;color:#666;font-size:13px;">No signature saved yet.</body></html>';
    };

    signatureInput.addEventListener('input', updateSignaturePreview);
    updateSignaturePreview();
})();
</script>
@endpush
