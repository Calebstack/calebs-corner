<canvas id="holiday-snow-canvas" aria-hidden="true"></canvas>
<audio id="holiday-bgm" src="{{ asset('audio/merry-christmas.mp3') }}" preload="auto" autoplay loop playsinline></audio>
<div id="holiday-freeze-overlay" class="holiday-freeze-overlay" aria-hidden="true"></div>
<div id="holiday-icicles" class="holiday-icicles" aria-hidden="true"></div>
<div id="holiday-sleigh" class="holiday-sleigh" aria-hidden="true">🎅🛷🦌✨</div>

<nav class="holiday-dock" aria-label="Holiday controls" data-bgm-url="{{ asset('audio/merry-christmas.mp3') }}">
    <button type="button" id="holiday-btn-globe" class="holiday-dock-btn" title="Midnight Snowglobe">
        <span>🌙</span>
        <span class="d-none d-sm-inline">Globe</span>
    </button>
    <button type="button" id="holiday-btn-sound" class="holiday-dock-btn is-active" title="Christmas Music &amp; SFX">
        <span id="holiday-sound-icon">🔊</span>
    </button>
</nav>
