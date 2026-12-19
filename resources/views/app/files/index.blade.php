@extends('layouts.app')
@section('content')
<h1>Files</h1>
@foreach($files as $file)<div class="card p-3 mb-2 d-flex justify-content-between"><span>{{ $file->name }}</span><a href="{{ route('files.download',$file) }}">Download</a></div>@endforeach
{{ $files->links() }}
@endsection
