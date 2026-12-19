@extends('layouts.public', ['title' => "About — Caleb's Corner"])

@section('content')
@php
    // Edit freely: everything on this page is plain text.
    $facts = [
        ['bi-mortarboard-fill', 'ico-butter', 'Studied', 'Computer Science'],
        ['bi-geo-alt-fill', 'ico-coral', 'Lives in', 'Redemption City, Ogun'],
        ['bi-globe-europe-africa', 'ico-blue', 'Designed remotely for', 'Germany'],
        ['bi-cake2-fill', 'ico-green', 'Age', '22 and counting'],
    ];
    $timeline = [
        ['2024', 'B.Sc. Computer Science', "Redeemer's University. Four years, many all-nighters, one very happy graduate."],
        ['Cert', 'Software Development Certificate', 'Moat Academy. The place where the Laravel obsession got serious.'],
        ['Remote', 'UI Designer at HOPn', 'Pushing pixels for a team in Germany, all from a laptop in Nigeria.'],
        ['Lagos', 'NYSC at Powersoft Integrated Solutions Ltd', 'Served the nation, shipped real software, survived Lagos traffic.'],
        ['Now', 'Master\'s degree, underway', 'Because one degree was apparently not enough homework.'],
    ];
    $fun = [
        ['#fff3cc', 'I design magazine covers and layouts for a church magazine, every single month.'],
        ['#ffe7df', 'Yes, I built the private app behind this very website. It even has a bouncer.'],
        ['#e5ebff', 'My day job is Laravel, my night job is making things look pretty.'],
        ['#dcf3ea', 'I once designed UI for a company in Germany without ever leaving Nigeria.'],
        ['#fff', 'I believe every button deserves a nice hover animation.'],
        ['#ffd65a', 'There is a master\'s degree on my plate, and a to-do list longer than that.'],
    ];
    $skills = ['PHP', 'Laravel', 'MySQL', 'MongoDB', 'JavaScript', 'Bootstrap', 'jQuery', 'AJAX', 'AWS', 'Docker', 'UI / UX', 'Graphic design'];
@endphp

<section class="about-hero">
    <div class="blob b1" style="opacity:.7"></div><div class="blob b2"></div>
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <span class="eyebrow reveal">About the human</span>
                <h1 class="reveal" style="--d:80ms">Hi, I'm <em>Caleb.</em><br>Nice corner, right?</h1>
                <p class="hero-lead reveal" style="--d:160ms;max-width:38ch">I build clean software, sharp interfaces, and small tools that make everyday work smoother. When I'm not coding, I'm probably designing something.</p>

                <div class="row g-3 mt-2">
                    @foreach ($facts as $i => [$icon, $tint, $label, $value])
                        <div class="col-sm-6 reveal" style="--d:{{ 200 + $i * 70 }}ms">
                            <div class="fact">
                                <span class="ico {{ $tint }}"><i class="bi {{ $icon }}"></i></span>
                                <div><small>{{ $label }}</small><strong>{{ $value }}</strong></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-5">
                <div class="video-frame mx-auto reveal" style="--d:200ms">
                    <span class="tape"></span>
                    <div class="clip">
                        <video data-loop-video src="{{ asset('videos/about.mp4') }}" autoplay muted loop playsinline preload="auto" disablepictureinpicture disableremoteplayback controlslist="nodownload noplaybackrate nofullscreen noremoteplayback" tabindex="-1" aria-label="About Caleb video"></video>
                    </div>
                    <span class="cap"><span class="ping"></span> Live from the corner</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-5 reveal">
                <span class="eyebrow">The journey so far</span>
                <h2 class="pub-h2 mt-2">A short <em>timeline</em></h2>
                <p class="text-muted-cc mt-3" style="max-width:36ch">The highlights reel. The bloopers are not available to the public.</p>
            </div>
            <div class="col-lg-7">
                <div class="tl">
                    @foreach ($timeline as $i => [$tag, $title, $text])
                        <div class="tl-item reveal" style="--d:{{ $i * 70 }}ms">
                            <span class="tl-tag">{{ $tag }}</span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container">
        <div class="mb-5 reveal">
            <span class="eyebrow">Totally true</span>
            <h2 class="pub-h2 mt-2">Fun facts, <em>unfiltered</em></h2>
        </div>
        <div class="row g-4">
            @foreach ($fun as $i => [$bg, $text])
                <div class="col-md-6 col-lg-4 reveal" style="--d:{{ ($i % 3) * 90 }}ms">
                    <div class="fun-card" style="--bg:{{ $bg }}">
                        <span class="n">FACT {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <p>{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container text-center">
        <div class="reveal">
            <span class="eyebrow">Tools of the trade</span>
            <h2 class="pub-h2 mt-2 mx-auto">What's in the <em>toolbox</em></h2>
        </div>
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-4 reveal" style="max-width:760px;margin-inline:auto">
            @foreach ($skills as $s)<span class="skill-tag">{{ $s }}</span>@endforeach
        </div>
    </div>
</section>
@endsection
