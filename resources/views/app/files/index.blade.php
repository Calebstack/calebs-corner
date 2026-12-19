@extends('layouts.app', ['title' => "Files — Caleb's Corner"])

@section('content')
<h1 class="h3 fw-bold mb-4">Files</h1>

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
                @forelse ($files as $file)
                    <tr>
                        <td class="fw-semibold">{{ $file->name }}</td>
                        <td><span class="badge text-bg-secondary">{{ $file->source }}</span></td>
                        <td class="small text-muted-cc">{{ number_format($file->size / 1024, 1) }} KB</td>
                        <td class="small text-muted-cc">{{ $file->created_at?->format('M j, Y H:i') }}</td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('files.download', $file) }}"><i class="bi bi-download me-1"></i>Download</a>
                            <form class="d-inline" method="POST" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('Delete this file?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted-cc py-4">No exported files yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $files->links() }}
@endsection
