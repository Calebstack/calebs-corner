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
        ['2024', 'bi-mortarboard-fill', 'B.Sc. Computer Science', "Redeemer's University. Four years, many all-nighters, one very happy graduate."],
        ['Cert', 'bi-patch-check-fill', 'Software Development Certificate', 'Moat Academy. The place where PHP got serious.'],
        ['Remote', 'bi-globe-europe-africa', 'UI Designer at HOPn', 'Pushing pixels for a team in Germany, all from a laptop in Nigeria.'],
        ['Lagos', 'bi-flag-fill', 'NYSC at Powersoft Integrated Solutions Ltd', 'Served the nation, shipped real software, survived Lagos traffic.'],
        ['Now', 'bi-lightning-charge-fill', 'Freelancing', 'Apparently nobody wants to employ this guy, so he employs himself. Business is booming (he says).'],
    ];
    $fun = [
        ['#fff3cc', 'I design magazine covers and layouts for a church magazine, every 2 months.'],
        ['#ffe7df', 'Yes, I built the private app behind this very website. It even has a bouncer.'],
        ['#e5ebff', 'My day job is PHP. My night job is making things look pretty.'],
        ['#dcf3ea', 'I once designed UI for a company in Germany without ever leaving Nigeria.'],
        ['#fff', "I'm a very funny dude and a master at Clash Royale."],
        ['#ffd65a', 'There is a master\'s degree on my plate, and a to-do list longer than that.'],
    ];
    $stack = [
        ['Backend', 'bi-hdd-network-fill', 'tone-coral', ['PHP', 'Laravel', 'MySQL', 'MongoDB']],
        ['Frontend', 'bi-window-stack', 'tone-blue', ['JavaScript', 'Bootstrap', 'jQuery', 'AJAX']],
        ['Cloud', 'bi-cloud-fill', 'tone-green', ['AWS', 'Docker']],
        ['Design', 'bi-vector-pen', 'tone-butter', ['UI / UX', 'Graphic design', 'Magazine layouts']],
    ];
    $deck = [
        ['Hog Rider', 'hog-rider.png', 4],
        ['Musketeer', 'musketeer.png', 4],
        ['Cannon', 'cannon.png', 3],
        ['Ice Golem', 'ice-golem.png', 2],
        ['Ice Spirit', 'ice-spirit.png', 1],
        ['Skeletons', 'skeletons.png', 1],
        ['Fireball', 'fireball.png', 4],
        ['The Log', 'the-log.png', 2],
    ];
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
        <div class="mb-4 mb-md-5 text-center reveal">
            <span class="eyebrow">The journey so far</span>
            <h2 class="pub-h2 mt-2 mx-auto">A short <em>timeline</em></h2>
            <p class="text-muted-cc mt-2 mx-auto" style="max-width:36ch">The highlights reel. The bloopers are not available to the public.</p>
        </div>
        <div class="tl2">
            @foreach ($timeline as $i => [$tag, $icon, $title, $text])
                <div class="tl2-item {{ $i % 2 ? 'is-right' : 'is-left' }} {{ $i === count($timeline) - 1 ? 'is-now' : '' }} reveal">
                    <span class="tl2-node"><i class="bi {{ $icon }}"></i></span>
                    <div class="tl2-card">
                        <span class="tl2-tag">{{ $tag }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container">
        <div class="mb-4 mb-md-5 reveal d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <span class="eyebrow">Totally true</span>
                <h2 class="pub-h2 mt-2 mb-0">Fun facts, <em>unfiltered</em></h2>
            </div>
            @if (config('app.holiday_mode', true))
                <button type="button" class="holiday-gift" data-gift-id="4" aria-label="Open Christmas gift 4"></button>
            @endif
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
    <div class="container">
        <div class="arena reveal">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <span class="eyebrow" style="color:rgba(251,248,242,.6)">Side quest</span>
                    <h2 class="arena-h">Player one has entered <em>the arena.</em></h2>
                    <p class="arena-p">Between code and design, I play Clash Royale. Seriously. It's my best game, and I will absolutely tell you about my deck whether you ask or not.</p>
                    <div class="arena-stats">
                        <div><b>Trophies</b><span>classified</span></div>
                        <div><b>Favorite card</b><span>the one I'm losing with</span></div>
                        <div><b>Rage quits</b><span>0 (lies)</span></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="deck">
                        @foreach ($deck as $i => [$name, $img, $cost])
                            <div class="rcard" title="{{ $name }} ({{ $cost }} Elixir)" style="--r: {{ ($i % 2 ? 1 : -1) * (2 + $i % 3) }}deg; --i: {{ $i }}">
                                <span class="cost"><i class="bi bi-droplet-fill"></i>{{ $cost }}</span>
                                <img class="rcard-img" src="{{ asset('images/cards/'.$img) }}" alt="{{ $name }}" loading="lazy">
                            </div>
                        @endforeach
                    </div>
                    <p class="text-center mt-3 mb-0 small" style="color:rgba(251,248,242,.72);font-family:var(--font-mono)">HOG 2.6 CYCLE &middot; ALLEGEDLY UNBEATABLE</p>
                    @if (config('app.holiday_mode', true))
                        <div class="d-flex justify-content-center align-items-center gap-3 mt-3 flex-wrap">
                            <button type="button" class="holiday-gift" data-gift-id="5" aria-label="Open Christmas gift 5"></button>
                            <button type="button" class="btn btn-sm btn-info fw-bold rounded-pill px-3" data-cast-freeze>❄️ Cast Freeze Spell</button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container">
        <div class="mb-4 mb-md-5 text-center reveal">
            <span class="eyebrow">Tools of the trade</span>
            <h2 class="pub-h2 mt-2 mx-auto">What's in the <em>toolbox</em></h2>
        </div>
        <div class="row g-3 g-md-4">
            @foreach ($stack as $i => [$name, $icon, $tone, $items])
                <div class="col-6 col-lg-3 reveal" style="--d:{{ $i * 70 }}ms">
                    <div class="tool-card {{ $tone }}">
                        <span class="tool-ico"><i class="bi {{ $icon }}"></i></span>
                        <h3>{{ $name }}</h3>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($items as $s)<span class="skill-tag">{{ $s }}</span>@endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
