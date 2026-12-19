@extends('layouts.app', ['title' => "Settings — Caleb's Corner"])

@section('content')
<div class="page">
    <div class="page-head">
        <div>
            <span class="eyebrow">Control room</span>
            <h1>Settings</h1>
            <p>Accounts, AI providers, your password and your email signature.</p>
        </div>
    </div>

    <div class="card panel-lg mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="section-title mb-0"><span class="ico is-coral"><i class="bi bi-google"></i></span> Connected Gmail accounts</h2>
            <a class="btn btn-primary btn-sm" href="{{ route('gmail.connect') }}">
                <i class="bi bi-plus-lg me-1"></i> Add Gmail account
            </a>
        </div>

        @forelse ($accounts as $account)
            <div class="acct-row">
                <span class="co-avatar is-lg {{ $account->is_active ? 'is-green' : '' }}">{{ strtoupper(substr($account->email, 0, 1)) }}</span>
                <div class="grow flex-grow-1">
                    <div class="fw-semibold">
                        {{ $account->email }}
                        @if ($account->is_active)
                            <span class="pill is-active ms-1">Active</span>
                        @endif
                        @if ($account->needs_reconnect)
                            <span class="pill is-rejected ms-1">Needs reconnect</span>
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
            <div class="empty-state" style="padding:1.5rem"><span class="ico"><i class="bi bi-envelope-plus"></i></span><p class="small mb-0">No Gmail accounts connected yet.</p></div>
        @endforelse
    </div>

    <div class="card panel-lg mb-3">
        <h2 class="section-title"><span class="ico is-blue"><i class="bi bi-cpu"></i></span> AI provider order &amp; status</h2>
        <p class="small text-muted-cc">Caleb's Assistant tries these top to bottom and automatically falls back when one runs out.</p>
        @foreach ($providers as $index => $provider)
            @php
                $cooling = $provider->state?->cooldown_until?->isFuture() ?? false;
                $enabled = (bool) config("ai.providers.{$provider->provider}.enabled", false);
            @endphp
            <div class="prov-row">
                <span class="rank">{{ $index + 1 }}</span>
                <div class="flex-grow-1" style="min-width:0">
                    <strong>{{ ucfirst($provider->provider) }}</strong>
                    <span class="small text-muted-cc ms-1" style="font-family:var(--font-mono)">{{ config("ai.providers.{$provider->provider}.model") }}</span>
                    @if ($cooling && $provider->state?->last_error)
                        <div class="small text-danger">{{ str($provider->state->last_error)->limit(140) }}</div>
                    @endif
                </div>
                <div>
                    @if (! $enabled)
                        <span class="pill is-disabled">Disabled</span>
                    @elseif ($cooling)
                        <span class="pill is-cooling">Cooling until {{ $provider->state->cooldown_until->format('M j H:i') }}</span>
                    @else
                        <span class="pill is-ready">Ready</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card panel-lg h-100">
                <h2 class="section-title"><span class="ico is-ink"><i class="bi bi-key"></i></span> Change password</h2>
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
        </div>

        <div class="col-lg-7">
            <div class="card panel-lg h-100">
                <h2 class="section-title"><span class="ico is-butter"><i class="bi bi-pen"></i></span> Email signature</h2>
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
        </div>
    </div>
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
