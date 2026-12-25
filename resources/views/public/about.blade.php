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
        ['#fff3cc', 'bi-book-half', 'I design magazine covers and layouts for a church magazine, every 2 months.'],
        ['#ffe7df', 'bi-shield-lock-fill', 'Yes, I built the private app behind this very website. It even has a bouncer.'],
        ['#e5ebff', 'bi-moon-stars-fill', "I write PHP when the sun's up and make pretty layouts when it's down."],
        ['#dcf3ea', 'bi-globe-europe-africa', 'I designed UI remotely for a cool team in Germany — all from my bedroom.'],
        ['#fff', 'bi-controller', "I'm a meme lord, very funny dude, and a master at Clash Royale."],
        ['#ffd65a', 'bi-mortarboard-fill', "There's a master's degree on my plate, and a to-do list even longer than that."],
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
                <p class="hero-lead reveal" style="--d:160ms;max-width:38ch">I make neat little apps, smooth interfaces, and tools that make life a bit easier. When I'm not coding, I'm probably designing something — or arguing about Clash Royale.</p>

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
                    @if (config('app.holiday_mode', true))
                        <button type="button" class="holiday-santa-hat" data-holiday-santa-hat aria-label="Drag or tap Santa hat" title="Drag me onto Caleb!">
                            <svg viewBox="0 0 120 96" width="84" height="68" aria-hidden="true">
                                <path d="M18 68 C24 26, 62 8, 98 30 C82 40, 78 52, 82 68 Z" fill="#e63e22" stroke="#17150f" stroke-width="4" stroke-linejoin="round"/>
                                <rect x="10" y="64" width="78" height="18" rx="9" fill="#ffffff" stroke="#17150f" stroke-width="4"/>
                                <circle cx="101" cy="34" r="11" fill="#ffffff" stroke="#17150f" stroke-width="4"/>
                            </svg>
                        </button>
                        <span class="holiday-video-badge b-top">🎄 Merry Christmas!</span>
                        <span class="holiday-video-badge b-bottom">❄️ End-of-Year Special</span>
                    @endif
                    <div class="clip">
                        <video data-loop-video src="{{ asset('videos/about.mp4') }}" autoplay muted loop playsinline preload="auto" disablepictureinpicture disableremoteplayback controlslist="nodownload noplaybackrate nofullscreen noremoteplayback" tabindex="-1" aria-label="About Caleb video"></video>
                    </div>
                    <span class="cap"><span class="ping"></span> Live from the corner @if (config('app.holiday_mode', true)) <button type="button" class="holiday-gift" data-gift-id="4" aria-label="Open hidden gift"></button>@endif</span>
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
        <div class="mb-4 mb-md-5 reveal">
            <span class="eyebrow">Totally true</span>
            <h2 class="pub-h2 mt-2">Fun facts, <em>unfiltered</em></h2>
        </div>
        <div class="row g-4">
            @foreach ($fun as $i => [$bg, $icon, $text])
                <div class="col-md-6 col-lg-4 reveal" style="--d:{{ ($i % 3) * 90 }}ms">
                    <div class="fun-card" style="--bg:{{ $bg }}">
                        <div class="fun-card-top">
                            <span class="n">FACT {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="fun-card-ico"><i class="bi {{ $icon }}"></i></span>
                        </div>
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
                        <div><b>Rage quits</b><span>0 (lies)@if (config('app.holiday_mode', true)) <button type="button" class="holiday-gift" data-gift-id="5" aria-label="Open hidden gift"></button>@endif</span></div>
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
