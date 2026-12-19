@extends('layouts.app')
@section('content')
<h1>{{ $lead->business_name }}</h1>
<div class="card p-4">
@if($lead->facebook_url)<a target="_blank" rel="noopener" href="{{ $lead->facebook_url }}">Open Facebook</a>@endif
<form method="POST" action="{{ route('leads.update',$lead) }}" class="mt-3">@csrf @method('PATCH')
<select class="form-control mb-2" name="status">@foreach(['new','messaged','replied','closed'] as $status)<option @selected($lead->status === $status)>{{ $status }}</option>@endforeach</select>
<textarea class="form-control mb-2" name="notes">{{ $lead->notes }}</textarea><button class="btn btn-primary">Save</button></form>
</div>
@endsection
