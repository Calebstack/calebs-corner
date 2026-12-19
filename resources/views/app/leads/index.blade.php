@extends('layouts.app', ['title' => "Leads — Caleb's Corner"])

@section('content')
<div class="page">
<div class="page-head">
    <div>
        <span class="eyebrow">Prospecting</span>
        <h1>Leads</h1>
        <p>OpenStreetMap data is incomplete, so always verify "No website listed - verify".</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card panel h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="section-title mb-0"><span class="ico"><i class="bi bi-geo-alt"></i></span> Discover email leads</h2>
                <button type="button" class="btn btn-sm btn-link text-decoration-none p-0" id="osm-refresh-niches" title="Re-fetch fresh niches from OpenStreetMap">
                    <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                </button>
            </div>
            <div class="d-flex align-items-center gap-2 mb-3 small text-muted-cc"><span class="step-badge">1</span>Country<i class="bi bi-chevron-right"></i><span class="step-badge">2</span>City<i class="bi bi-chevron-right"></i><span class="step-badge">3</span>Niche</div>

            <div class="row g-2 mb-2">
                <div class="col-sm-4">
                    <select class="form-select form-select-sm" id="osm-country-select" aria-label="Country">
                        <option value="">Select country...</option>
                        @foreach (array_keys($locations) as $country)
                            <option value="{{ $country }}">{{ $country }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-5">
                    <select class="form-select form-select-sm" id="osm-city-select" aria-label="City" disabled>
                        <option value="">Select city...</option>
                    </select>
                </div>
                <div class="col-sm-3">
                    <button type="button" class="btn btn-primary btn-sm w-100" id="osm-load-niches-btn" disabled>
                        Find niches
                    </button>
                </div>
            </div>

            <div class="row g-2 mb-2 d-none" id="osm-custom-city-wrap">
                <div class="col-sm-9">
                    <input type="text" class="form-control form-control-sm" id="osm-custom-city-input" placeholder="Type any city (e.g. Tampa, FL)">
                </div>
                <div class="col-sm-3">
                    <button type="button" class="btn btn-outline-primary btn-sm w-100" id="osm-custom-city-btn">Load</button>
                </div>
            </div>

            <div id="osm-niches-status" class="small text-muted-cc mb-2">Pick a country and city to see real niches with email addresses available in OpenStreetMap.</div>

            <form method="POST" action="{{ route('leads.osm.import') }}" id="osm-import-form" class="d-none">
                @csrf
                <input type="hidden" name="city" id="osm-import-city">
                <div id="osm-niches-list" class="d-flex flex-wrap gap-2 mb-3"></div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="osm-select-all-niches">Select all</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="osm-clear-niches">Clear</button>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success" id="osm-import-btn" disabled>
                        <i class="bi bi-download me-1"></i> Import selected
                    </button>
                </div>
            </form>

            <details class="mt-3 pt-3 border-top">
                <summary class="summary-link small"><i class="bi bi-chevron-down"></i> Manual category search</summary>
                <form method="POST" action="{{ route('leads.search.osm') }}" class="row g-2 align-items-center mt-2">
                    @csrf
                    <div class="col-sm-5"><input class="form-control form-control-sm" name="city" placeholder="City (e.g. Austin, TX)" required></div>
                    <div class="col-sm-4"><input class="form-control form-control-sm" name="category" placeholder="Category (e.g. bakery)" required></div>
                    <div class="col-sm-3"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Search OSM</button></div>
                    <div class="col-12">
                        <label class="form-check form-check-inline small mb-0">
                            <input class="form-check-input" type="checkbox" name="require_email" value="1" checked>
                            <span class="form-check-label">Only businesses with email</span>
                        </label>
                    </div>
                </form>
            </details>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card panel h-100">
            <h2 class="section-title"><span class="ico is-blue"><i class="bi bi-link-45deg"></i></span> Extract from pasted link</h2>
            <p class="small text-muted-cc mb-2">Paste a Yelp, Facebook, or business page URL and AI will extract the email and business details.</p>
            <form method="POST" action="{{ route('leads.extract.url') }}" class="d-flex gap-2 mb-4">
                @csrf
                <input class="form-control form-control-sm" type="url" name="url" placeholder="https://..." required>
                <button class="btn btn-primary btn-sm text-nowrap" type="submit">Extract</button>
            </form>

            <h2 class="section-title pt-3 border-top"><span class="ico is-green"><i class="bi bi-plus-lg"></i></span> Add lead manually</h2>
            <form method="POST" action="{{ route('leads.store') }}" class="row g-2">
                @csrf
                <div class="col-sm-6"><input class="form-control form-control-sm" name="business_name" placeholder="Business name" required></div>
                <div class="col-sm-6"><input class="form-control form-control-sm" type="email" name="email" placeholder="Email"></div>
                <div class="col-sm-5"><input class="form-control form-control-sm" name="niche" placeholder="Niche"></div>
                <div class="col-sm-4"><input class="form-control form-control-sm" name="city" placeholder="City"></div>
                <div class="col-sm-3"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Add</button></div>
            </form>
        </div>
    </div>
</div>

<form class="card panel mb-3 row g-2 align-items-center mx-0" style="padding:.9rem" method="GET" action="{{ route('leads.index') }}">
    <div class="col-md-3"><input class="form-control form-control-sm" name="search" value="{{ request('search') }}" placeholder="Search business or email"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="city" value="{{ request('city') }}" placeholder="City"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="niche" value="{{ request('niche') }}" placeholder="Niche"></div>
    <div class="col-md-2">
        <select class="form-select form-select-sm" name="status">
            <option value="">All statuses</option>
            @foreach (['new', 'messaged', 'replied', 'closed'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select form-select-sm" name="email_only">
            <option value="1" @selected($emailOnly)>Email only</option>
            <option value="0" @selected(! $emailOnly)>All leads</option>
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Filter</button></div>
</form>

<form method="POST" action="{{ route('leads.export.pdf') }}">
    @csrf
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="form-check small mb-0">
            <input class="form-check-input" type="checkbox" id="select-all-leads">
            <span class="form-check-label fw-semibold">Select all on page</span>
        </label>
        <button class="btn btn-outline-secondary btn-sm" type="submit">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export selected PDF
        </button>
    </div>

    <div class="card overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 36px;"></th>
                        <th>Business</th>
                        <th>Niche / City</th>
                        <th>Email</th>
                        <th>Source &amp; Links</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        @php($srcUrl = $lead->sourceUrl())
                        <tr>
                            <td><input class="form-check-input lead-checkbox" type="checkbox" name="ids[]" value="{{ $lead->id }}"></td>
                            <td>
                                <a class="lead-name" href="{{ route('leads.show', $lead) }}">{{ $lead->business_name }}</a>
                                @if ($lead->source === 'osm' && ! $lead->website)
                                    <div><span class="verify-flag"><i class="bi bi-exclamation-triangle"></i> No website listed - verify</span></div>
                                @endif
                            </td>
                            <td class="small">{{ $lead->niche ?: '—' }} <span class="text-muted-cc">· {{ $lead->city ?: '—' }}</span></td>
                            <td class="small">
                                @if ($lead->email)
                                    <a class="text-decoration-none" href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>
                                @else
                                    <span class="text-muted-cc">—</span>
                                @endif
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    @if ($srcUrl)
                                        <a class="source-chip" href="{{ $srcUrl }}" target="_blank" rel="noopener" title="Open original source in a new tab">
                                            {{ $lead->source }} <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    @else
                                        <span class="source-chip">{{ $lead->source }}</span>
                                    @endif
                                    <a class="source-chip" href="{{ $lead->mapsSearchUrl() }}" target="_blank" rel="noopener" title="Verify on Google Maps">
                                        <i class="bi bi-pin-map"></i> Maps
                                    </a>
                                </div>
                            </td>
                            <td><span class="pill is-{{ $lead->status }}">{{ ucfirst($lead->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><span class="ico"><i class="bi bi-geo-alt"></i></span><h3>No leads here yet</h3><p class="small mb-0">{{ $emailOnly ? 'No leads with email yet. Pick a country & city above to discover email leads, or switch the filter to "All leads".' : 'No leads yet.' }}</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

{{ $leads->links() }}
</div>
@endsection

@push('scripts')
<script>
(() => {
    const locations = @json($locations);
    const nichesUrl = @json(route('leads.osm.niches'));
    const countryEl = document.getElementById('osm-country-select');
    const cityEl = document.getElementById('osm-city-select');
    const customWrap = document.getElementById('osm-custom-city-wrap');
    const customInput = document.getElementById('osm-custom-city-input');
    const customBtn = document.getElementById('osm-custom-city-btn');
    const loadBtn = document.getElementById('osm-load-niches-btn');
    const refreshBtn = document.getElementById('osm-refresh-niches');
    const statusEl = document.getElementById('osm-niches-status');
    const formEl = document.getElementById('osm-import-form');
    const importCityEl = document.getElementById('osm-import-city');
    const listEl = document.getElementById('osm-niches-list');
    const importBtn = document.getElementById('osm-import-btn');
    const selectAllBtn = document.getElementById('osm-select-all-niches');
    const clearBtn = document.getElementById('osm-clear-niches');

    let currentCity = '';

    function updateImportButton() {
        const checked = Array.from(listEl.querySelectorAll('input[type="checkbox"]:checked'));
        const total = checked.reduce((sum, cb) => sum + (parseInt(cb.dataset.count || '0', 10) || 0), 0);
        importBtn.disabled = checked.length === 0;
        importBtn.textContent = checked.length === 0
            ? 'Import selected'
            : `Import ${total} lead(s) (${checked.length} niche${checked.length === 1 ? '' : 's'})`;
    }

    async function loadNiches(city, refresh = false) {
        city = (city || '').trim();
        if (!city) return;

        currentCity = city;
        importCityEl.value = city;
        formEl.classList.add('d-none');
        listEl.replaceChildren();
        loadBtn.disabled = true;
        refreshBtn.disabled = true;
        statusEl.textContent = `Scanning OpenStreetMap for email leads in ${city}…`;

        try {
            const params = new URLSearchParams({ city });
            if (refresh) params.set('refresh', '1');
            const res = await fetch(`${nichesUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();

            if (!res.ok || !data.ok) {
                statusEl.textContent = data.error || 'Could not load niches for that city.';
                window.showToast?.(statusEl.textContent, 'error');
                return;
            }

            if (!data.niches || data.niches.length === 0) {
                statusEl.textContent = `No businesses with email & no website found in ${city} on OpenStreetMap. Try another city.`;
                return;
            }

            data.niches.forEach((item, idx) => {
                const id = `osm-niche-${idx}`;
                const input = document.createElement('input');
                input.type = 'checkbox';
                input.className = 'btn-check';
                input.name = 'niches[]';
                input.value = item.niche;
                input.id = id;
                input.dataset.count = String(item.count);
                input.addEventListener('change', updateImportButton);

                const label = document.createElement('label');
                label.className = 'btn btn-sm btn-outline-primary rounded-pill';
                label.htmlFor = id;
                label.textContent = `${item.label} (${item.count})`;

                listEl.append(input, label);
            });

            statusEl.textContent = `Found ${data.total} email lead(s) across ${data.niches.length} niche(s) in ${city}${data.cached ? ' (cached)' : ''}. Click the niches you want:`;
            formEl.classList.remove('d-none');
            updateImportButton();
        } catch (err) {
            statusEl.textContent = 'Network error while checking OpenStreetMap.';
            window.showToast?.(statusEl.textContent, 'error');
        } finally {
            loadBtn.disabled = false;
            refreshBtn.disabled = false;
        }
    }

    countryEl?.addEventListener('change', () => {
        const country = countryEl.value;
        cityEl.replaceChildren();
        customWrap.classList.add('d-none');
        formEl.classList.add('d-none');
        currentCity = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select city...';
        cityEl.append(placeholder);

        if (!country || !locations[country]) {
            cityEl.disabled = true;
            loadBtn.disabled = true;
            statusEl.textContent = 'Pick a country and city to see real niches with email addresses available in OpenStreetMap.';
            return;
        }

        locations[country].forEach((city) => {
            const opt = document.createElement('option');
            opt.value = city;
            opt.textContent = city;
            cityEl.append(opt);
        });

        const customOpt = document.createElement('option');
        customOpt.value = '__custom__';
        customOpt.textContent = 'Other city…';
        cityEl.append(customOpt);

        cityEl.disabled = false;
        loadBtn.disabled = true;
        statusEl.textContent = `Now pick a city in ${country}.`;
    });

    cityEl?.addEventListener('change', () => {
        const val = cityEl.value;
        if (val === '__custom__') {
            customWrap.classList.remove('d-none');
            loadBtn.disabled = true;
            customInput.focus();
            return;
        }
        customWrap.classList.add('d-none');
        if (val) {
            loadBtn.disabled = false;
            loadNiches(val, false);
        } else {
            loadBtn.disabled = true;
        }
    });

    loadBtn?.addEventListener('click', () => loadNiches(cityEl.value, false));
    customBtn?.addEventListener('click', () => loadNiches(customInput.value, false));
    customInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadNiches(customInput.value, false);
        }
    });
    refreshBtn?.addEventListener('click', () => {
        if (currentCity) loadNiches(currentCity, true);
    });

    selectAllBtn?.addEventListener('click', () => {
        listEl.querySelectorAll('input[type="checkbox"]').forEach((cb) => { cb.checked = true; });
        updateImportButton();
    });
    clearBtn?.addEventListener('click', () => {
        listEl.querySelectorAll('input[type="checkbox"]').forEach((cb) => { cb.checked = false; });
        updateImportButton();
    });
})();
</script>
@endpush
