@extends('layouts.app')
@section('content')
<h1>Settings</h1>
<div class="card p-4 mb-3"><h2>Gmail accounts</h2><a class="btn btn-primary" href="{{ route('gmail.connect') }}">Connect Gmail</a>
@foreach($accounts as $account)<div class="d-flex justify-content-between border-top py-2"><span>{{ $account->email }}</span><form method="POST" action="{{ route('gmail.activate',$account) }}">@csrf{{ $account->is_active ? 'Active' : '<button class="btn btn-sm btn-outline-primary">Switch</button>' }}</form></div>@endforeach
</div>
<div class="card p-4 mb-3"><h2>AI providers</h2>@foreach($providers as $provider)<div>{{ $provider->provider }} — {{ $provider->state?->cooldown_until?->isFuture() ? 'Cooling down' : 'Ready' }}</div>@endforeach</div>
<div class="card p-4"><h2>Change password</h2><form method="POST" action="{{ route('settings.password') }}">@csrf @method('PATCH')<input class="form-control mb-2" name="current_password" type="password" placeholder="Current password" required><input class="form-control mb-2" name="password" type="password" placeholder="New password" required><input class="form-control mb-2" name="password_confirmation" type="password" placeholder="Confirm" required><button class="btn btn-primary">Change password</button></form></div>
@endsection
