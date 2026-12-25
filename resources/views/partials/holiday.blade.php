@php
    $holidayPage = request()->routeIs('public.about') ? 'about' : 'home';
@endphp

<canvas id="holiday-snow-canvas" aria-hidden="true"></canvas>
<canvas id="holiday-frost-canvas" class="holiday-frost-canvas" aria-hidden="true"></canvas>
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
                        </svg>
                        <div id="holiday-tree-ornaments" class="holiday-tree-ornaments"></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <span class="eyebrow">Community tree · shared live</span>
                    <h2 class="pub-h2 mt-2">Decorate Caleb's <em>Christmas tree</em></h2>
                    <p class="text-muted-cc mb-3">Pick an ornament below and <strong>tap anywhere on the tree</strong> to hang it! Everyone who visits sees what you left. Tap the ⭐ star on top to light it up.</p>

                    <div class="mb-3">
                        <div class="small fw-semibold mb-2">1. Choose an ornament</div>
                        <div class="d-flex flex-wrap gap-2" id="holiday-ornament-picker">
                            @foreach (['🔴', '🟡', '⭐', '👑', '☕', '🍬', '❄️'] as $i => $orn)
                                <button type="button" class="holiday-stamp-btn {{ $i === 0 ? 'is-selected' : '' }}" data-ornament="{{ $orn }}">{{ $orn }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-3" style="max-width:280px">
                        <input type="text" id="holiday-ornament-author" maxlength="40" class="form-control form-control-sm" placeholder="Your name (optional)">
                    </div>

                    <div class="small fw-semibold" id="holiday-tree-status">🎄 Tap the tree to hang your ornament!</div>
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

<nav class="holiday-dock" aria-label="Holiday controls">
    <button type="button" id="holiday-btn-snowball" class="holiday-dock-btn">
        <span>❄️</span>
        <span class="d-none d-sm-inline">Snowball</span>
        <span class="badge rounded-pill text-bg-light text-dark" id="holiday-snowball-hits">0</span>
    </button>
    <button type="button" id="holiday-btn-globe" class="holiday-dock-btn" title="Midnight Snowglobe">
        <span>🌙</span>
        <span class="d-none d-sm-inline">Globe</span>
    </button>
    <button type="button" id="holiday-btn-frost" class="holiday-dock-btn" title="Wipe-the-Frost Window">
        <span>🧊</span>
        <span class="d-none d-sm-inline">Frost</span>
    </button>
    <button type="button" id="holiday-btn-sound" class="holiday-dock-btn" title="8-bit Christmas Jukebox & SFX">
        <span id="holiday-sound-icon">🔇</span>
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
        <button type="button" class="holiday-toy-tile" data-toy="sleigh">
            <span class="toy-ico">🛷</span>
            <strong>Summon Santa</strong>
            <small>Flyby + sparkles</small>
        </button>
        <button type="button" class="holiday-toy-tile" data-toy="blizzard">
            <span class="toy-ico">🌨️</span>
            <strong>Blizzard Mode</strong>
            <small>Or shake phone!</small>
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
