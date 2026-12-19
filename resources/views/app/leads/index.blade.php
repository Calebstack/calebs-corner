@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between"><h1>Leads</h1></div>
<form class="card p-3 mb-3 d-flex gap-2" method="GET">@foreach(['search','city','status'] as $field)<input class="form-control" name="{{ $field }}" value="{{ request($field) }}" placeholder="{{ ucfirst($field) }}">@endforeach<button class="btn btn-primary">Filter</button></form>
<div class="card p-3 mb-3">
<form method="POST" action="{{ route('leads.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input class="form-control" name="business_name" placeholder="Business name" required></div>
<div class="col-md-3"><input class="form-control" name="niche" placeholder="Niche"></div>
<div class="col-md-3"><input class="form-control" name="city" placeholder="City"></div>
<div class="col-md-3"><button class="btn btn-primary w-100">Add lead</button></div>
</form></div>
@foreach($leads as $lead)<div class="card p-3 mb-2"><a href="{{ route('leads.show',$lead) }}">{{ $lead->business_name }}</a><span class="float-end">{{ $lead->status }}</span></div>@endforeach
{{ $leads->links() }}
@endsection
