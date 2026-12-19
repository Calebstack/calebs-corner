@extends('layouts.app', ['title' => "Leads — Caleb's Corner"])

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Leads</h1>
        <small class="text-muted-cc">OpenStreetMap data is incomplete — always verify "No website listed - verify".</small>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h2 class="h6 fw-bold mb-2"><i class="bi bi-geo-alt text-primary me-1"></i> Find via OpenStreetMap</h2>
            <form method="POST" action="{{ route('leads.search.osm') }}" class="row g-2 align-items-center">
                @csrf
                <div class="col-sm-5"><input class="form-control form-control-sm" name="city" placeholder="City (e.g. Austin, TX)" required></div>
                <div class="col-sm-4"><input class="form-control form-control-sm" name="category" placeholder="Category (e.g. bakery)" required></div>
                <div class="col-sm-3"><button class="btn btn-primary btn-sm w-100" type="submit">Search OSM</button></div>
                <div class="col-12">
                    <label class="form-check form-check-inline small mb-0">
                        <input class="form-check-input" type="checkbox" name="require_email" value="1" checked>
                        <span class="form-check-label">Only businesses with email</span>
                    </label>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h2 class="h6 fw-bold mb-2"><i class="bi bi-link-45deg text-primary me-1"></i> Extract from pasted link</h2>
            <form method="POST" action="{{ route('leads.extract.url') }}" class="d-flex gap-2">
                @csrf
                <input class="form-control form-control-sm" type="url" name="url" placeholder="Paste Yelp, Facebook, or business URL" required>
                <button class="btn btn-primary btn-sm text-nowrap" type="submit">Extract</button>
            </form>
        </div>
    </div>
</div>

<div class="card p-3 mb-3">
    <h2 class="h6 fw-bold mb-2">Add lead manually</h2>
    <form method="POST" action="{{ route('leads.store') }}" class="row g-2">
        @csrf
        <div class="col-md-3"><input class="form-control form-control-sm" name="business_name" placeholder="Business name" required></div>
        <div class="col-md-2"><input class="form-control form-control-sm" name="niche" placeholder="Niche"></div>
        <div class="col-md-2"><input class="form-control form-control-sm" name="city" placeholder="City"></div>
        <div class="col-md-3"><input class="form-control form-control-sm" type="email" name="email" placeholder="Email"></div>
        <div class="col-md-2"><button class="btn btn-primary btn-sm w-100" type="submit">Add lead</button></div>
    </form>
</div>

<form class="card p-3 mb-3 row g-2 align-items-center" method="GET" action="{{ route('leads.index') }}">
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
            <span class="form-check-label">Select all on page</span>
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
                                <a class="fw-semibold text-decoration-none" href="{{ route('leads.show', $lead) }}">{{ $lead->business_name }}</a>
                                @if ($lead->source === 'osm' && ! $lead->website)
                                    <div><span class="badge text-bg-warning-subtle text-warning-emphasis border" style="font-size: 0.7rem;">No website listed - verify</span></div>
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
                                        <a class="badge text-bg-secondary text-decoration-none" href="{{ $srcUrl }}" target="_blank" rel="noopener" title="Open original source in a new tab">
                                            {{ $lead->source }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    @else
                                        <span class="badge text-bg-secondary">{{ $lead->source }}</span>
                                    @endif
                                    <a class="badge text-bg-light text-primary border text-decoration-none" href="{{ $lead->mapsSearchUrl() }}" target="_blank" rel="noopener" title="Verify on Google Maps">
                                        Maps <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                </div>
                            </td>
                            <td><span class="badge {{ $lead->status === 'replied' ? 'text-bg-success' : ($lead->status === 'messaged' ? 'text-bg-info' : 'text-bg-light text-dark border') }}">{{ ucfirst($lead->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted-cc py-4">{{ $emailOnly ? 'No leads with email yet. Search OSM with "Only businesses with email" checked, paste a link, or switch the filter to "All leads".' : 'No leads yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

{{ $leads->links() }}
@endsection
