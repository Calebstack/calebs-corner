@php
    $holidayPage = request()->routeIs('public.about') ? 'about' : 'home';
@endphp

<canvas id="holiday-snow-canvas" aria-hidden="true"></canvas>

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
        <span>Snowball</span>
        <span class="badge rounded-pill text-bg-light text-dark ms-1" id="holiday-snowball-hits">0</span>
    </button>
    <button type="button" id="holiday-btn-globe" class="holiday-dock-btn">
        <span>🌙</span>
        <span>Snowglobe</span>
    </button>
    <button type="button" id="holiday-btn-gifts" class="holiday-dock-btn">
        <span>🎁</span>
        <span id="holiday-gift-count">0/5</span>
    </button>
    <button type="button" id="holiday-btn-arcade" class="holiday-dock-btn">
        <span>👑</span>
        <span>Play</span>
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
