@php
    $holidayPage = request()->routeIs('public.about') ? 'about' : 'home';
@endphp

<canvas id="holiday-snow-canvas" aria-hidden="true"></canvas>
<audio id="holiday-bgm" src="{{ asset('audio/merry-christmas.mp3') }}" preload="auto" autoplay loop playsinline></audio>
<div id="holiday-freeze-overlay" class="holiday-freeze-overlay" aria-hidden="true"></div>
<div id="holiday-icicles" class="holiday-icicles" aria-hidden="true"></div>
<div id="holiday-sleigh" class="holiday-sleigh" aria-hidden="true">🎅🛷🦌✨</div>
<div id="holiday-snowman-stage" class="holiday-snowman-stage" aria-live="polite"></div>

<section class="pub-section holiday-tree-section">
    <div class="container">
        <div class="holiday-tree-card">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6 text-center">
                    <div class="holiday-tree-stage" id="holiday-tree-stage" data-ornaments-url="{{ route('holiday-ornaments.index') }}" data-ornaments-store="{{ route('holiday-ornaments.store') }}">
                        <button type="button" id="holiday-tree-star" class="holiday-tree-star" aria-label="Light up the tree star">⭐</button>
                        <svg class="holiday-tree-svg" viewBox="0 0 260 300" aria-hidden="true">
                            <rect x="112" y="246" width="36" height="40" rx="6" fill="#7c4a2d" stroke="#17150f" stroke-width="4"/>
                            <polygon points="130,22 60,115 200,115" fill="#1f8a63" stroke="#17150f" stroke-width="4" stroke-linejoin="round"/>
                            <polygon points="130,78 42,182 218,182" fill="#1b7957" stroke="#17150f" stroke-width="4" stroke-linejoin="round"/>
                            <polygon points="130,136 24,250 236,250" fill="#16684a" stroke="#17150f" stroke-width="4" stroke-linejoin="round"/>
                            <path d="M88 95 Q130 112 172 95" fill="none" stroke="#ffd65a" stroke-width="3" stroke-dasharray="5 6" stroke-linecap="round"/>
                            <path d="M68 156 Q130 180 192 156" fill="none" stroke="#ff5b3a" stroke-width="3" stroke-dasharray="5 6" stroke-linecap="round"/>
                            <path d="M50 220 Q130 248 210 220" fill="none" stroke="#ffd65a" stroke-width="3" stroke-dasharray="5 6" stroke-linecap="round"/>
                            <circle cx="98" cy="100" r="4" fill="#ff5b3a"/><circle cx="158" cy="98" r="4" fill="#ffd65a"/>
                            <circle cx="85" cy="162" r="4" fill="#ffd65a"/><circle cx="135" cy="169" r="4" fill="#ff8fa3"/><circle cx="178" cy="160" r="4" fill="#3e63dd"/>
                            <circle cx="72" cy="226" r="4" fill="#ff5b3a"/><circle cx="130" cy="235" r="4" fill="#ffd65a"/><circle cx="188" cy="226" r="4" fill="#ffffff"/>
                        </svg>
                        <div id="holiday-tree-ornaments" class="holiday-tree-ornaments"></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <span class="eyebrow">Community tree · shared live</span>
                    <h2 class="pub-h2 mt-2">Decorate Caleb's <em>Christmas tree</em></h2>
                    <p class="text-muted-cc mb-3">Pick an ornament below and <strong>tap anywhere on the tree</strong> to hang it! Everyone who visits sees what you left. Tap the ⭐ star on top to light it up.</p>

                    <div class="mb-3">
                        <div class="small fw-semibold mb-2">1. Choose an ornament (max 5 per person)</div>
                        <div class="d-flex flex-wrap gap-2" id="holiday-ornament-picker">
                            @foreach (['🔴', '🟡', '⭐', '👑', '☕', '🍬', '❄️'] as $i => $orn)
                                <button type="button" class="holiday-stamp-btn {{ $i === 0 ? 'is-selected' : '' }}" data-ornament="{{ $orn }}">{{ $orn }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="small fw-semibold" id="holiday-tree-status">🎄 0/5 ornaments placed — tap the tree!</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pub-section pb-0" id="holiday-cozy-wall" data-fun-url="{{ route('holiday-fun.state') }}" data-wish-url="{{ route('holiday-wishes.store') }}" data-cookie-url="{{ route('holiday-cookies.store') }}">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="holiday-wish-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="eyebrow" style="color:rgba(255,214,90,.85)">✨ 2027 Wish Wall</span>
                            <span class="badge rounded-pill text-bg-warning text-dark" id="holiday-wish-count">0 wishes</span>
                        </div>
                        <h2 class="h4 fw-bold mt-1 mb-2 text-white">🕯️ Light a Candle &amp; Make a Wish</h2>
                        <div id="holiday-candles-grid" class="holiday-candles-grid mb-3"></div>
                    </div>
                    <form id="holiday-wish-form" class="d-flex flex-column flex-sm-row gap-2">
                        <input type="text" id="holiday-wish-name" maxlength="40" class="form-control form-control-sm" placeholder="Name (optional)" style="max-width:150px">
                        <input type="text" id="holiday-wish-text" maxlength="120" required class="form-control form-control-sm flex-fill" placeholder="Your 2027 wish (e.g. More wins &amp; peace!)">
                        <button type="submit" class="btn btn-sm btn-warning fw-bold px-3 flex-shrink-0">Light 🕯️</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="holiday-cookie-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="eyebrow">Santa's Snack Counter</span>
                        <h2 class="h4 fw-bold mt-1 mb-1">🍪 Milk &amp; Cookies</h2>
                        <p class="small text-muted-cc mb-3">Tap to leave a cookie for Santa — shared live with everyone!</p>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="h2 fw-bold mb-0" id="holiday-cookie-count">0</div>
                            <div class="small text-muted-cc">cookies left so far</div>
                        </div>
                        <button type="button" id="holiday-cookie-btn" class="btn-ink">Leave a Cookie 🍪</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pub-section holiday-note-section">
    <div class="container">
        <div class="holiday-note-banner d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
            <div>
                <span class="eyebrow">Holiday guestbook · 5 days only</span>
                <h2 class="h4 fw-bold mt-1 mb-1">Leave a Christmas note for Caleb 🎄</h2>
                <p class="small mb-0 opacity-75">No sign-up needed. Drop a quick wish, joke, or Clash Royale challenge — only Caleb sees it.</p>
            </div>
            <button type="button" class="btn-ink flex-shrink-0" data-open-holiday-note>
                Send a note <i class="bi bi-envelope-heart-fill"></i>
            </button>
        </div>
    </div>
</section>

<nav class="holiday-dock" aria-label="Holiday controls" data-scores-url="{{ route('holiday-crown-scores.index') }}" data-scores-store="{{ route('holiday-crown-scores.store') }}" data-bgm-url="{{ asset('audio/merry-christmas.mp3') }}" data-quiz-url="{{ route('holiday-quiz.state') }}" data-quiz-submit="{{ route('holiday-quiz.submit') }}">
    <button type="button" id="holiday-btn-snowball" class="holiday-dock-btn">
        <span>❄️</span>
        <span class="d-none d-sm-inline">Snowball</span>
        <span class="badge rounded-pill text-bg-light text-dark" id="holiday-snowball-hits">0</span>
    </button>
    <button type="button" id="holiday-btn-globe" class="holiday-dock-btn" title="Midnight Snowglobe">
        <span>🌙</span>
        <span class="d-none d-sm-inline">Globe</span>
    </button>
    <button type="button" id="holiday-btn-sound" class="holiday-dock-btn is-active" title="Christmas Music &amp; SFX">
        <span id="holiday-sound-icon">🔊</span>
    </button>
    <button type="button" id="holiday-btn-toybox" class="holiday-dock-btn">
        <span>🎮</span>
        <span>Fun</span>
        <span class="badge rounded-pill text-bg-warning text-dark" id="holiday-gift-count">0/5</span>
    </button>
    <button type="button" class="holiday-dock-btn is-note" data-open-holiday-note>
        <span>💌</span>
        <span>Note</span>
    </button>
</nav>

<div id="holiday-sheet-backdrop" class="holiday-sheet-backdrop" aria-hidden="true">
    <div class="holiday-sheet" role="dialog" aria-modal="true" aria-label="Holiday activity">
        <div class="holiday-sheet-handle"></div>
        <div id="holiday-sheet-body"></div>
    </div>
</div>

<template id="holiday-toybox-template">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h5 fw-bold mb-0">🎄 Holiday Toybox</h3>
        <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
    </div>
    <p class="small text-muted mb-3">Tap any mini-experience to play on your phone!</p>
    <div class="holiday-toybox-grid">
        <button type="button" class="holiday-toy-tile" data-toy="arcade">
            <span class="toy-ico">👑</span>
            <strong>15s Crown Game</strong>
            <small>Tap falling crowns</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="scanner">
            <span class="toy-ico">🎅</span>
            <strong>Naughty or Nice</strong>
            <small>Thumbprint scanner</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="snowman">
            <span class="toy-ico">⛄</span>
            <strong>Build-a-Snowman</strong>
            <small>Drop on page</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="gifts">
            <span class="toy-ico">🎁</span>
            <strong>5-Gift Quest</strong>
            <small data-toy-gift-status>0/5 found</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="quiz">
            <span class="toy-ico">🧠</span>
            <strong>Know Caleb?</strong>
            <small>Win ₦5,000 gift!</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="blizzard">
            <span class="toy-ico">🌨️</span>
            <strong>Blizzard Mode</strong>
            <small>Or shake phone!</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="roulette">
            <span class="toy-ico">🎰</span>
            <strong>Secret Santa</strong>
            <small>Spin for a prize</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="elf">
            <span class="toy-ico">🧝</span>
            <strong>Elf Name</strong>
            <small>Get your elf title</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="freeze">
            <span class="toy-ico">🧊</span>
            <strong>Freeze Spell</strong>
            <small>Clash Royale ice!</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="polaroid">
            <span class="toy-ico">📸</span>
            <strong>Holiday Card</strong>
            <small>Download PNG</small>
        </button>
    </div>
</template>

<template id="holiday-scanner-template">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h5 fw-bold mb-0">🎅 Naughty or Nice Scanner</h3>
        <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
    </div>
    <p class="small text-muted mb-3">Enter your name and <strong>press &amp; hold</strong> your thumb on the scanner for 1.5s!</p>
    <input type="text" id="holiday-scan-name" maxlength="32" class="form-control mb-3" placeholder="Your name (e.g. Tunde)">
    <div class="text-center my-2" id="holiday-scan-stage">
        <button type="button" id="holiday-scan-pad" class="holiday-scan-pad">
            <span class="scan-ring"></span>
            <i class="bi bi-fingerprint"></i>
            <span class="small fw-bold mt-1" id="holiday-scan-label">HOLD THUMB</span>
        </button>
    </div>
    <div id="holiday-scan-result"></div>
</template>

<template id="holiday-snowman-template">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h5 fw-bold mb-0">⛄ Build-a-Snowman</h3>
        <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
    </div>
    <p class="small text-muted mb-3">Customize your snowman and drop it in the corner to wave while you scroll!</p>
    <div class="mb-2">
        <label class="small fw-semibold d-block mb-1">Hat</label>
        <div class="d-flex gap-2" data-sm-group="hat">
            <button type="button" class="holiday-stamp-btn is-selected" data-val="🎅">🎅</button>
            <button type="button" class="holiday-stamp-btn" data-val="🎩">🎩</button>
            <button type="button" class="holiday-stamp-btn" data-val="👑">👑</button>
            <button type="button" class="holiday-stamp-btn" data-val="🧢">🧢</button>
        </div>
    </div>
    <div class="mb-2">
        <label class="small fw-semibold d-block mb-1">Vibe / Shades</label>
        <div class="d-flex gap-2" data-sm-group="eyes">
            <button type="button" class="holiday-stamp-btn is-selected" data-val="😎">😎</button>
            <button type="button" class="holiday-stamp-btn" data-val="😁">😁</button>
            <button type="button" class="holiday-stamp-btn" data-val="🥶">🥶</button>
            <button type="button" class="holiday-stamp-btn" data-val="🤩">🤩</button>
        </div>
    </div>
    <div class="mb-3">
        <label class="small fw-semibold d-block mb-1">Scarf Color</label>
        <div class="d-flex gap-2" data-sm-group="scarf">
            <button type="button" class="holiday-stamp-btn is-selected" data-val="#ff5b3a">🔴</button>
            <button type="button" class="holiday-stamp-btn" data-val="#1f8a63">🟢</button>
            <button type="button" class="holiday-stamp-btn" data-val="#ffd65a">🟡</button>
            <button type="button" class="holiday-stamp-btn" data-val="#3e63dd">🔵</button>
        </div>
    </div>
    <button type="button" id="holiday-sm-drop" class="btn btn-dark w-100 rounded-pill py-2 fw-semibold">Drop Snowman onto Page ⛄</button>
</template>

<template id="holiday-note-template">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h5 fw-bold mb-0">💌 Drop Caleb a Note</h3>
        <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
    </div>
    <p class="small text-muted mb-3">He'll read it right in his private dashboard.</p>
    <form method="POST" action="{{ route('holiday-notes.store') }}" data-holiday-note-form>
        @csrf
        <input type="hidden" name="page" value="{{ $holidayPage }}">
        <input type="hidden" name="stamp" value="🎄">

        <div class="mb-3">
            <label class="form-label small fw-semibold mb-1">Pick a festive stamp</label>
            <div class="d-flex gap-2 flex-wrap">
                @foreach (['🎄', '❄️', '☕', '👑', '🎁', '🔥'] as $i => $stamp)
                    <button type="button" class="holiday-stamp-btn {{ $i === 0 ? 'is-selected' : '' }}" data-stamp="{{ $stamp }}">{{ $stamp }}</button>
                @endforeach
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold mb-1" for="holiday-note-name">Your name (optional)</label>
            <input id="holiday-note-name" name="name" type="text" maxlength="60" class="form-control" placeholder="e.g. A friend from Lagos">
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold mb-1" for="holiday-note-message">Message</label>
            <textarea id="holiday-note-message" name="message" rows="3" maxlength="500" required class="form-control" placeholder="Merry Christmas Caleb! Love the corner..."></textarea>
        </div>

        <div data-holiday-note-status></div>

        <button type="submit" class="btn btn-dark w-100 rounded-pill py-2 fw-semibold">
            Send to Caleb <i class="bi bi-send-fill ms-1"></i>
        </button>
    </form>
</template>
