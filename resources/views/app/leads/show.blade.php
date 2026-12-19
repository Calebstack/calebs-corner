@extends('layouts.app', ['title' => $lead->business_name . " — Caleb's Corner"])

@section('content')
<div class="page">
<div class="mb-3">
    <a class="back-link" href="{{ route('leads.index') }}"><i class="bi bi-arrow-left"></i> Back to Leads</a>
</div>

<div class="page-head">
    <div>
        <span class="eyebrow">Lead &middot; <span class="pill is-{{ $lead->status }}" style="vertical-align:middle">{{ ucfirst($lead->status) }}</span></span>
        <h1>{{ $lead->business_name }}</h1>
        <div class="small text-muted-cc">
            {{ $lead->niche ?: 'General' }} · {{ $lead->city ?: 'Unknown city' }} · Source: {{ $lead->source }}
        </div>
        @if ($lead->source === 'osm' && ! $lead->website)
            <span class="verify-flag"><i class="bi bi-exclamation-triangle"></i> No website listed - verify</span>
        @endif
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if ($lead->source === 'osm' && $lead->sourceUrl())
            <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="{{ $lead->sourceUrl() }}">
                <i class="bi bi-map me-1"></i> OpenStreetMap Source
            </a>
        @endif
        <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="{{ $lead->mapsSearchUrl() }}">
            <i class="bi bi-geo-alt me-1"></i> Verify on Google Maps
        </a>
        @if ($lead->facebook_url)
            <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="{{ $lead->facebook_url }}">
                <i class="bi bi-facebook me-1"></i> Open Facebook (manual message)
            </a>
        @endif
        @if ($lead->yelp_url)
            <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="{{ $lead->yelp_url }}">
                <i class="bi bi-box-arrow-up-right me-1"></i> Yelp
            </a>
        @endif
        @if ($lead->website)
            <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="{{ $lead->website }}">
                <i class="bi bi-globe me-1"></i> Website
            </a>
        @endif
        <form method="POST" action="{{ route('leads.mark.messaged', $lead) }}">
            @csrf
            <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-check2-all me-1"></i> Mark messaged</button>
        </form>
        <form method="POST" action="{{ route('leads.destroy', $lead) }}" onsubmit="return confirm('Delete this lead?');">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash"></i></button>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card panel-lg mb-3">
            <h2 class="section-title"><span class="ico is-blue"><i class="bi bi-card-text"></i></span> Details &amp; notes</h2>
            <form method="POST" action="{{ route('leads.update', $lead) }}">
                @csrf
                @method('PATCH')
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            @foreach (['new', 'messaged', 'replied', 'closed'] as $status)
                                <option value="{{ $status }}" @selected($lead->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Phone</label>
                        <input class="form-control form-control-sm" name="phone" value="{{ $lead->phone }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Email</label>
                        <input class="form-control form-control-sm" type="email" name="email" value="{{ $lead->email }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Facebook URL</label>
                        <input class="form-control form-control-sm" type="url" name="facebook_url" value="{{ $lead->facebook_url }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Notes</label>
                    <textarea class="form-control" name="notes" rows="4">{{ $lead->notes }}</textarea>
                </div>
                <button class="btn btn-primary btn-sm" type="submit">Save changes</button>
            </form>
        </div>

        <div class="card panel-lg">
            <h2 class="section-title"><span class="ico is-green"><i class="bi bi-clock-history"></i></span> Outreach history</h2>
            @forelse ($lead->outreachLogs as $log)
                <div class="history-item small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $log->subject ?: '(no subject)' }}</strong>
                        <span class="text-muted-cc">{{ $log->sent_at?->format('M j, Y H:i') }}</span>
                    </div>
                    <div class="text-muted-cc">{{ $log->direction }} · {{ $log->connectedEmail?->email }}</div>
                    <div class="mt-1" style="white-space: pre-wrap;">{{ $log->body }}</div>
                </div>
            @empty
                <p class="small text-muted-cc mb-0">No outreach logged yet.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        @if ($pendingOutreach->isNotEmpty())
            <div class="card panel mb-3">
                <h2 class="section-title"><span class="ico is-butter"><i class="bi bi-shield-check"></i></span> Pending approval for this lead</h2>
                @foreach ($pendingOutreach as $action)
                    @php
                        $sigIncluded = array_key_exists('include_signature', $action->payload ?? []) ? (bool) $action->payload['include_signature'] : true;
                    @endphp
                    <div class="pending-action-card p-3 ps-4 mb-2">
                        <div class="small mb-1">
                            <strong>{{ $action->payload['subject'] ?? '(no subject)' }}</strong>
                            <span class="badge {{ $sigIncluded ? 'text-bg-primary-subtle text-primary-emphasis' : 'text-bg-secondary' }} ms-1">
                                {{ $sigIncluded ? 'Signature attached' : 'No signature' }}
                            </span>
                        </div>
                        <div class="small text-muted-cc mb-2">To: {{ $action->payload['to'] ?? $lead->email }}</div>
                        @if (!empty($action->payload['body']))
                            <div class="small p-2 surface border rounded mb-2" style="white-space: pre-wrap; max-height: 160px; overflow-y: auto;">{{ $action->payload['body'] }}</div>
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

        <div class="card panel-lg feature-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0"><span class="ico is-coral"><i class="bi bi-stars"></i></span> Generate outreach email</h2>
                <span id="outreach-provider" class="small text-muted-cc" style="font-family:var(--font-mono)"></span>
            </div>
            <div class="mb-2">
                <label class="form-label small">Angle or observation (optional)</label>
                <textarea id="outreach-angle" class="form-control form-control-sm" rows="2" placeholder="Example: They sell exquisite drinks and could use stronger social presence."></textarea>
            </div>
            <button id="generate-outreach" class="btn btn-light btn-sm w-100 mb-3 fw-bold" type="button">
                <i class="bi bi-stars me-1"></i> Generate tailored email
            </button>
            <form method="POST" action="{{ route('leads.outreach.queue', $lead) }}">
                @csrf
                <input class="form-control form-control-sm mb-2" name="to" type="email" value="{{ $lead->email }}" placeholder="Recipient email" required>
                <input id="outreach-subject" class="form-control form-control-sm mb-2" name="subject" placeholder="Subject" required>
                <textarea id="outreach-body" class="form-control form-control-sm mb-2" name="body" rows="10" placeholder="Generated email will appear here." required></textarea>
                <div class="form-check mb-2">
                    <input type="hidden" name="include_signature" value="0">
                    <input class="form-check-input" type="checkbox" name="include_signature" value="1" id="lead-include-signature" checked>
                    <label class="form-check-label small" for="lead-include-signature">Include saved HTML signature</label>
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="bi bi-shield-check me-1"></i> Queue to send — requires approval
                    </button>
                    <button class="btn btn-outline-light btn-sm" type="submit" formaction="{{ route('emails.draft') }}">
                        <i class="bi bi-file-earmark-text me-1"></i> Save Gmail Draft
                    </button>
                </div>
            </form>
            <div id="outreach-error" class="small mt-2" style="color:#ffb4a6"></div>
        </div>
        <div class="card panel-lg">
            <h2 class="section-title"><span class="ico is-butter"><i class="bi bi-alarm"></i></span> Schedule follow-up</h2>
            <form method="POST" action="{{ route('leads.followups.store', $lead) }}" class="mb-3">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Due date &amp; time</label>
                    <input class="form-control form-control-sm" type="datetime-local" name="due_at" value="{{ now()->addDays(3)->format('Y-m-d\TH:i') }}" required>
                </div>
                <button class="btn btn-primary btn-sm w-100" type="submit">Schedule reminder</button>
            </form>
            @forelse ($lead->reminders as $reminder)
                <div class="mini-row small">
                    <span>{{ $reminder->due_at->format('M j, Y H:i') }}</span>
                    <span class="pill is-{{ $reminder->status === 'drafted' ? 'drafted' : 'waiting' }}">{{ $reminder->status }}</span>
                </div>
            @empty
                <div class="small text-muted-cc">No reminders scheduled.</div>
            @endforelse
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('generate-outreach')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;
    const originalHtml = button.innerHTML;
    const error = document.getElementById('outreach-error');
    const provider = document.getElementById('outreach-provider');
    button.disabled = true;
    button.textContent = 'Generating…';
    error.textContent = '';
    try {
        const response = await fetch('{{ route('leads.outreach.generate', $lead) }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ angle: document.getElementById('outreach-angle').value }),
        });
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.error || 'Could not generate outreach.');
        document.getElementById('outreach-subject').value = data.subject;
        document.getElementById('outreach-body').value = data.body;
        if (provider) provider.textContent = data.provider ? `via ${data.provider}` : '';
        window.showToast?.('Tailored email generated. Review before sending.', 'success');
    } catch (e) {
        error.textContent = e.message;
    } finally {
        button.disabled = false;
        button.innerHTML = originalHtml;
    }
});
</script>
@endpush
