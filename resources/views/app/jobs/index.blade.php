@extends('layouts.app')
@section('content')
<h1>Jobs</h1>
<form class="card p-3 mb-3 row g-2" method="POST" action="{{ route('jobs.store') }}">@csrf
<div class="col-md-3"><input name="title" class="form-control" placeholder="Title" required></div><div class="col-md-3"><input name="company" class="form-control" placeholder="Company" required></div><div class="col-md-4"><input name="url" type="url" class="form-control" placeholder="Job URL" required></div><div class="col-md-2"><button class="btn btn-primary w-100">Save</button></div>
</form>
@foreach($jobs as $job)<div class="card p-3 mb-2 d-flex justify-content-between"><div><strong>{{ $job->title }}</strong> — {{ $job->company }}</div><form method="POST" action="{{ route('jobs.update',$job) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="applied"><button class="btn btn-sm btn-success">Mark applied</button></form></div>@endforeach
{{ $jobs->links() }}
@endsection
