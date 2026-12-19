@extends('layouts.app', ['title' => "Files — Caleb's Corner"])

@section('content')
<div class="page">
    <div class="page-head">
        <div>
            <span class="eyebrow">Library</span>
            <h1>Files</h1>
            <p>Everything exported from your corner: lead PDFs, reports and downloads, all in one place.</p>
        </div>
        <span class="pill is-active">{{ $files->total() }} {{ \Illuminate\Support\Str::plural('file', $files->total()) }}</span>
    </div>

    @if ($files->isEmpty())
        <div class="card empty-state">
            <span class="ico"><i class="bi bi-folder2-open"></i></span>
            <h3>No exported files yet</h3>
            <p class="mb-0 small">Export a leads PDF and it will land right here.</p>
        </div>
    @else
        <div class="card overflow-hidden mb-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Source</th>
                            <th>Size</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($files as $file)
                            @php($ext = strtolower(pathinfo($file->name, PATHINFO_EXTENSION)))
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="tile {{ $ext === 'pdf' ? 'is-red' : 'is-blue' }}" style="width:40px;height:40px;font-size:.7rem;font-family:var(--font-mono)">{{ strtoupper($ext ?: 'FILE') }}</span>
                                        <span class="fw-semibold">{{ $file->name }}</span>
                                    </div>
                                </td>
                                <td><span class="source-chip">{{ $file->source }}</span></td>
                                <td class="small text-muted-cc">{{ number_format($file->size / 1024, 1) }} KB</td>
                                <td class="small text-muted-cc">{{ $file->created_at?->format('M j, Y H:i') }}</td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('files.download', $file) }}"><i class="bi bi-download me-1"></i>Download</a>
                                    <form class="d-inline" method="POST" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('Delete this file?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{ $files->links() }}
</div>
@endsection
