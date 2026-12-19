@extends('layouts.app', ['title' => "Jobs — Caleb's Corner"])

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 fw-bold mb-0">Jobs</h1>
</div>

<div class="card p-3 mb-3">
    <h2 class="h6 fw-bold mb-2"><i class="bi bi-link-45deg text-primary me-1"></i> Paste job link (AI extract)</h2>
    <form class="d-flex gap-2" method="POST" action="{{ route('jobs.extract.url') }}">
        @csrf
        <input name="url" type="url" class="form-control form-control-sm" placeholder="https://..." required>
        <button class="btn btn-primary btn-sm text-nowrap" type="submit">Extract &amp; Save</button>
    </form>
</div>

<form class="card p-3 mb-4 row g-2" method="POST" action="{{ route('jobs.store') }}">
    @csrf
    <div class="col-md-3"><input name="title" class="form-control form-control-sm" placeholder="Title" required></div>
    <div class="col-md-2"><input name="company" class="form-control form-control-sm" placeholder="Company" required></div>
    <div class="col-md-2"><input name="location" class="form-control form-control-sm" placeholder="Location"></div>
    <div class="col-md-3"><input name="url" type="url" class="form-control form-control-sm" placeholder="Job URL" required></div>
    <div class="col-md-2"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Save manual</button></div>
</form>

@forelse ($jobs as $job)
    <div class="card p-3 mb-2">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <a class="fw-semibold text-decoration-none" href="{{ $job->url }}" target="_blank" rel="noopener">{{ $job->title }}</a>
                <div class="small text-muted-cc">
                    {{ $job->company }} @if($job->location) · {{ $job->location }} @endif
                    @if ($job->applied_at) · Applied {{ $job->applied_at->format('M j, Y') }} @endif
                </div>
                @if ($job->notes)
                    <p class="small text-muted-cc mt-1 mb-0">{{ str($job->notes)->limit(220) }}</p>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                <form method="POST" action="{{ route('jobs.update', $job) }}" class="d-flex gap-1">
                    @csrf
                    @method('PATCH')
                    <select class="form-select form-select-sm" name="status" onchange="this.form.submit()">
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
                        <button class="btn btn-sm btn-success text-nowrap" type="submit">Mark applied</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('jobs.destroy', $job) }}" onsubmit="return confirm('Delete this job?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="card p-4 text-center text-muted-cc small">No jobs saved yet.</div>
@endforelse

<div class="mt-3">{{ $jobs->links() }}</div>
@endsection
