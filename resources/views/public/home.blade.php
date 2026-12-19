@extends('layouts.public', ['title' => "Caleb's Corner"])

@section('content')
<section class="hero-shell">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <h1 class="hero-name mb-4">Caleb</h1>
                <p class="lead mb-2">Welcome to Caleb's Corner. This is where I chill and get my work done.</p>
                <p class="text-muted-cc fs-5 mb-4">No login for you guys. VIP only.</p>
                <a class="btn btn-primary btn-lg rounded-pill px-4" href="{{ route('public.about') }}">
                    About <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="col-lg-5">
                <div class="photo-frame mx-auto" style="max-width: 380px;">
                    <div class="photo-placeholder-label">
                        <i class="bi bi-person-bounding-box fs-1"></i>
                        <span>public/images/caleb.jpg</span>
                    </div>
                    <img src="{{ asset('images/caleb.jpg') }}" alt="Caleb">
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
