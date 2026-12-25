@extends('layouts.public', ['title' => "Caleb's Corner"])

@section('content')
@php
    $letters = str_split('Caleb');
    $marquee = ['Pull up a chair', 'Coffee is loading', 'Pixels get pushed here', 'Bugs get squashed here', 'VIP only', 'Shoes off, ideas on', 'No sign-ups. Ever.', 'Welcome in'];
@endphp

<section class="hero">
    <div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="status-chip reveal"><span class="ping"></span> The corner is open &middot; come on in @if (config('app.holiday_mode', true)) <span id="holiday-nye-countdown" class="ms-1"></span>@endif</span>

                <h1 class="hero-name" aria-label="Caleb">
                    @foreach ($letters as $i => $ch)<span class="ch" style="--i:{{ $i }}">{{ $ch }}</span>@endforeach
                    <svg class="squiggle" viewBox="0 0 300 20" preserveAspectRatio="none" aria-hidden="true"><path d="M3 12 C 30 2, 50 2, 75 11 S 125 20, 150 10 S 205 2, 230 11 S 280 18, 297 8" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"/></svg>
                </h1>

                <p class="hero-lead reveal" style="--d:150ms">Welcome to <strong>Caleb's Corner</strong>. This is where I chill, dream up websites, and get my work done. Mostly in that order.</p>

                <div class="d-flex flex-wrap align-items-center gap-3 reveal" style="--d:250ms">
                    <a class="btn-ink" href="{{ route('public.about') }}">Meet the human <i class="bi bi-arrow-right"></i></a>
                    <span class="vip-sign"><i class="bi bi-door-closed-fill"></i> No login for you guys. VIP only.</span>
                    @if (config('app.holiday_mode', true))
                        <button type="button" class="holiday-gift" data-gift-id="1" aria-label="Open Christmas gift 1"></button>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="photo-stage reveal" style="--d:200ms">
                    <div class="photo-halo"></div>
                    <div class="spin-badge" aria-hidden="true">
                        <svg class="ring" viewBox="0 0 120 120"><defs><path id="ringpath" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0"/></defs><text><textPath href="#ringpath">Hello there &middot; Hello there &middot; Hello there &middot;</textPath></text></svg>
                        <i class="bi bi-hand-thumbs-up-fill"></i>
                    </div>
                    <div class="photo-arch">
                        <div class="watermark">@include('partials.logo', ['size' => 120])</div>
                        <img src="{{ asset('images/caleb.jpg') }}" alt="Caleb" onerror="this.style.display='none'">
                    </div>
                    @if (config('app.holiday_mode', true))
                        <button type="button" class="holiday-santa-hat" data-holiday-santa-hat aria-label="Drag or tap Santa hat" title="Drag me onto Caleb!">
                            <svg viewBox="0 0 120 96" width="84" height="68" aria-hidden="true">
                                <path d="M18 68 C24 26, 62 8, 98 30 C82 40, 78 52, 82 68 Z" fill="#e63e22" stroke="#17150f" stroke-width="4" stroke-linejoin="round"/>
                                <rect x="10" y="64" width="78" height="18" rx="9" fill="#ffffff" stroke="#17150f" stroke-width="4"/>
                                <circle cx="101" cy="34" r="11" fill="#ffffff" stroke="#17150f" stroke-width="4"/>
                            </svg>
                        </button>
                    @endif
                    <span class="sticker s1"><i class="bi bi-cup-hot-fill" style="color:var(--co-coral-ink)"></i> Powered by coffee</span>
                    <span class="sticker s2"><i class="bi bi-brush-fill"></i> Pixel perfectionist</span>
                    <span class="sticker s3"><i class="bi bi-lightning-charge-fill"></i> Ships things</span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="marquee-band" aria-hidden="true">
    <div class="marquee-track">
        @for ($r = 0; $r < 2; $r++)
            <div class="d-flex">
                @foreach ($marquee as $m)
                    <span class="marquee-item">{{ $m }} <i class="bi bi-asterisk"></i></span>
                @endforeach
            </div>
        @endfor
    </div>
</div>

<section class="pub-section">
    <div class="container">
        <div class="mb-4 mb-md-5 reveal">
            <span class="eyebrow">What goes on in here</span>
            <h2 class="pub-h2 mt-2">A tour of <em>the corner</em></h2>
        </div>

        <div class="bento">
            <article class="bt bt-code reveal">
                <span class="bt-num">01</span>
                <div class="bt-art">
                    <div class="win">
                        <div class="win-bar"><i></i><i></i><i></i><span>corner.php</span></div>
                        <div class="win-body">
                            <p><b class="c1">&lt;?php</b></p>
                            <p><b class="c2">function</b> <b class="c3">vibe</b>() {</p>
                            <p class="ind"><b class="c2">return</b> <b class="c4">'good'</b>;</p>
                            <p>}<span class="caret"></span></p>
                        </div>
                    </div>
                </div>
                <div><span class="bt-ico"><i class="bi bi-code-slash"></i></span><h3>Where code gets written</h3><p>Late-night PHP, tidy databases and the occasional victory dance when the tests finally pass.</p></div>
                @if (config('app.holiday_mode', true))
                    <div class="mt-2"><button type="button" class="holiday-gift" data-gift-id="2" aria-label="Open Christmas gift 2"></button></div>
                @endif
            </article>

            <article class="bt bt-design reveal" style="--d:80ms">
                <span class="bt-num">02</span>
                <div class="bt-art"><div class="swatches"><i style="--c:#ff5b3a"></i><i style="--c:#ffd65a"></i><i style="--c:#3e63dd"></i><i style="--c:#1f8a63"></i><i style="--c:#17150f"></i></div></div>
                <div><span class="bt-ico"><i class="bi bi-palette-fill"></i></span><h3>Where pixels get pushed</h3><p>Layouts, logos, magazine covers. If it can be nudged two pixels left, it will be.</p></div>
            </article>

            <article class="bt bt-ship reveal">
                <span class="bt-num">03</span>
                <div class="bt-art"><div class="ship-bar"><span></span></div><div class="ship-meta"><b>Shipping...</b><em>99%</em></div></div>
                <div><span class="bt-ico"><i class="bi bi-rocket-takeoff-fill"></i></span><h3>Where ideas ship</h3><p>Napkin sketch today, live link tomorrow.</p></div>
            </article>

            <article class="bt bt-vip reveal" style="--d:80ms">
                <span class="bt-num">04</span>
                <div class="bt-art"><div class="vip-badge"><i class="bi bi-shield-lock-fill"></i><span>VIP</span></div></div>
                <div><span class="bt-ico"><i class="bi bi-door-closed-fill"></i></span><h3>The VIP back office</h3><p>One key, one owner. It isn't you (sorry!).</p></div>
            </article>

            <article class="bt bt-vibe reveal" style="--d:160ms">
                <span class="bt-num">05</span>
                <div class="bt-art"><div class="vibes"><span>snacks</span><span>fonts</span><span>jokes</span><span>coffee</span><span>memes</span></div></div>
                <div><span class="bt-ico"><i class="bi bi-emoji-smile-fill"></i></span><h3>Where good vibes live</h3><p>Friendly visitors welcome. Bring snacks, opinions about fonts, or both.</p></div>
            </article>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3 reveal"><div class="big-fact"><div class="num"><span data-count="1">1</span></div><p>human, one corner, zero interns</p></div></div>
            <div class="col-6 col-md-3 reveal" style="--d:80ms"><div class="big-fact"><div class="num"><span data-count="100">100</span>%</div><p>handcrafted, never copy-pasted</p></div></div>
            <div class="col-6 col-md-3 reveal" style="--d:160ms"><div class="big-fact"><div class="num"><span data-count="24">24</span>/7</div><p>of thinking about the next feature</p></div></div>
            <div class="col-6 col-md-3 reveal" style="--d:240ms"><div class="big-fact"><div class="num"><span data-count="0">0</span></div><p>sign-ups required. Seriously.</p></div></div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="container">
        <div class="cta-band reveal">
            <span class="eyebrow" style="color:rgba(251,248,242,.6)">Curious?</span>
            <h2 class="mt-2">Want the full backstory?</h2>
            <p>Where I studied, what I've built, and a few embarrassingly honest fun facts.</p>
            <div class="d-inline-flex align-items-center gap-3 flex-wrap justify-content-center">
                <a class="btn-ink" href="{{ route('public.about') }}">Read about Caleb <i class="bi bi-arrow-right"></i></a>
                @if (config('app.holiday_mode', true))
                    <button type="button" class="holiday-gift" data-gift-id="3" aria-label="Open Christmas gift 3"></button>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
