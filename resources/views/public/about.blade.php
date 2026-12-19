@extends('layouts.public', ['title' => "About — Caleb's Corner"])

@section('content')
<section class="container py-5">
    <div class="row g-5 align-items-center">
        <div class="col-lg-6">
            <h1 class="fw-bold mb-3">Caleb</h1>
            <p class="lead text-muted-cc mb-4">
                Builder, designer, and tinkerer. I like crafting clean software, sharp interfaces, and small tools that make everyday work smoother.
            </p>
            <div class="photo-frame mx-auto mx-lg-0" style="max-width: 420px; background: #0f172a;">
                <video
                    src="{{ asset('videos/about.mp4') }}"
                    controls
                    autoplay
                    muted
                    loop
                    playsinline
                    preload="metadata"
                    style="width: 100%; height: 100%; object-fit: cover; position: relative; z-index: 2;"
                    aria-label="About Caleb video"
                ></video>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card p-4 p-lg-5">
                <h2 class="h5 fw-bold mb-4">Timeline</h2>
                <div class="timeline-list">
                    <div class="timeline-item">
                        <div class="fw-semibold">B.Sc. Computer Science</div>
                        <div class="text-muted-cc small">Redeemer's University (2024)</div>
                    </div>
                    <div class="timeline-item">
                        <div class="fw-semibold">Software Development Certificate</div>
                        <div class="text-muted-cc small">Moat Academy</div>
                    </div>
                    <div class="timeline-item">
                        <div class="fw-semibold">Remote UI Designer</div>
                        <div class="text-muted-cc small">HOPn (Germany)</div>
                    </div>
                    <div class="timeline-item pb-0">
                        <div class="fw-semibold">NYSC Assignment</div>
                        <div class="text-muted-cc small">Powersoft Integrated Solutions Ltd, Lagos</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
