@extends('layouts.app', ['title' => "Jobs — Caleb's Corner"])

@section('content')
<div class="page">
<div class="page-head">
    <div>
        <span class="eyebrow">Opportunities</span>
        <h1>Jobs</h1>
        <p>Search live listings by keyword, extract from any link, and track applications.</p>
    </div>
</div>

@php
    $hasSerper = filled(config('services.serper.key'));
    $hasTavily = filled(config('services.tavily.key'));
@endphp

<div class="card panel-lg feature-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="section-title mb-0"><span class="ico is-coral"><i class="bi bi-search"></i></span> Search jobs by keyword</h2>
        <small class="text-muted-cc" style="font-family:var(--font-mono);font-size:.72rem">
            Remotive · Jobicy · Arbeitnow
            @if ($hasSerper) · Serper @endif
            @if ($hasTavily) · Tavily @endif
        </small>
    </div>

    <div class="d-flex flex-wrap gap-1 mb-2">
        @foreach (['Laravel', 'PHP', 'Full Stack', 'Web Developer', 'React', 'WordPress'] as $chip)
            <button type="button" class="btn-ai-chip" data-job-chip="{{ $chip }}" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.22);color:#fff">{{ $chip }}</button>
        @endforeach
    </div>

    <form id="job-search-form" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Keywords</label>
            <input id="job-keywords" name="keywords" class="form-control form-control-sm" placeholder="e.g. laravel, full stack, frontend" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Location (optional)</label>
            <input id="job-location" name="location" class="form-control form-control-sm" placeholder="e.g. Worldwide, Canada, USA">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Source</label>
            <select id="job-source" name="source" class="form-select form-select-sm">
                <option value="all">All active sources</option>
                <option value="remotive">Remotive</option>
                <option value="jobicy">Jobicy</option>
                <option value="arbeitnow">Arbeitnow</option>
                <option value="serper" @disabled(! $hasSerper)>Serper (Google Search){{ $hasSerper ? '' : ' — add key' }}</option>
                <option value="tavily" @disabled(! $hasTavily)>Tavily (Web Search){{ $hasTavily ? '' : ' — add key' }}</option>
            </select>
        </div>
        <div class="col-md-1">
            <div class="form-check mb-1">
                <input id="job-remote-only" class="form-check-input" type="checkbox" name="remote_only" value="1">
                <label class="form-check-label small" for="job-remote-only">Remote</label>
            </div>
        </div>
        <div class="col-md-2">
            <button id="job-search-btn" class="btn btn-primary btn-sm w-100 fw-bold" type="submit">
                <i class="bi bi-search me-1"></i> Search Jobs
            </button>
        </div>
    </form>

    <div id="job-search-status" class="small mt-2 d-none" style="color:rgba(251,248,242,.75)"></div>

    <div id="job-search-results-wrap" class="mt-3 d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2" style="border-bottom:1px solid rgba(255,255,255,.18)">
            <div class="form-check mb-0">
                <input id="job-select-all" class="form-check-input" type="checkbox">
                <label class="form-check-label small fw-semibold" for="job-select-all">Select all unsaved results</label>
            </div>
            <div class="d-flex gap-2">
                <button id="job-refresh-btn" class="btn btn-outline-light btn-sm" type="button">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
                <button id="job-save-selected-btn" class="btn btn-success btn-sm" type="button" disabled>
                    <i class="bi bi-bookmark-plus me-1"></i> Save selected (<span id="job-selected-count">0</span>)
                </button>
            </div>
        </div>
        <div id="job-search-results" class="d-grid gap-2" style="max-height: 460px; overflow-y: auto;"></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card panel h-100">
            <h2 class="section-title"><span class="ico is-blue"><i class="bi bi-link-45deg"></i></span> Paste job link (AI extract)</h2>
            <form class="d-flex gap-2" method="POST" action="{{ route('jobs.extract.url') }}">
                @csrf
                <input name="url" type="url" class="form-control form-control-sm" placeholder="https://..." required>
                <button class="btn btn-primary btn-sm text-nowrap" type="submit">Extract &amp; Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card panel h-100">
            <h2 class="section-title"><span class="ico is-green"><i class="bi bi-plus-lg"></i></span> Add job manually</h2>
            <form class="row g-2" method="POST" action="{{ route('jobs.store') }}">
                @csrf
                <div class="col-md-3"><input name="title" class="form-control form-control-sm" placeholder="Title" required></div>
                <div class="col-md-3"><input name="company" class="form-control form-control-sm" placeholder="Company" required></div>
                <div class="col-md-2"><input name="location" class="form-control form-control-sm" placeholder="Location"></div>
                <div class="col-md-2"><input name="url" type="url" class="form-control form-control-sm" placeholder="Job URL" required></div>
                <div class="col-md-2"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Save</button></div>
            </form>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h2 class="section-title mb-0"><span class="ico is-ink"><i class="bi bi-bookmark-star"></i></span> Saved jobs <span class="pill">{{ $jobs->total() }}</span></h2>
    <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('jobs.index') }}">
        <input class="form-control form-control-sm" style="width: 210px;" name="q" value="{{ request('q') }}" placeholder="Filter saved jobs...">
        <select class="form-select form-select-sm" style="width: 140px;" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach (['saved', 'applied', 'interview', 'offer', 'rejected'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary btn-sm" type="submit">Filter</button>
        @if (request('q') || request('status'))
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('jobs.index') }}">Clear</a>
        @endif
    </form>
</div>

@forelse ($jobs as $job)
    <div class="card row-card">
        <span class="tile {{ ['applied' => 'is-green', 'interview' => 'is-blue', 'offer' => 'is-green', 'rejected' => 'is-red'][$job->status] ?? '' }}">{{ strtoupper(substr($job->company, 0, 1)) }}</span>
        <div class="grow">
            <a class="title" href="{{ $job->url }}" target="_blank" rel="noopener">
                {{ $job->title }} <i class="bi bi-box-arrow-up-right small ms-1"></i>
            </a>
            <div class="small text-muted-cc">
                {{ $job->company }} @if($job->location) · {{ $job->location }} @endif
                @if ($job->source)
                    · <span class="source-chip">{{ str_replace('_', ' ', ucfirst($job->source)) }}</span>
                @endif
                @if ($job->applied_at) · Applied {{ $job->applied_at->format('M j, Y') }} @endif
            </div>
            @if ($job->notes)
                <p class="small text-muted-cc mt-1 mb-0">{{ str($job->notes)->limit(240) }}</p>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="POST" action="{{ route('jobs.update', $job) }}" class="d-flex gap-1">
                @csrf
                @method('PATCH')
                <select class="status-select is-{{ $job->status }}" name="status" onchange="this.form.submit()">
                    @foreach (['saved', 'applied', 'interview', 'offer', 'rejected'] as $st)
                        <option value="{{ $st }}" @selected($job->status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </form>
            @if ($job->status !== 'applied')
                <form method="POST" action="{{ route('jobs.update', $job) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="applied">
                    <button class="btn btn-sm btn-success text-nowrap" type="submit"><i class="bi bi-check2 me-1"></i>Mark applied</button>
                </form>
            @endif
            <form method="POST" action="{{ route('jobs.destroy', $job) }}" onsubmit="return confirm('Delete this job?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete"><i class="bi bi-trash"></i></button>
            </form>
        </div>
    </div>
@empty
    <div class="card empty-state"><span class="ico"><i class="bi bi-briefcase"></i></span><h3>No saved jobs yet</h3><p class="small mb-0">Search above, paste a link, or add one manually.</p></div>
@endforelse

<div class="mt-3">{{ $jobs->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('job-search-form');
    const keywordsEl = document.getElementById('job-keywords');
    const locationEl = document.getElementById('job-location');
    const sourceEl = document.getElementById('job-source');
    const remoteEl = document.getElementById('job-remote-only');
    const searchBtn = document.getElementById('job-search-btn');
    const refreshBtn = document.getElementById('job-refresh-btn');
    const statusEl = document.getElementById('job-search-status');
    const wrapEl = document.getElementById('job-search-results-wrap');
    const resultsEl = document.getElementById('job-search-results');
    const selectAllEl = document.getElementById('job-select-all');
    const saveSelectedBtn = document.getElementById('job-save-selected-btn');
    const selectedCountEl = document.getElementById('job-selected-count');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let lastJobs = [];

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    const updateSelectedCount = () => {
        const checked = resultsEl.querySelectorAll('.job-result-check:checked').length;
        selectedCountEl.textContent = checked;
        saveSelectedBtn.disabled = checked === 0;
    };

    const renderJobs = (jobs) => {
        lastJobs = jobs;
        resultsEl.innerHTML = '';
        selectAllEl.checked = false;

        if (!jobs.length) {
            resultsEl.innerHTML = '<div class="small text-muted-cc p-3 text-center">No matching jobs found. Try broader keywords or clear the location filter.</div>';
            updateSelectedCount();
            return;
        }

        jobs.forEach((job, idx) => {
            const card = document.createElement('div');
            card.className = 'border rounded p-3 d-flex gap-2 align-items-start surface text-body';

            const badges = [
                `<span class="badge text-bg-light border text-dark">${escapeHtml(job.source)}</span>`,
                job.location ? `<span class="badge text-bg-secondary-subtle text-secondary-emphasis">${escapeHtml(job.location)}</span>` : '',
                job.job_type ? `<span class="badge text-bg-secondary-subtle text-secondary-emphasis">${escapeHtml(job.job_type)}</span>` : '',
                job.salary ? `<span class="badge text-bg-success-subtle text-success-emphasis">${escapeHtml(job.salary)}</span>` : '',
                job.published_at ? `<span class="small text-muted-cc">${escapeHtml(job.published_at)}</span>` : '',
                job.already_saved ? '<span class="badge text-bg-success">Saved</span>' : '',
            ].filter(Boolean).join(' ');

            card.innerHTML = `
                <input type="checkbox" class="form-check-input mt-1 job-result-check" data-index="${idx}" ${job.already_saved ? 'disabled' : ''}>
                <div style="min-width:0; flex:1;">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <a class="fw-semibold text-decoration-none" href="${escapeHtml(job.url)}" target="_blank" rel="noopener">
                                ${escapeHtml(job.title)} <i class="bi bi-box-arrow-up-right small ms-1"></i>
                            </a>
                            <div class="small text-muted-cc">${escapeHtml(job.company)}</div>
                        </div>
                        <button type="button" class="btn btn-sm ${job.already_saved ? 'btn-outline-success' : 'btn-outline-primary'} job-save-one text-nowrap" data-index="${idx}" ${job.already_saved ? 'disabled' : ''}>
                            ${job.already_saved ? 'Saved' : 'Save'}
                        </button>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">${badges}</div>
                    ${job.summary ? `<div class="small text-muted-cc mt-1">${escapeHtml(job.summary)}</div>` : ''}
                </div>
            `;
            resultsEl.appendChild(card);
        });

        resultsEl.querySelectorAll('.job-result-check').forEach((cb) => {
            cb.addEventListener('change', updateSelectedCount);
        });

        resultsEl.querySelectorAll('.job-save-one').forEach((btn) => {
            btn.addEventListener('click', () => saveJobs([lastJobs[Number(btn.dataset.index)]], [btn]));
        });

        updateSelectedCount();
    };

    const runSearch = async (refresh = false) => {
        const keywords = keywordsEl.value.trim();
        if (!keywords) {
            window.showToast?.('Enter job keywords first.', 'info');
            return;
        }

        const original = searchBtn.innerHTML;
        searchBtn.disabled = true;
        refreshBtn.disabled = true;
        searchBtn.textContent = 'Searching…';
        statusEl.classList.remove('d-none');
        statusEl.textContent = 'Searching configured job & web sources…';

        try {
            const params = new URLSearchParams({
                keywords,
                location: locationEl.value.trim(),
                source: sourceEl.value,
                remote_only: remoteEl.checked ? '1' : '0',
                refresh: refresh ? '1' : '0',
            });

            const res = await fetch(`{{ route('jobs.search') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Search failed.');
            }

            const counts = Object.entries(data.sources || {})
                .map(([name, n]) => `${name}: ${n}`)
                .join(' · ');
            const warnings = (data.errors || []).length ? ` — ${data.errors.join(' ')}` : '';
            statusEl.textContent = `Found ${data.jobs.length} job(s) (${counts})${data.cached ? ' · cached' : ''}${warnings}`;

            wrapEl.classList.remove('d-none');
            renderJobs(data.jobs);
        } catch (err) {
            statusEl.textContent = err.message || 'Could not search jobs right now.';
            window.showToast?.('Job search failed.', 'error');
        } finally {
            searchBtn.disabled = false;
            refreshBtn.disabled = false;
            searchBtn.innerHTML = original;
        }
    };

    const saveJobs = async (jobsToSave, buttons = []) => {
        if (!jobsToSave.length) return;
        buttons.forEach((b) => { b.disabled = true; b.textContent = 'Saving…'; });
        saveSelectedBtn.disabled = true;

        try {
            const res = await fetch('{{ route('jobs.import') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ jobs: jobsToSave }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Could not save jobs.');
            }

            window.showToast?.(data.message || 'Jobs saved!', 'success');
            setTimeout(() => location.reload(), 650);
        } catch (err) {
            window.showToast?.(err.message || 'Save failed.', 'error');
            buttons.forEach((b) => { b.disabled = false; b.textContent = 'Save'; });
            updateSelectedCount();
        }
    };

    document.querySelectorAll('[data-job-chip]').forEach((chip) => {
        chip.addEventListener('click', () => {
            keywordsEl.value = chip.dataset.jobChip;
            runSearch(false);
        });
    });

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        runSearch(false);
    });

    refreshBtn?.addEventListener('click', () => runSearch(true));

    selectAllEl?.addEventListener('change', () => {
        resultsEl.querySelectorAll('.job-result-check:not(:disabled)').forEach((cb) => {
            cb.checked = selectAllEl.checked;
        });
        updateSelectedCount();
    });

    saveSelectedBtn?.addEventListener('click', () => {
        const picked = Array.from(resultsEl.querySelectorAll('.job-result-check:checked'))
            .map((cb) => lastJobs[Number(cb.dataset.index)])
            .filter(Boolean);
        saveJobs(picked);
    });
})();
</script>
@endpush
