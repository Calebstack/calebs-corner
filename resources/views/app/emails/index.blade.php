@extends('layouts.app')
@section('content')
<h1>Emails</h1>
<div class="card p-4"><p>Connect Gmail from Settings to read and send mail.</p><a class="btn btn-primary" href="{{ route('gmail.connect') }}">Connect Gmail</a></div>
@endsection
