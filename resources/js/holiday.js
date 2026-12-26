/**
 * Caleb's Corner — 5-Day Christmas Interactive Layer
 * Mobile-first: touch snow roll-off, tap-to-throw snowballs,
 * interactive fairy lights, Midnight Snowglobe mode, 5-gift hunt,
 * and "Drop Caleb a Christmas Note" bottom-sheet.
 */
export function initHolidayMode() {
    if (!document.body.classList.contains('is-holiday')) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isMobile = window.innerWidth < 768;
    const STORAGE_GIFTS = 'caleb_holiday_gifts_v3';
    const STORAGE_GLOBE = 'caleb_holiday_snowglobe_v1';

    try {
        localStorage.removeItem('caleb_holiday_gifts_v1');
        localStorage.removeItem('caleb_holiday_gifts_v2');
    } catch (_) {}

    const GIFTS_DATA = {
        1: {
            title: 'Gift #1 · Behind the Frame',
            text: "You actually spotted the stealth gift tucked inside Caleb's photo arch! Sharp eyes.",
            hint: 'Riddle #2 → Check inside the PHP code window on Home (where vibe() returns something good).',
        },
        2: {
            title: 'Gift #2 · Secret Return Value',
            text: "Inside corner.php: vibe() actually returns 'festive' for the next 5 days until New Year!",
            hint: 'Riddle #3 → Scroll to Bento Card 05 ("Where good vibes live") and look closely at the floating tags.',
        },
        3: {
            title: 'Gift #3 · Good Vibes Only',
            text: 'Snacks, fonts, jokes, coffee, memes — and one sneaky Christmas gift.',
            hint: 'Riddle #4 → Head to the About page! Look right beside "Live from the corner" on Caleb\'s video.',
        },
        4: {
            title: 'Gift #4 · Live From the Corner',
            text: 'You caught the gift hiding right next to the live indicator!',
            hint: 'Final Riddle #5 → Enter the Clash Royale Arena on About. Check the stat that says "0 (lies)".',
        },
        5: {
            title: 'Gift #5 · Zero Rage Quits (Lies)',
            text: "You tracked down all 5 pro-max camouflaged gifts across Home & About. Legend!",
            hint: 'All 5 unlocked!',
        },
    };

    const HIT_QUIPS = [
        'Hey! Watch the pixels!',
        'Direct frost hit!',
        'Coffee spilled!',
        'Hog Rider approved!',
        'Brrr! Cold!',
        'Pixel-perfect aim!',
        'Snowed in!',
    ];

    // ------------------------------------------------------------------
    // 1. Falling Snow Canvas
    // ------------------------------------------------------------------
    const canvas = document.getElementById('holiday-snow-canvas');
    let blizzardUntil = 0;
    let gyroWind = 0;
    if (canvas && !reduceMotion) {
        const ctx = canvas.getContext('2d');
        const count = isMobile ? 58 : 96;
        let w = 0;
        let h = 0;
        const flakes = [];

        const resize = () => {
            w = canvas.width = window.innerWidth;
            h = canvas.height = window.innerHeight;
        };
        resize();
        window.addEventListener('resize', resize, { passive: true });

        for (let i = 0; i < count; i++) {
            flakes.push({
                x: Math.random() * w,
                y: Math.random() * h,
                r: 1.4 + Math.random() * 2.8,
                vy: 0.55 + Math.random() * 1.15,
                vx: (Math.random() - 0.5) * 0.45,
                a: 0.4 + Math.random() * 0.55,
            });
        }

        const tick = () => {
            const isBlizzard = Date.now() < blizzardUntil;
            const speedMult = isBlizzard ? 3.2 : 1;
            const wind = (isBlizzard ? 2.1 : 0) + gyroWind;
            ctx.clearRect(0, 0, w, h);
            for (const f of flakes) {
                f.y += f.vy * speedMult;
                f.x += (f.vx + wind) + Math.sin(f.y * 0.012) * 0.25;
                if (f.y > h + 6) {
                    f.y = -6;
                    f.x = Math.random() * w;
                }
                if (f.x > w + 6) f.x = -6;
                if (f.x < -6) f.x = w + 6;
                ctx.beginPath();
                ctx.arc(f.x, f.y, isBlizzard ? f.r * 1.25 : f.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${isBlizzard ? Math.min(1, f.a + 0.25) : f.a})`;
                ctx.fill();
            }
            requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    }

    // ------------------------------------------------------------------
    // 1B. Cozy Polyphonic Christmas Music Box & SFX (ON by default)
    // ------------------------------------------------------------------
    const soundBtn = document.getElementById('holiday-btn-sound');
    const soundIcon = document.getElementById('holiday-sound-icon');
    let soundOn = true;
    let audioCtx = null;
    let jingleTimer = null;
    let musicStarted = false;

    const ensureAudio = () => {
        if (!audioCtx) {
            const AC = window.AudioContext || window.webkitAudioContext;
            if (AC) audioCtx = new AC();
        }
        if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
        return audioCtx;
    };

    const playBell = (freq, dur = 0.28, vol = 0.055, bassFreq = 0) => {
        if (!soundOn) return;
        const ctx = ensureAudio();
        if (!ctx) return;
        const now = ctx.currentTime;

        // Warm bell fundamental + soft octave shimmer
        const osc = ctx.createOscillator();
        const over = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        over.type = 'triangle';
        osc.frequency.setValueAtTime(freq, now);
        over.frequency.setValueAtTime(freq * 2, now);

        const overGain = ctx.createGain();
        overGain.gain.setValueAtTime(0.18, now);

        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.linearRampToValueAtTime(vol, now + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0008, now + dur);

        osc.connect(gain);
        over.connect(overGain);
        overGain.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        over.start(now);
        osc.stop(now + dur + 0.02);
        over.stop(now + dur + 0.02);

        if (bassFreq > 0) {
            const bass = ctx.createOscillator();
            const bg = ctx.createGain();
            bass.type = 'triangle';
            bass.frequency.setValueAtTime(bassFreq, now);
            bg.gain.setValueAtTime(0.0001, now);
            bg.gain.linearRampToValueAtTime(vol * 0.45, now + 0.03);
            bg.gain.exponentialRampToValueAtTime(0.0008, now + dur * 1.4);
            bass.connect(bg);
            bg.connect(ctx.destination);
            bass.start(now);
            bass.stop(now + dur * 1.45);
        }
    };

    const playTone = (freq, dur = 0.12, type = 'triangle', vol = 0.06) => {
        if (!soundOn) return;
        const ctx = ensureAudio();
        if (!ctx) return;
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, now);
        gain.gain.setValueAtTime(0.001, now);
        gain.gain.linearRampToValueAtTime(vol, now + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0008, now + dur);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + dur + 0.02);
    };

    const sfxPop = () => playBell(784 + Math.random() * 180, 0.22, 0.06);
    const sfxSnow = () => playTone(220, 0.09, 'sine', 0.05);
    const sfxSnap = () => { playTone(1046, 0.06, 'triangle', 0.05); setTimeout(() => playTone(620, 0.08, 'sine', 0.04), 45); };
    const sfxGift = () => { [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => setTimeout(() => playBell(f, 0.3, 0.065), i * 90)); };

    // "We Wish You a Merry Christmas" (melody + bass)
    const SONG = [
        [392.0, 196.0], [523.25, 261.63], [523.25, 0], [587.33, 0], [523.25, 0], [493.88, 0],
        [440.0, 220.0], [440.0, 0], [440.0, 0], [587.33, 293.66], [587.33, 0], [659.25, 0],
        [587.33, 0], [523.25, 0], [493.88, 246.94], [392.0, 0], [392.0, 0],
        [659.25, 329.63], [659.25, 0], [698.46, 0], [659.25, 0], [587.33, 0],
        [523.25, 261.63], [440.0, 0], [392.0, 196.0], [392.0, 0],
        [440.0, 220.0], [587.33, 293.66], [493.88, 246.94], [523.25, 261.63], [0, 0], [0, 0],
    ];
    let jIdx = 0;

    const bgmEl = document.getElementById('holiday-bgm');
    const bgmUrl = document.querySelector('.holiday-dock')?.dataset.bgmUrl;
    const bgmAudio = bgmEl || (bgmUrl ? new Audio(bgmUrl) : null);
    if (bgmAudio) {
        bgmAudio.loop = true;
        bgmAudio.volume = 0.5;
        bgmAudio.preload = 'auto';
    }

    const startMusicLoop = () => {
        if (!soundOn || musicStarted) return;
        musicStarted = true;
        if (bgmAudio) {
            const p = bgmAudio.play();
            if (p && p.catch) {
                p.catch(() => {
                    // Browser blocked autoplay before gesture; allow retry on first touch/click
                    musicStarted = false;
                });
            }
            return;
        }
        ensureAudio();
        clearInterval(jingleTimer);
        jingleTimer = setInterval(() => {
            if (!soundOn) return;
            const [mel, bass] = SONG[jIdx % SONG.length];
            if (mel > 0) playBell(mel, 0.34, 0.042, bass);
            jIdx += 1;
        }, 290);
    };

    // Try playing immediately on page open, and also on earliest touch/click/key
    const unlockAudio = () => {
        if (soundOn && !musicStarted) startMusicLoop();
    };
    startMusicLoop();
    ['pointerdown', 'touchstart', 'click', 'keydown'].forEach((evt) => {
        document.addEventListener(evt, unlockAudio, { once: true, passive: true });
    });

    soundBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        soundOn = !soundOn;
        soundBtn.classList.toggle('is-active', soundOn);
        if (soundIcon) soundIcon.textContent = soundOn ? '🔊' : '🔇';
        if (soundOn) {
            musicStarted = false;
            startMusicLoop();
            showToastChip(window.innerWidth / 2, window.innerHeight - 90, 'Christmas music ON! 🎶');
        } else {
            musicStarted = false;
            clearInterval(jingleTimer);
            bgmAudio?.pause();
        }
    });

    // ------------------------------------------------------------------
    // 2. Interactive Fairy Lights
    // ------------------------------------------------------------------
    const lightsWrap = document.getElementById('holiday-lights');
    if (lightsWrap) {
        const colors = ['#ff5b3a', '#ffd65a', '#3e63dd', '#1f8a63', '#ff8fa3'];
        const PIANO_SCALE = [523.25, 587.33, 659.25, 698.46, 783.99, 880.0, 987.77, 1046.5];
        const bulbCount = isMobile ? 14 : 26;
        for (let i = 0; i < bulbCount; i++) {
            const bulb = document.createElement('button');
            bulb.type = 'button';
            bulb.className = 'holiday-bulb';
            bulb.setAttribute('aria-label', 'Twinkle Christmas light');
            bulb.style.setProperty('--bulb-color', colors[i % colors.length]);
            bulb.style.setProperty('--twinkle-dur', `${1.6 + (i % 4) * 0.45}s`);
            bulb.style.setProperty('--twinkle-delay', `${(i % 5) * 0.25}s`);
            bulb.addEventListener('click', () => {
                playBell(PIANO_SCALE[i % PIANO_SCALE.length], 0.32, 0.075);
                bulb.classList.remove('is-popped');
                void bulb.offsetWidth;
                bulb.classList.add('is-popped');
                setTimeout(() => bulb.classList.remove('is-popped'), 750);
            });
            lightsWrap.appendChild(bulb);
        }
    }

    // ------------------------------------------------------------------
    // 3. Snow Caps & Rolling Snowballs (Touch + Pointer)
    // ------------------------------------------------------------------
    const cappedSelectors = '.co-pill, .bento .bt, .fun-card, .tool-card, .cta-band, .arena, .holiday-nye-bar, .status-chip, .hero-name, .about-hero h1, .about-hero .eyebrow';
    const spawnRollers = (rect, clientX) => {
        if (reduceMotion) return;
        const n = isMobile ? 3 : 5;
        for (let i = 0; i < n; i++) {
            const ball = document.createElement('div');
            ball.className = 'holiday-roller';
            const startX = clientX
                ? Math.min(Math.max(clientX + (Math.random() - 0.5) * 40, rect.left + 8), rect.right - 8)
                : rect.left + 16 + Math.random() * Math.max(20, rect.width - 32);
            const startY = Math.max(8, rect.top);
            ball.style.left = `${startX}px`;
            ball.style.top = `${startY}px`;
            document.body.appendChild(ball);

            const dir = Math.random() > 0.5 ? 1 : -1;
            const dx = dir * (28 + Math.random() * 65);
            const dy = 70 + Math.random() * 90;
            ball.animate(
                [
                    { transform: 'translate(0, 0) scale(1) rotate(0deg)', opacity: 1 },
                    { transform: `translate(${dx * 0.5}px, ${dy * 0.35}px) scale(0.95) rotate(${dir * 180}deg)`, opacity: 0.95, offset: 0.45 },
                    { transform: `translate(${dx}px, ${dy}px) scale(0.3) rotate(${dir * 360}deg)`, opacity: 0 },
                ],
                { duration: 680 + Math.random() * 250, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
            ).onfinish = () => ball.remove();
        }
    };

    document.querySelectorAll(cappedSelectors).forEach((el) => {
        const cap = document.createElement('span');
        cap.className = 'holiday-snowcap';
        cap.setAttribute('aria-hidden', 'true');
        el.appendChild(cap);

        let cooldown = 0;
        const triggerRoll = (e) => {
            const now = Date.now();
            if (now - cooldown < 900) return;
            cooldown = now;
            cap.classList.add('is-rolled');
            const pt = e.touches?.[0] || e;
            spawnRollers(el.getBoundingClientRect(), pt?.clientX);
            setTimeout(() => cap.classList.remove('is-rolled'), 2400);
        };

        el.addEventListener('pointerenter', triggerRoll, { passive: true });
        el.addEventListener('touchstart', triggerRoll, { passive: true });
    });

    // ------------------------------------------------------------------
    // 4. Snowglobe Night Mode
    // ------------------------------------------------------------------
    const globeBtn = document.getElementById('holiday-btn-globe');
    const applyGlobe = (on) => {
        document.body.classList.toggle('is-snowglobe', on);
        globeBtn?.classList.toggle('is-active', on);
        try { localStorage.setItem(STORAGE_GLOBE, on ? '1' : '0'); } catch (_) {}
    };
    try {
        if (localStorage.getItem(STORAGE_GLOBE) === '1') applyGlobe(true);
    } catch (_) {}
    globeBtn?.addEventListener('click', () => applyGlobe(!document.body.classList.contains('is-snowglobe')));

    // ------------------------------------------------------------------
    // 5. Snowball Fight Mode (Mobile Tap-to-Throw)
    // ------------------------------------------------------------------
    const snowballBtn = document.getElementById('holiday-btn-snowball');
    const hitsEl = document.getElementById('holiday-snowball-hits');
    let snowballMode = false;
    let hits = 0;

    snowballBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        snowballMode = !snowballMode;
        document.body.classList.toggle('is-snowball-mode', snowballMode);
        snowballBtn.classList.toggle('is-active', snowballMode);
        if (snowballMode) {
            showToastChip(window.innerWidth / 2, window.innerHeight - 90, 'Tap anywhere to throw snowballs!');
        }
    });

    function showToastChip(x, y, text) {
        const chip = document.createElement('div');
        chip.className = 'holiday-hit-chip';
        chip.style.left = `${Math.min(Math.max(x, 80), window.innerWidth - 80)}px`;
        chip.style.top = `${Math.max(y, 50)}px`;
        chip.textContent = text;
        document.body.appendChild(chip);
        setTimeout(() => chip.remove(), 1150);
    }

    const targetSelector = '.hero-name .ch, .sticker, .photo-arch, .bt, .fun-card, .rcard, .tool-card, .big-fact, .fact, .video-frame';

    document.addEventListener('click', (e) => {
        if (!snowballMode) return;
        if (e.target.closest('.holiday-dock, .holiday-sheet-backdrop')) return;

        // Prevent accidental navigation while playing snowball fight
        const link = e.target.closest('a, button:not(.holiday-dock-btn)');
        if (link) e.preventDefault();

        const tx = e.clientX;
        const ty = e.clientY;
        const sx = window.innerWidth / 2;
        const sy = window.innerHeight - 40;

        const proj = document.createElement('div');
        proj.className = 'holiday-snowball-proj';
        proj.style.left = `${sx}px`;
        proj.style.top = `${sy}px`;
        document.body.appendChild(proj);

        const anim = proj.animate(
            [
                { transform: 'translate(0, 0) scale(1.3)' },
                { transform: `translate(${(tx - sx) * 0.5}px, ${(ty - sy) * 0.5 - 65}px) scale(1.05)`, offset: 0.5 },
                { transform: `translate(${tx - sx}px, ${ty - sy}px) scale(0.75)` },
            ],
            { duration: 260, easing: 'cubic-bezier(0.2, 0.8, 0.3, 1)' }
        );

        anim.onfinish = () => {
            proj.remove();
            const splat = document.createElement('div');
            splat.className = 'holiday-splat';
            splat.style.left = `${tx}px`;
            splat.style.top = `${ty}px`;
            document.body.appendChild(splat);
            setTimeout(() => splat.remove(), 500);

            const hitTarget = document.elementFromPoint(tx, ty)?.closest(targetSelector);
            if (hitTarget) {
                sfxSnow();
                hits += 1;
                if (hitsEl) hitsEl.textContent = String(hits);
                hitTarget.classList.remove('is-snow-hit');
                void hitTarget.offsetWidth;
                hitTarget.classList.add('is-snow-hit');
                const quip = HIT_QUIPS[hits % HIT_QUIPS.length];
                showToastChip(tx, ty, quip);
            }
        };
    }, true);

    // ------------------------------------------------------------------
    // 6. 5-Day Scavenger Hunt (5 Gifts across Home & About)
    // ------------------------------------------------------------------
    const giftCountEl = document.getElementById('holiday-gift-count');
    const giftDockBtn = document.getElementById('holiday-btn-gifts');
    const sheetBackdrop = document.getElementById('holiday-sheet-backdrop');
    const sheetBody = document.getElementById('holiday-sheet-body');

    const loadFoundGifts = () => {
        try {
            const raw = JSON.parse(localStorage.getItem(STORAGE_GIFTS) || '[]');
            return new Set(Array.isArray(raw) ? raw.map(Number) : []);
        } catch (_) {
            return new Set();
        }
    };

    const saveFoundGifts = (set) => {
        try { localStorage.setItem(STORAGE_GIFTS, JSON.stringify([...set])); } catch (_) {}
    };

    const foundGifts = loadFoundGifts();

    const syncGiftsUI = () => {
        if (giftCountEl) giftCountEl.textContent = `${foundGifts.size}/5`;
        document.querySelectorAll('.holiday-gift').forEach((btn) => {
            const id = Number(btn.dataset.giftId);
            const isFound = foundGifts.has(id);
            btn.classList.toggle('is-found', isFound);
            btn.innerHTML = isFound ? '✓🎁' : '🎁';
        });
    };

    const launchConfetti = () => {
        if (reduceMotion) return;
        const colors = ['#ff5b3a', '#ffd65a', '#1f8a63', '#3e63dd', '#ffffff'];
        for (let i = 0; i < 42; i++) {
            const c = document.createElement('div');
            c.className = 'holiday-confetti';
            c.style.background = colors[i % colors.length];
            c.style.left = `${20 + Math.random() * 60}vw`;
            c.style.top = '45vh';
            document.body.appendChild(c);
            const dx = (Math.random() - 0.5) * 260;
            const dy = -120 - Math.random() * 180;
            c.animate(
                [
                    { transform: 'translate(0,0) rotate(0deg)', opacity: 1 },
                    { transform: `translate(${dx}px, ${dy + 260}px) rotate(${Math.random() * 520}deg)`, opacity: 0 },
                ],
                { duration: 1100 + Math.random() * 500, easing: 'cubic-bezier(0.2, 0.8, 0.3, 1)' }
            ).onfinish = () => c.remove();
        }
    };

    const openSheet = (html) => {
        if (!sheetBackdrop || !sheetBody) return;
        sheetBody.innerHTML = html;
        sheetBackdrop.classList.add('is-open');
        sheetBackdrop.setAttribute('aria-hidden', 'false');
    };

    const closeSheet = () => {
        if (!sheetBackdrop) return;
        sheetBackdrop.classList.remove('is-open');
        sheetBackdrop.setAttribute('aria-hidden', 'true');
    };

    sheetBackdrop?.addEventListener('click', (e) => {
        if (e.target === sheetBackdrop || e.target.closest('[data-holiday-close]')) {
            closeSheet();
        }
    });

    document.querySelectorAll('.holiday-gift').forEach((btn) => {
        btn.addEventListener('click', () => {
            sfxGift();
            const id = Number(btn.dataset.giftId);
            const newlyFound = !foundGifts.has(id);
            foundGifts.add(id);
            saveFoundGifts(foundGifts);
            syncGiftsUI();
            if (newlyFound) launchConfetti();

            const info = GIFTS_DATA[id] || { title: `Gift #${id}`, text: 'Merry Christmas!', hint: '' };
            const allDone = foundGifts.size >= 5;
            openSheet(`
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="badge rounded-pill text-bg-danger">${foundGifts.size} / 5 Gifts Found</span>
                    <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
                </div>
                <h3 class="h5 fw-bold mb-2">${info.title}</h3>
                <p class="mb-3">${info.text}</p>
                ${allDone
                    ? '<div class="alert alert-success py-2 px-3 small fw-semibold mb-3">🏆 All 5 gifts unlocked! <strong>Take a screenshot of this and send it to Caleb (the creator) to claim your reward!</strong></div>'
                    : `<div class="alert alert-warning py-2 px-3 small mb-2">🎁 <strong>Reward Quest:</strong> Find &amp; open all 5 gifts to unlock a reward from Caleb!</div><p class="small text-muted mb-3"><i class="bi bi-compass me-1"></i> ${info.hint}</p>`}
                <button type="button" class="btn btn-dark w-100 rounded-pill" data-holiday-close>Keep Exploring</button>
            `);
        });
    });

    giftDockBtn?.addEventListener('click', () => {
        const allDone = foundGifts.size >= 5;
        openSheet(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 fw-bold mb-0">🎁 5-Day Gift Hunt (${foundGifts.size}/5)</h3>
                <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
            </div>
            <p class="small text-muted mb-3">Find all 5 wrapped gifts tucked across the <strong>Home</strong> (3 gifts) and <strong>About</strong> (2 gifts) pages!</p>
            <div class="d-flex gap-2 mb-3">
                ${[1, 2, 3, 4, 5].map((n) => `
                    <span class="badge ${foundGifts.has(n) ? 'text-bg-success' : 'text-bg-light border text-dark'} flex-fill py-2">
                        ${foundGifts.has(n) ? `✓ #${n}` : `🎁 #${n}`}
                    </span>
                `).join('')}
            </div>
            ${allDone
                ? '<div class="alert alert-success py-2 px-3 small fw-semibold mb-3">🏆 All 5 gifts unlocked! <strong>Take a screenshot of this and send it to Caleb (the creator) to claim your reward!</strong></div>'
                : '<p class="small text-muted mb-3">🎁 Open all 5 gifts across Home &amp; About to unlock a reward from Caleb!</p>'}
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary rounded-pill" data-reset-gifts>Reset Quest</button>
                <button type="button" class="btn btn-dark flex-fill rounded-pill" data-holiday-close>Got it</button>
            </div>
        `);
        sheetBody.querySelector('[data-reset-gifts]')?.addEventListener('click', () => {
            foundGifts.clear();
            saveFoundGifts(foundGifts);
            syncGiftsUI();
            closeSheet();
            showToastChip(window.innerWidth / 2, window.innerHeight - 90, '5-Gift Quest reset! Hunt again 🎁');
        });
    });

    syncGiftsUI();

    // ------------------------------------------------------------------
    // 7. "Drop Caleb a Christmas Note" Modal
    // ------------------------------------------------------------------
    const noteSheetTemplate = document.getElementById('holiday-note-template');
    const openNoteModal = () => {
        if (!noteSheetTemplate) return;
        openSheet(noteSheetTemplate.innerHTML);

        const form = sheetBody.querySelector('[data-holiday-note-form]');
        const stampInput = sheetBody.querySelector('[name="stamp"]');
        const stampBtns = sheetBody.querySelectorAll('.holiday-stamp-btn');
        const statusEl = sheetBody.querySelector('[data-holiday-note-status]');
        const submitBtn = sheetBody.querySelector('[type="submit"]');

        stampBtns.forEach((b) => {
            b.addEventListener('click', () => {
                stampBtns.forEach((x) => x.classList.remove('is-selected'));
                b.classList.add('is-selected');
                if (stampInput) stampInput.value = b.dataset.stamp;
            });
        });

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!submitBtn) return;
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Sending...';
            if (statusEl) statusEl.innerHTML = '';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]')?.value || '',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data?.message || 'Could not send note. Try again.');
                }
                launchConfetti();
                openSheet(`
                    <div class="text-center py-3">
                        <div style="font-size:2.5rem">${data.note?.stamp || '🎄'}</div>
                        <h3 class="h5 fw-bold mt-2">Note delivered to Caleb!</h3>
                        <p class="small text-muted mb-3">Merry Christmas! Caleb will see your message in his private corner.</p>
                        <button type="button" class="btn btn-dark rounded-pill px-4" data-holiday-close>Back to the Corner</button>
                    </div>
                `);
            } catch (err) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Send to Caleb <i class="bi bi-send-fill ms-1"></i>';
                if (statusEl) {
                    statusEl.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-2">${err.message}</div>`;
                }
            }
        });
    };

    document.querySelectorAll('[data-open-holiday-note]').forEach((btn) => {
        btn.addEventListener('click', openNoteModal);
    });

    // ------------------------------------------------------------------
    // 8. New Year's Eve Live Countdown Pill (Africa/Lagos)
    // ------------------------------------------------------------------
    const nyeEl = document.getElementById('holiday-nye-countdown');
    const nyeBar = document.querySelector('.holiday-nye-bar');
    if (nyeEl) {
        const targetTs = new Date('2027-01-01T00:00:00+01:00').getTime();
        let celebrated = false;
        let nyeFireworksIv = null;
        const pad = (n) => String(n).padStart(2, '0');

        const launchScreenFireworks = () => {
            if (typeof launchFireworks !== 'function') return;
            for (let b = 0; b < 4; b++) {
                setTimeout(() => {
                    launchFireworks(
                        window.innerWidth * (0.15 + Math.random() * 0.7),
                        window.innerHeight * (0.15 + Math.random() * 0.55)
                    );
                }, b * 240);
            }
        };

        const updateCountdown = () => {
            const diff = targetTs - Date.now();
            if (diff <= 0) {
                if (nyeBar) {
                    nyeBar.innerHTML = '<span class="holiday-nye-digits">🎆 Happy New Year 2027! 🎆</span>';
                } else {
                    nyeEl.textContent = 'Happy New Year 2027!';
                }
                if (!celebrated) {
                    celebrated = true;
                    launchConfetti();
                    launchScreenFireworks();
                    clearInterval(nyeFireworksIv);
                    nyeFireworksIv = setInterval(launchScreenFireworks, 3200);
                }
                return;
            }
            const d = Math.floor(diff / 86400000);
            const h = Math.floor((diff % 86400000) / 3600000);
            const m = Math.floor((diff % 3600000) / 60000);
            const s = Math.floor((diff % 60000) / 1000);
            nyeEl.textContent = `${pad(d)}d : ${pad(h)}h : ${pad(m)}m : ${pad(s)}s`;
        };
        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    // Snowy burst when mobile hamburger menu is opened
    const burgerBtn = document.querySelector('[data-pubnav-toggle]');
    burgerBtn?.addEventListener('click', () => {
        if (reduceMotion) return;
        const rect = burgerBtn.getBoundingClientRect();
        for (let i = 0; i < 10; i++) {
            const flake = document.createElement('span');
            flake.className = 'holiday-burger-flake';
            flake.textContent = i % 3 === 0 ? '🎄' : '❄️';
            flake.style.left = `${rect.left + rect.width / 2}px`;
            flake.style.top = `${rect.bottom}px`;
            document.body.appendChild(flake);
            const dx = (Math.random() - 0.5) * 140;
            const dy = 40 + Math.random() * 110;
            flake.animate(
                [
                    { transform: 'translate(0,0) scale(0.6)', opacity: 1 },
                    { transform: `translate(${dx}px, ${dy}px) scale(1.1) rotate(${Math.random() * 180}deg)`, opacity: 0 },
                ],
                { duration: 750 + Math.random() * 300, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
            ).onfinish = () => flake.remove();
        }
    });

    // ------------------------------------------------------------------
    // 9. Draggable / Tappable Santa Hat on Photo Arch
    // ------------------------------------------------------------------
    const santaHat = document.querySelector('[data-holiday-santa-hat]');
    if (santaHat) {
        let dragging = false;
        let moved = false;
        let startX = 0;
        let startY = 0;
        let offsetX = 0;
        let offsetY = 0;
        let tilt = -8;

        const applyHatTransform = () => {
            santaHat.style.transform = `translate(calc(-50% + ${offsetX}px), ${offsetY}px) rotate(${tilt}deg)`;
        };

        santaHat.addEventListener('pointerdown', (e) => {
            dragging = true;
            moved = false;
            startX = e.clientX - offsetX;
            startY = e.clientY - offsetY;
            santaHat.setPointerCapture(e.pointerId);
        });

        santaHat.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            const nx = e.clientX - startX;
            const ny = e.clientY - startY;
            if (Math.abs(nx - offsetX) > 3 || Math.abs(ny - offsetY) > 3) moved = true;
            offsetX = Math.max(-90, Math.min(90, nx));
            offsetY = Math.max(-45, Math.min(120, ny));
            applyHatTransform();
        });

        santaHat.addEventListener('pointerup', () => {
            dragging = false;
            if (!moved) {
                tilt = tilt === -8 ? 10 : -8;
                applyHatTransform();
                santaHat.classList.remove('is-bounced');
                void santaHat.offsetWidth;
                santaHat.classList.add('is-bounced');
            }
        });
    }

    // ------------------------------------------------------------------
    // 10. Shake-Your-Phone to Trigger a Blizzard
    // ------------------------------------------------------------------
    const triggerBlizzard = () => {
        const now = Date.now();
        if (now < blizzardUntil + 1200) return;
        blizzardUntil = now + 3200;

        document.querySelectorAll('.holiday-snowcap').forEach((cap) => {
            cap.classList.remove('is-rolled');
        });

        const banner = document.createElement('div');
        banner.className = 'holiday-blizzard-banner';
        banner.textContent = '❄️ Blizzard incoming! Snow caps refilled!';
        document.body.appendChild(banner);
        setTimeout(() => banner.remove(), 2600);
    };

    let motionBound = false;
    const bindShakeMotion = () => {
        if (motionBound || !('DeviceMotionEvent' in window)) return;
        motionBound = true;
        let lastShake = 0;
        window.addEventListener('devicemotion', (e) => {
            const acc = e.accelerationIncludingGravity || e.acceleration;
            if (!acc) return;
            const mag = Math.abs(acc.x || 0) + Math.abs(acc.y || 0) + Math.abs(acc.z || 0);
            const now = Date.now();
            if (mag > 32 && now - lastShake > 3500) {
                lastShake = now;
                triggerBlizzard();
            }
        }, { passive: true });
    };

    if (typeof DeviceMotionEvent !== 'undefined' && typeof DeviceMotionEvent.requestPermission === 'function') {
        const askOnce = () => {
            DeviceMotionEvent.requestPermission().then((res) => {
                if (res === 'granted') bindShakeMotion();
            }).catch(() => {});
        };
        document.querySelector('.holiday-dock')?.addEventListener('click', askOnce, { once: true });
    } else {
        bindShakeMotion();
    }

    // ------------------------------------------------------------------
    // 11. "Catch the Falling Crown" 15-Second Mobile Arcade + Leaderboard
    // ------------------------------------------------------------------
    const STORAGE_HIGHSCORE = 'caleb_holiday_crown_hs_v1';
    const dockEl = document.querySelector('.holiday-dock');
    const scoresUrl = dockEl?.dataset.scoresUrl;
    const scoresStoreUrl = dockEl?.dataset.scoresStore;

    const renderLeaderboardHtml = (scores = [], total = 0) => {
        if (!scores.length) return '<p class="small text-muted mb-0 text-center">No scores yet. Be the first!</p>';
        return `
            <div class="small fw-semibold mb-1 text-center">${total} ${total === 1 ? 'player has' : 'players have'} played</div>
            <div class="holiday-lb-list">
                ${scores.map((s, idx) => `
                    <div class="holiday-lb-row">
                        <span><strong>#${idx + 1}</strong> ${s.username.replace(/[<>&"]/g, '')}</span>
                        <span class="badge rounded-pill text-bg-dark">${s.score}</span>
                    </div>
                `).join('')}
            </div>
        `;
    };

    function startCrownArcade() {
        let highScore = 0;
        try { highScore = Number(localStorage.getItem(STORAGE_HIGHSCORE) || 0); } catch (_) {}

        const overlay = document.createElement('div');
        overlay.className = 'holiday-arcade-overlay';
        overlay.innerHTML = `
            <div class="holiday-arcade-hud">
                <div class="fw-bold">👑 <span data-arcade-score>0</span> <span class="badge rounded-pill text-bg-danger ms-1 d-none" data-arcade-combo>x2</span></div>
                <div class="badge rounded-pill text-bg-warning text-dark fs-6 px-3"><span data-arcade-time>15</span>s</div>
                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-arcade-exit>Exit</button>
            </div>
            <div class="holiday-arcade-stage" data-arcade-stage></div>
        `;
        document.body.appendChild(overlay);

        const scoreEl = overlay.querySelector('[data-arcade-score]');
        const comboEl = overlay.querySelector('[data-arcade-combo]');
        const timeEl = overlay.querySelector('[data-arcade-time]');
        const stage = overlay.querySelector('[data-arcade-stage]');
        let score = 0;
        let streak = 0;
        let timeLeft = 15;
        let running = false;
        let spawnTimer = null;
        let clockTimer = null;

        const cleanup = () => {
            running = false;
            clearInterval(spawnTimer);
            clearInterval(clockTimer);
            overlay.remove();
        };

        overlay.querySelector('[data-arcade-exit]').addEventListener('click', cleanup);

        const ITEMS = [
            { icon: '👑', pts: 10, cls: 'is-crown' },
            { icon: '👑', pts: 10, cls: 'is-crown' },
            { icon: '⭐', pts: 25, cls: 'is-star' },
            { icon: '❄️', pts: 5, cls: '' },
            { icon: '💣', pts: -15, cls: 'is-bomb' },
        ];

        const spawnItem = () => {
            if (!running || !stage) return;
            const pick = ITEMS[Math.floor(Math.random() * ITEMS.length)];
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `holiday-arcade-item ${pick.cls}`;
            btn.textContent = pick.icon;
            btn.style.left = `${8 + Math.random() * (window.innerWidth - 72)}px`;
            stage.appendChild(btn);

            const dur = 1650 + Math.random() * 1000;
            const anim = btn.animate(
                [
                    { transform: 'translateY(0) rotate(0deg)' },
                    { transform: `translateY(${window.innerHeight + 60}px) rotate(${Math.random() > 0.5 ? 28 : -28}deg)` },
                ],
                { duration: dur, easing: 'linear' }
            );

            btn.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                if (!running) return;
                if (pick.pts > 0) {
                    streak += 1;
                    const mult = streak >= 6 ? 3 : streak >= 3 ? 2 : 1;
                    const gained = pick.pts * mult;
                    score += gained;
                    playBell(660 + Math.min(streak, 8) * 65, 0.16, 0.06);
                    showToastChip(e.clientX, e.clientY, mult > 1 ? `+${gained} (x${mult}!)` : `+${gained}`);
                    if (comboEl) {
                        comboEl.textContent = `x${mult}`;
                        comboEl.classList.toggle('d-none', mult <= 1);
                    }
                } else {
                    streak = 0;
                    score = Math.max(0, score + pick.pts);
                    playTone(130, 0.2, 'sawtooth', 0.06);
                    overlay.classList.remove('is-bomb-hit');
                    void overlay.offsetWidth;
                    overlay.classList.add('is-bomb-hit');
                    if (comboEl) comboEl.classList.add('d-none');
                    showToastChip(e.clientX, e.clientY, `${pick.pts} 💥`);
                }
                if (scoreEl) scoreEl.textContent = String(score);
                btn.remove();
            }, { once: true });

            anim.onfinish = () => btn.remove();
        };

        const beginRound = () => {
            running = true;
            score = 0;
            streak = 0;
            timeLeft = 15;
            if (scoreEl) scoreEl.textContent = '0';
            if (timeEl) timeEl.textContent = '15';
            if (comboEl) comboEl.classList.add('d-none');
            stage.innerHTML = '';

            spawnTimer = setInterval(spawnItem, 360);
            spawnItem();

            clockTimer = setInterval(() => {
                timeLeft -= 1;
                if (timeEl) timeEl.textContent = String(Math.max(0, timeLeft));
                if (timeLeft <= 0) {
                    running = false;
                    clearInterval(spawnTimer);
                    clearInterval(clockTimer);

                    const isNewBest = score > highScore;
                    if (isNewBest) {
                        highScore = score;
                        try { localStorage.setItem(STORAGE_HIGHSCORE, String(highScore)); } catch (_) {}
                        launchConfetti();
                    }

                    const res = document.createElement('div');
                    res.className = 'holiday-arcade-result';
                    res.innerHTML = `
                        <div class="holiday-arcade-card">
                            <div style="font-size:2.2rem">${isNewBest ? '🏆' : '👑'}</div>
                            <h3 class="h5 fw-bold mt-1 mb-1">${isNewBest ? 'New Personal Best!' : "Time's Up!"}</h3>
                            <p class="mb-2 fs-4 fw-bold text-danger">${score} pts <span class="small text-muted fw-normal">(Best: ${highScore})</span></p>
                            <form class="d-flex gap-2 mb-2" data-arcade-save>
                                <input type="text" maxlength="30" required class="form-control form-control-sm" placeholder="Username for leaderboard">
                                <button type="submit" class="btn btn-sm btn-warning fw-bold px-3">Save</button>
                            </form>
                            <div data-arcade-lb class="mb-3"><p class="small text-muted mb-0">Loading leaderboard...</p></div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-dark flex-fill rounded-pill" data-arcade-replay>Play Again</button>
                                <button type="button" class="btn btn-outline-dark flex-fill rounded-pill" data-arcade-close>Done</button>
                            </div>
                        </div>
                    `;
                    stage.appendChild(res);

                    const lbEl = res.querySelector('[data-arcade-lb]');
                    if (scoresUrl && lbEl) {
                        fetch(scoresUrl, { headers: { Accept: 'application/json' } })
                            .then((r) => r.json())
                            .then((d) => { lbEl.innerHTML = renderLeaderboardHtml(d.scores || [], d.total_players || 0); })
                            .catch(() => { lbEl.innerHTML = ''; });
                    }

                    const saveForm = res.querySelector('[data-arcade-save]');
                    saveForm?.addEventListener('submit', async (ev) => {
                        ev.preventDefault();
                        const uname = saveForm.querySelector('input')?.value?.trim();
                        const sBtn = saveForm.querySelector('button');
                        if (!uname || !scoresStoreUrl) return;
                        if (sBtn) sBtn.disabled = true;
                        try {
                            const csrf = document.querySelector('#holiday-note-template')?.content.querySelector('[name="_token"]')?.value || '';
                            const resp = await fetch(scoresStoreUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                body: JSON.stringify({ username: uname, score }),
                            });
                            const data = await resp.json();
                            if (resp.ok && data.ok && lbEl) {
                                lbEl.innerHTML = renderLeaderboardHtml(data.scores || [], data.total_players || 0);
                                saveForm.innerHTML = '<div class="alert alert-success py-1 px-2 small w-100 mb-0">Score saved to leaderboard!</div>';
                            }
                        } catch (_) {
                            if (sBtn) sBtn.disabled = false;
                        }
                    });

                    res.querySelector('[data-arcade-close]').addEventListener('click', cleanup);
                    res.querySelector('[data-arcade-replay]').addEventListener('click', beginRound);
                }
            }, 1000);
        };

        // Start screen with live leaderboard
        const startScreen = document.createElement('div');
        startScreen.className = 'holiday-arcade-result';
        startScreen.innerHTML = `
            <div class="holiday-arcade-card">
                <div style="font-size:2.3rem">👑</div>
                <h3 class="h5 fw-bold mt-1 mb-1">15s Crown Game</h3>
                <p class="small text-muted mb-2">Tap 👑 (+10) &amp; ⭐ (+25). Avoid 💣 (-15)!</p>
                <div data-arcade-start-lb class="mb-3"><p class="small text-muted mb-0">Loading leaderboard...</p></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-dark flex-fill rounded-pill fw-bold" data-arcade-start>Start Game 👑</button>
                    <button type="button" class="btn btn-outline-dark rounded-pill px-3" data-arcade-exit-btn>Exit</button>
                </div>
            </div>
        `;
        stage.appendChild(startScreen);
        const startLb = startScreen.querySelector('[data-arcade-start-lb]');
        if (scoresUrl && startLb) {
            fetch(scoresUrl, { headers: { Accept: 'application/json' } })
                .then((r) => r.json())
                .then((d) => { startLb.innerHTML = renderLeaderboardHtml(d.scores || [], d.total_players || 0); })
                .catch(() => { startLb.innerHTML = ''; });
        }
        startScreen.querySelector('[data-arcade-start]')?.addEventListener('click', beginRound);
        startScreen.querySelector('[data-arcade-exit-btn]')?.addEventListener('click', cleanup);
    }

    // ------------------------------------------------------------------
    // 13. Tilt-Your-Phone 3D Snowglobe (Gyroscope Parallax)
    // ------------------------------------------------------------------
    const bindGyro = () => {
        if (!('DeviceOrientationEvent' in window)) return;
        window.addEventListener('deviceorientation', (e) => {
            if (e.gamma == null) return;
            const g = Math.max(-35, Math.min(35, e.gamma));
            const b = Math.max(-25, Math.min(25, (e.beta || 35) - 35));
            gyroWind = g * 0.14;
            document.querySelectorAll('.rcard').forEach((card) => {
                card.style.transform = `perspective(500px) rotateY(${g * 0.35}deg) rotateX(${-b * 0.25}deg)`;
            });
        }, { passive: true });
    };
    if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
        document.querySelector('.holiday-dock')?.addEventListener('click', () => {
            DeviceOrientationEvent.requestPermission().then((r) => { if (r === 'granted') bindGyro(); }).catch(() => {});
        }, { once: true });
    } else {
        bindGyro();
    }

    // ------------------------------------------------------------------
    // 14. Santa's Sleigh Flyby (automatically every 5s, random directions)
    // ------------------------------------------------------------------
    const sleighEl = document.getElementById('holiday-sleigh');
    const flySleigh = () => {
        if (!sleighEl || reduceMotion) return;
        const w = window.innerWidth;
        const h = window.innerHeight;
        const mode = Math.floor(Math.random() * 4);
        let keyframes;
        if (mode === 0) {
            // Left -> Right
            sleighEl.style.top = `${10 + Math.random() * 45}%`;
            sleighEl.style.left = '-220px';
            keyframes = [
                { transform: 'translate(0, 15px) scaleX(-1) rotate(5deg)', opacity: 0.95 },
                { transform: `translate(${w * 0.55}px, -30px) scaleX(-1) rotate(-4deg)`, opacity: 1, offset: 0.5 },
                { transform: `translate(${w + 280}px, 10px) scaleX(-1) rotate(5deg)`, opacity: 0 },
            ];
        } else if (mode === 1) {
            // Right -> Left
            sleighEl.style.top = `${12 + Math.random() * 50}%`;
            sleighEl.style.left = `${w + 60}px`;
            keyframes = [
                { transform: 'translate(0, 10px) rotate(-5deg)', opacity: 0.95 },
                { transform: `translate(-${w * 0.55}px, -30px) rotate(4deg)`, opacity: 1, offset: 0.5 },
                { transform: `translate(-${w + 340}px, 15px) rotate(-5deg)`, opacity: 0 },
            ];
        } else if (mode === 2) {
            // Top-Left -> Bottom-Right diagonal
            sleighEl.style.top = '0px';
            sleighEl.style.left = '-180px';
            keyframes = [
                { transform: `translate(0, ${h * 0.08}px) scaleX(-1) rotate(-14deg)`, opacity: 0.95 },
                { transform: `translate(${w + 260}px, ${h * 0.72}px) scaleX(-1) rotate(-10deg)`, opacity: 0 },
            ];
        } else {
            // Bottom-Right -> Top-Left diagonal
            sleighEl.style.top = '0px';
            sleighEl.style.left = `${w + 60}px`;
            keyframes = [
                { transform: `translate(0, ${h * 0.72}px) rotate(14deg)`, opacity: 0.95 },
                { transform: `translate(-${w + 320}px, ${h * 0.08}px) rotate(10deg)`, opacity: 0 },
            ];
        }
        sleighEl.style.opacity = '1';
        sleighEl.animate(keyframes, { duration: 3100, easing: 'ease-in-out' }).onfinish = () => {
            sleighEl.style.opacity = '0';
        };
    };
    setTimeout(flySleigh, 1800);
    setInterval(flySleigh, 5000);

    // ------------------------------------------------------------------
    // 15. Hanging Tap-to-Snap Icicles
    // ------------------------------------------------------------------
    const icicleWrap = document.getElementById('holiday-icicles');
    if (icicleWrap) {
        const icicleCount = isMobile ? 12 : 22;
        for (let i = 0; i < icicleCount; i++) {
            const ic = document.createElement('button');
            ic.type = 'button';
            ic.className = 'holiday-icicle';
            ic.setAttribute('aria-label', 'Snap icicle');
            ic.style.setProperty('--icicle-h', `${16 + (i % 4) * 7}px`);
            ic.addEventListener('click', () => {
                if (ic.classList.contains('is-snapped')) return;
                sfxSnap();
                const rect = ic.getBoundingClientRect();
                ic.classList.add('is-snapped');
                for (let s = 0; s < 4; s++) {
                    const shard = document.createElement('div');
                    shard.className = 'holiday-ice-shard';
                    shard.style.left = `${rect.left + rect.width / 2}px`;
                    shard.style.top = `${rect.bottom}px`;
                    document.body.appendChild(shard);
                    const dx = (Math.random() - 0.5) * 80;
                    const dy = 90 + Math.random() * 140;
                    shard.animate(
                        [
                            { transform: 'translate(0,0) rotate(0deg)', opacity: 1 },
                            { transform: `translate(${dx}px, ${dy}px) rotate(${Math.random() * 360}deg)`, opacity: 0 },
                        ],
                        { duration: 650, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
                    ).onfinish = () => shard.remove();
                }
                setTimeout(() => ic.classList.remove('is-snapped'), 6000);
            });
            icicleWrap.appendChild(ic);
        }
    }

    // ------------------------------------------------------------------
    // 16. Shared Interactive Christmas Tree Decorator
    // ------------------------------------------------------------------
    const treeStage = document.getElementById('holiday-tree-stage');
    const treeOrnamentsEl = document.getElementById('holiday-tree-ornaments');
    const treeStatusEl = document.getElementById('holiday-tree-status');
    const treeStar = document.getElementById('holiday-tree-star');
    let selectedOrnament = '🔴';

    document.querySelectorAll('#holiday-ornament-picker [data-ornament]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#holiday-ornament-picker [data-ornament]').forEach((b) => b.classList.remove('is-selected'));
            btn.classList.add('is-selected');
            selectedOrnament = btn.dataset.ornament;
        });
    });

    const renderOrnament = (orn) => {
        if (!treeOrnamentsEl) return;
        const el = document.createElement('span');
        el.className = 'holiday-ornament-item';
        el.style.left = `${orn.x}%`;
        el.style.top = `${orn.y}%`;
        el.textContent = orn.icon;
        treeOrnamentsEl.appendChild(el);
    };

    const STORAGE_TREE_COUNT = 'caleb_holiday_tree_count_v2';
    try { localStorage.removeItem('caleb_holiday_tree_count_v1'); } catch (_) {}
    let myTreeCount = 0;
    try { myTreeCount = Number(localStorage.getItem(STORAGE_TREE_COUNT) || 0); } catch (_) {}

    const syncTreeStatus = (customMsg = '') => {
        if (!treeStatusEl) return;
        if (customMsg) {
            treeStatusEl.textContent = customMsg;
            return;
        }
        treeStatusEl.textContent = myTreeCount >= 5
            ? "🎄 5/5 ornaments placed — sorry, you can't decorate more than 5!"
            : `🎄 ${myTreeCount}/5 ornaments placed — tap the tree!`;
    };

    if (treeStage) {
        syncTreeStatus();
        const listUrl = treeStage.dataset.ornamentsUrl;
        const storeUrl = treeStage.dataset.ornamentsStore;
        if (listUrl) {
            fetch(listUrl, { headers: { Accept: 'application/json' } })
                .then((r) => r.json())
                .then((data) => {
                    (data.ornaments || []).forEach(renderOrnament);
                })
                .catch(() => {});
        }

        treeStar?.addEventListener('click', (e) => {
            e.stopPropagation();
            sfxGift();
            treeStage.classList.toggle('is-lit');
            launchConfetti();
        });

        treeStage.addEventListener('click', async (e) => {
            if (e.target.closest('#holiday-tree-star')) return;
            if (myTreeCount >= 5) {
                playTone(180, 0.14, 'triangle', 0.06);
                syncTreeStatus("Sorry, you can't decorate more than 5 ornaments on the tree! 🎄");
                showToastChip(e.clientX, e.clientY, 'Max 5 ornaments per person!');
                return;
            }
            const rect = treeStage.getBoundingClientRect();
            const x = Math.max(15, Math.min(85, ((e.clientX - rect.left) / rect.width) * 100));
            const y = Math.max(18, Math.min(84, ((e.clientY - rect.top) / rect.height) * 100));

            myTreeCount += 1;
            try { localStorage.setItem(STORAGE_TREE_COUNT, String(myTreeCount)); } catch (_) {}
            sfxPop();
            renderOrnament({ icon: selectedOrnament, x, y });
            syncTreeStatus();

            if (storeUrl) {
                try {
                    const csrf = document.querySelector('#holiday-note-template')?.content.querySelector('[name="_token"]')?.value || '';
                    await fetch(storeUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ icon: selectedOrnament, x, y }),
                    });
                } catch (_) {}
            }
        });
    }

    // ------------------------------------------------------------------
    // 17. Holiday Toybox, Naughty/Nice Scanner & Build-a-Snowman
    // ------------------------------------------------------------------
    const toyboxBtn = document.getElementById('holiday-btn-toybox');
    const toyboxTpl = document.getElementById('holiday-toybox-template');
    const scannerTpl = document.getElementById('holiday-scanner-template');
    const snowmanTpl = document.getElementById('holiday-snowman-template');

    const VERDICTS = [
        { tag: 'NICE · 94%', msg: 'Certified good vibes. Probably owes Caleb shawarma though.', cls: 'alert-success' },
        { tag: 'NAUGHTY · 68%', msg: 'Uses light mode at 3 AM and never shares snacks.', cls: 'alert-danger' },
        { tag: 'NICE · 88%', msg: 'Honorary VIP! Santa approved your Clash Royale deck.', cls: 'alert-success' },
        { tag: 'CHAOTIC NICE · 79%', msg: 'Reads all the fun facts and still tries to click Login.', cls: 'alert-warning' },
    ];

    const openScanner = () => {
        if (!scannerTpl) return;
        openSheet(scannerTpl.innerHTML);
        const pad = sheetBody.querySelector('#holiday-scan-pad');
        const label = sheetBody.querySelector('#holiday-scan-label');
        const resEl = sheetBody.querySelector('#holiday-scan-result');
        const stageEl = sheetBody.querySelector('#holiday-scan-stage');
        let timer = null;

        const finishScan = () => {
            pad?.classList.remove('is-scanning');
            navigator.vibrate?.(50);
            sfxGift();
            launchConfetti();
            const rawName = sheetBody.querySelector('#holiday-scan-name')?.value?.trim() || 'Mystery Friend';
            let hash = 0;
            for (let i = 0; i < rawName.length; i++) hash = (hash * 31 + rawName.charCodeAt(i)) | 0;
            const v = VERDICTS[Math.abs(hash) % VERDICTS.length];
            if (stageEl) stageEl.style.display = 'none';
            if (resEl) {
                resEl.innerHTML = `
                    <div class="alert ${v.cls} text-center mb-3">
                        <div class="fw-bold fs-5">${v.tag}</div>
                        <div class="small fw-semibold mt-1">${rawName}</div>
                        <p class="small mb-0 mt-1">${v.msg}</p>
                    </div>
                    <button type="button" class="btn btn-dark w-100 rounded-pill" data-holiday-close>Screenshot &amp; Done</button>
                `;
            }
        };

        pad?.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            const nameInput = sheetBody.querySelector('#holiday-scan-name');
            if (!nameInput?.value?.trim()) {
                nameInput?.classList.add('is-invalid');
                nameInput?.focus();
                if (resEl) resEl.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-2">Put your name first before scanning!</div>';
                playTone(180, 0.14, 'triangle', 0.06);
                return;
            }
            nameInput.classList.remove('is-invalid');
            if (resEl) resEl.innerHTML = '';
            pad.classList.add('is-scanning');
            if (label) label.textContent = 'SCANNING...';
            playTone(440, 0.25, 'sine', 0.06);
            timer = setTimeout(finishScan, 1400);
        });
        const cancel = () => {
            clearTimeout(timer);
            pad?.classList.remove('is-scanning');
            if (label) label.textContent = 'HOLD THUMB';
        };
        pad?.addEventListener('pointerup', cancel);
        pad?.addEventListener('pointercancel', cancel);
    };

    const STORAGE_SNOWMAN = 'caleb_holiday_snowman_v1';

    const mountSnowman = (cfg) => {
        const stage = document.getElementById('holiday-snowman-stage');
        if (!stage) return;
        let x = typeof cfg.x === 'number' ? Math.min(Math.max(8, cfg.x), window.innerWidth - 92) : window.innerWidth - 96;
        let y = typeof cfg.y === 'number' ? Math.min(Math.max(60, cfg.y), window.innerHeight - 180) : window.innerHeight - 210;

        stage.innerHTML = `
            <div class="holiday-snowman-widget is-idle" style="left:${x}px;top:${y}px" title="Drag me anywhere, or throw off-screen to dismiss!">
                <div style="font-size:1.6rem;line-height:1">${cfg.hat}</div>
                <div style="width:44px;height:44px;margin:-4px auto 0;border-radius:50%;background:#fff;border:2px solid #17150f;display:grid;place-items:center;font-size:1.3rem">${cfg.eyes}</div>
                <div style="width:38px;height:10px;margin:-3px auto;border-radius:6px;background:${cfg.scarf};border:2px solid #17150f"></div>
                <div style="width:58px;height:54px;margin:0 auto;border-radius:50%;background:#fff;border:2px solid #17150f;display:grid;place-items:center;font-size:0.75rem;font-weight:800;color:#17150f">• •</div>
            </div>
        `;
        const widget = stage.querySelector('.holiday-snowman-widget');
        if (!widget) return;

        let dragging = false;
        let sx = 0;
        let sy = 0;
        let vx = 0;
        let vy = 0;
        let lastX = 0;
        let lastY = 0;

        widget.addEventListener('pointerdown', (e) => {
            dragging = true;
            widget.classList.remove('is-idle');
            sx = e.clientX - x;
            sy = e.clientY - y;
            lastX = e.clientX;
            lastY = e.clientY;
            vx = 0;
            vy = 0;
            widget.setPointerCapture(e.pointerId);
        });

        widget.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            vx = e.clientX - lastX;
            vy = e.clientY - lastY;
            lastX = e.clientX;
            lastY = e.clientY;
            x = e.clientX - sx;
            y = e.clientY - sy;
            widget.style.left = `${x}px`;
            widget.style.top = `${y}px`;
        });

        widget.addEventListener('pointerup', () => {
            if (!dragging) return;
            dragging = false;
            const speed = Math.hypot(vx, vy);
            const outOfBounds = x < -25 || x > window.innerWidth - 45 || y < -25 || y > window.innerHeight - 60;
            if (speed > 20 || outOfBounds) {
                try { localStorage.removeItem(STORAGE_SNOWMAN); } catch (_) {}
                sfxSnow();
                widget.animate(
                    [
                        { transform: 'translate(0, 0) rotate(0deg) scale(1)', opacity: 1 },
                        { transform: `translate(${vx * 14}px, ${vy * 14}px) rotate(${vx > 0 ? 360 : -360}deg) scale(0.3)`, opacity: 0 },
                    ],
                    { duration: 420, easing: 'ease-out' }
                ).onfinish = () => { stage.innerHTML = ''; };
                showToastChip(window.innerWidth / 2, window.innerHeight - 90, 'Snowman yeeted! ⛄💨');
            } else {
                widget.classList.add('is-idle');
                try { localStorage.setItem(STORAGE_SNOWMAN, JSON.stringify({ ...cfg, x, y })); } catch (_) {}
            }
        });
    };

    try {
        const savedSm = JSON.parse(localStorage.getItem(STORAGE_SNOWMAN) || 'null');
        if (savedSm && savedSm.hat) mountSnowman(savedSm);
    } catch (_) {}

    const openSnowmanMaker = () => {
        if (!snowmanTpl) return;
        openSheet(snowmanTpl.innerHTML);
        const cfg = { hat: '🎅', eyes: '😎', scarf: '#ff5b3a' };
        sheetBody.querySelectorAll('[data-sm-group]').forEach((grp) => {
            const key = grp.dataset.smGroup;
            grp.querySelectorAll('button').forEach((b) => {
                b.addEventListener('click', () => {
                    grp.querySelectorAll('button').forEach((x) => x.classList.remove('is-selected'));
                    b.classList.add('is-selected');
                    cfg[key] = b.dataset.val;
                });
            });
        });

        sheetBody.querySelector('#holiday-sm-drop')?.addEventListener('click', () => {
            try { localStorage.setItem(STORAGE_SNOWMAN, JSON.stringify(cfg)); } catch (_) {}
            mountSnowman(cfg);
            sfxPop();
            closeSheet();
            showToastChip(window.innerWidth / 2, window.innerHeight - 90, 'Drag snowman anywhere — throw hard to dismiss!');
        });
    };

    toyboxBtn?.addEventListener('click', () => {
        if (!toyboxTpl) return;
        openSheet(toyboxTpl.innerHTML);
        const gs = sheetBody.querySelector('[data-toy-gift-status]');
        if (gs) gs.textContent = `${foundGifts.size}/5 found`;

        sheetBody.querySelectorAll('[data-toy]').forEach((tile) => {
            tile.addEventListener('click', () => {
                const toy = tile.dataset.toy;
                closeSheet();
                if (toy === 'arcade') startCrownArcade();
                else if (toy === 'scanner') openScanner();
                else if (toy === 'snowman') openSnowmanMaker();
                else if (toy === 'gifts') giftDockBtn?.click();
                else if (toy === 'quiz') openCalebQuiz();
                else if (toy === 'blizzard') triggerBlizzard();
                else if (toy === 'roulette') openRoulette();
                else if (toy === 'elf') openElfGenerator();
                else if (toy === 'freeze') castFreezeSpell();
                else if (toy === 'polaroid') openPolaroidMaker();
            });
        });
    });

    // ------------------------------------------------------------------
    // 18. Fireworks on NYE Countdown Tap
    // ------------------------------------------------------------------
    const launchFireworks = (cx, cy) => {
        if (reduceMotion) return;
        const colors = ['#ff5b3a', '#ffd65a', '#3e63dd', '#1f8a63', '#ffffff', '#ff8fa3'];
        playBell(880, 0.25, 0.06);
        for (let i = 0; i < 24; i++) {
            const p = document.createElement('div');
            p.className = 'holiday-firework';
            p.style.background = colors[i % colors.length];
            p.style.left = `${cx}px`;
            p.style.top = `${cy}px`;
            document.body.appendChild(p);
            const ang = (Math.PI * 2 * i) / 24;
            const dist = 60 + Math.random() * 110;
            p.animate(
                [
                    { transform: 'translate(0,0) scale(1.2)', opacity: 1 },
                    { transform: `translate(${Math.cos(ang) * dist}px, ${Math.sin(ang) * dist + 35}px) scale(0.2)`, opacity: 0 },
                ],
                { duration: 750 + Math.random() * 250, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
            ).onfinish = () => p.remove();
        }
    };

    document.querySelector('.holiday-nye-bar')?.addEventListener('click', (e) => {
        launchFireworks(e.clientX, e.clientY);
        showToastChip(e.clientX, e.clientY + 35, '🎆 Happy Early 2027!');
    });

    // ------------------------------------------------------------------
    // 19. Reindeer Stampede (Tap Caleb's Corner logo 5x fast)
    // ------------------------------------------------------------------
    let logoTaps = 0;
    let logoTapTimer = null;
    document.querySelector('.co-brand')?.addEventListener('click', (e) => {
        logoTaps += 1;
        clearTimeout(logoTapTimer);
        logoTapTimer = setTimeout(() => { logoTaps = 0; }, 1200);
        if (logoTaps >= 5) {
            e.preventDefault();
            logoTaps = 0;
            sfxGift();
            showToastChip(window.innerWidth / 2, 110, '🦌 REINDEER STAMPEDE!');
            for (let i = 0; i < 6; i++) {
                const rd = document.createElement('div');
                rd.className = 'holiday-reindeer';
                rd.textContent = '🦌💨';
                rd.style.top = `${15 + i * 12}%`;
                rd.style.left = `${window.innerWidth + 40}px`;
                document.body.appendChild(rd);
                rd.animate(
                    [
                        { transform: 'translateX(0)' },
                        { transform: `translateX(-${window.innerWidth + 240}px)` },
                    ],
                    { duration: 1800 + i * 180, delay: i * 110, easing: 'linear' }
                ).onfinish = () => rd.remove();
            }
        }
    });

    // ------------------------------------------------------------------
    // 20. Clash Royale "Freeze Spell"
    // ------------------------------------------------------------------
    const freezeOverlay = document.getElementById('holiday-freeze-overlay');
    function castFreezeSpell() {
        if (!freezeOverlay) return;
        playTone(1318, 0.25, 'sine', 0.07);
        freezeOverlay.classList.add('is-frozen');
        showToastChip(window.innerWidth / 2, window.innerHeight / 2, '❄️ FREEZE SPELL! (2s)');
        setTimeout(() => {
            freezeOverlay.classList.remove('is-frozen');
            sfxSnap();
        }, 2100);
    }
    document.querySelectorAll('[data-cast-freeze]').forEach((b) => b.addEventListener('click', castFreezeSpell));

    // ------------------------------------------------------------------
    // 21. Shared 2027 Wish Wall & Milk/Cookies Counter
    // ------------------------------------------------------------------
    const cozyWall = document.getElementById('holiday-cozy-wall');
    const candlesGrid = document.getElementById('holiday-candles-grid');
    const wishCountEl = document.getElementById('holiday-wish-count');
    const cookieCountEl = document.getElementById('holiday-cookie-count');
    const cookieBtn = document.getElementById('holiday-cookie-btn');
    const wishForm = document.getElementById('holiday-wish-form');

    let totalWishCount = null;

    const updateWishCount = () => {
        if (!wishCountEl || !candlesGrid) return;
        const n = totalWishCount !== null ? totalWishCount : candlesGrid.children.length;
        wishCountEl.textContent = `${n} ${n === 1 ? 'wish' : 'wishes'}`;
    };

    const appendCandle = (w) => {
        if (!candlesGrid) return;
        const pill = document.createElement('span');
        pill.className = 'holiday-candle-pill';
        const safeName = (w.name || 'Friend').replace(/[<>&"]/g, '');
        const safeWish = (w.wish || '').replace(/[<>&"]/g, '');
        pill.innerHTML = `<span class="holiday-candle-flame">🕯️</span><strong>${safeName}:</strong> <span>${safeWish}</span>`;
        candlesGrid.prepend(pill);
        updateWishCount();
    };

    if (cozyWall) {
        const funUrl = cozyWall.dataset.funUrl;
        const wishUrl = cozyWall.dataset.wishUrl;
        const cookieUrl = cozyWall.dataset.cookieUrl;
        const csrf = document.querySelector('#holiday-note-template')?.content.querySelector('[name="_token"]')?.value || '';

        if (funUrl) {
            fetch(funUrl, { headers: { Accept: 'application/json' } })
                .then((r) => r.json())
                .then((d) => {
                    if (cookieCountEl) cookieCountEl.textContent = String(d.cookies ?? 0);
                    totalWishCount = typeof d.wishes_count === 'number'
                        ? d.wishes_count
                        : (d.wishes || []).length;
                    (d.wishes || []).slice().reverse().forEach(appendCandle);
                    updateWishCount();
                })
                .catch(() => {});
        }

        cookieBtn?.addEventListener('click', async (e) => {
            sfxPop();
            if (cookieCountEl) cookieCountEl.textContent = String((Number(cookieCountEl.textContent) || 0) + 1);
            showToastChip(e.clientX, e.clientY, '🍪 Cookie left for Santa!');
            if (cookieUrl) {
                try {
                    const r = await fetch(cookieUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    });
                    const d = await r.json();
                    if (d.ok && cookieCountEl) cookieCountEl.textContent = String(d.cookies);
                } catch (_) {}
            }
        });

        wishForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('holiday-wish-name')?.value?.trim() || '';
            const wish = document.getElementById('holiday-wish-text')?.value?.trim() || '';
            if (!wish) return;
            sfxGift();
            if (totalWishCount !== null) totalWishCount += 1;
            appendCandle({ name: name || 'Friend', wish });
            document.getElementById('holiday-wish-text').value = '';
            if (wishUrl) {
                try {
                    await fetch(wishUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ name, wish }),
                    });
                } catch (_) {}
            }
        });
    }

    // ------------------------------------------------------------------
    // 22. Secret Santa Roulette, Elf Name, Fireplace & Holiday Card PNG
    // ------------------------------------------------------------------
    function openRoulette() {
        const PRIZES = ['👑 VIP Crown', '🥙 Virtual Shawarma', '⚔️ 1v1 Caleb in CR', '📣 Free Shoutout', '🪨 Santa Coal', '🎁 Bonus Luck 2027'];
        openSheet(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 fw-bold mb-0">🎰 Secret Santa Roulette</h3>
                <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
            </div>
            <div class="p-4 my-3 rounded-4 border border-2 border-dark text-center bg-white">
                <div id="holiday-roulette-slot" class="fs-4 fw-bold">🎁 Ready to spin!</div>
            </div>
            <button type="button" id="holiday-roulette-spin" class="btn btn-dark w-100 rounded-pill py-2 fw-bold">Spin the Wheel 🎰</button>
        `);
        const slot = sheetBody.querySelector('#holiday-roulette-slot');
        const spinBtn = sheetBody.querySelector('#holiday-roulette-spin');
        spinBtn?.addEventListener('click', () => {
            spinBtn.disabled = true;
            let ticks = 0;
            const iv = setInterval(() => {
                ticks += 1;
                if (slot) slot.textContent = PRIZES[ticks % PRIZES.length];
                playTone(400 + ticks * 25, 0.05, 'triangle', 0.04);
                if (ticks >= 16) {
                    clearInterval(iv);
                    const win = PRIZES[Math.floor(Math.random() * PRIZES.length)];
                    if (slot) slot.textContent = win;
                    sfxGift();
                    launchConfetti();
                    spinBtn.disabled = false;
                    spinBtn.textContent = 'Spin Again 🎰';
                }
            }, 85);
        });
    }

    function openElfGenerator() {
        const ADJ = ['Jollof-Powered', 'Sparkly', 'Hyper', 'Midnight', 'Clash-Master', 'Cocoa-Fueled', 'Pixel-Pushing', 'Turbo', 'Golden', 'Frosty', 'No-Sleep', 'Legendary'];
        const NOUN = ['Tinker Elf', 'Code Wizard', 'Snow Slinger', 'Gift Ninja', 'Cookie Bandit', 'Star Polisher'];
        openSheet(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 fw-bold mb-0">🧝 Your Christmas Elf Name</h3>
                <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
            </div>
            <input type="text" id="holiday-elf-name" maxlength="30" class="form-control mb-2" placeholder="Your first name">
            <select id="holiday-elf-month" class="form-select mb-3">
                ${['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'].map((m, i) => `<option value="${i}">${m}</option>`).join('')}
            </select>
            <div id="holiday-elf-out" class="mb-3"></div>
            <button type="button" id="holiday-elf-go" class="btn btn-dark w-100 rounded-pill py-2 fw-bold">Reveal My Elf Title 🧝</button>
        `);
        sheetBody.querySelector('#holiday-elf-go')?.addEventListener('click', () => {
            const n = sheetBody.querySelector('#holiday-elf-name')?.value?.trim() || 'Friend';
            const m = Number(sheetBody.querySelector('#holiday-elf-month')?.value || 0);
            const title = `${ADJ[m % ADJ.length]} ${NOUN[n.length % NOUN.length]}`;
            sfxGift();
            sheetBody.querySelector('#holiday-elf-out').innerHTML = `
                <div class="alert alert-success text-center mb-0">
                    <div class="small text-muted">${n}'s official elf name:</div>
                    <div class="fs-5 fw-bold">${title}</div>
                </div>
            `;
        });
    }

    function openPolaroidMaker() {
        openSheet(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 fw-bold mb-0">📸 Holiday Card Maker</h3>
                <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
            </div>
            <p class="small text-muted mb-2">Create a festive Caleb's Corner card to share on WhatsApp Status!</p>
            <input type="text" id="holiday-card-msg" maxlength="55" class="form-control mb-3" value="Merry Christmas from Caleb's Corner!">
            <button type="button" id="holiday-card-dl" class="btn btn-dark w-100 rounded-pill py-2 fw-bold">Download Card PNG 📸</button>
        `);
        sheetBody.querySelector('#holiday-card-dl')?.addEventListener('click', () => {
            const msg = sheetBody.querySelector('#holiday-card-msg')?.value?.trim() || "Merry Christmas from Caleb's Corner!";
            const c = document.createElement('canvas');
            c.width = 720;
            c.height = 900;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#0d1526';
            ctx.fillRect(0, 0, 720, 900);
            ctx.fillStyle = '#fbf8f2';
            ctx.fillRect(50, 60, 620, 760);
            ctx.strokeStyle = '#17150f';
            ctx.lineWidth = 8;
            ctx.strokeRect(50, 60, 620, 760);
            ctx.fillStyle = '#ff5b3a';
            ctx.fillRect(90, 110, 540, 440);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 54px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText("🎄 CALEB'S CORNER", 360, 310);
            ctx.font = 'bold 34px system-ui, sans-serif';
            ctx.fillText('2026 CHRISTMAS VIP', 360, 375);
            ctx.fillStyle = '#17150f';
            ctx.font = 'bold 30px system-ui, sans-serif';
            ctx.fillText(msg.slice(0, 32), 360, 650);
            if (msg.length > 32) ctx.fillText(msg.slice(32), 360, 695);
            ctx.fillStyle = '#1f8a63';
            ctx.font = 'bold 24px monospace';
            ctx.fillText('Built with snow & Hog 2.6 Cycle', 360, 770);

            const a = document.createElement('a');
            a.download = 'calebs-corner-christmas.png';
            a.href = c.toDataURL('image/png');
            a.click();
            sfxGift();
        });
    }

    // ------------------------------------------------------------------
    // 23. "How Well Do You Know Caleb?" Quiz (7 MCQs, Server Checked)
    // ------------------------------------------------------------------
    const quizUrl = dockEl?.dataset.quizUrl;
    const quizSubmitUrl = dockEl?.dataset.quizSubmit;
    const STORAGE_QUIZ_DEVICE = 'caleb_holiday_quiz_device_v1';
    const STORAGE_QUIZ_DONE = 'caleb_holiday_quiz_done_v1';

    const getDeviceToken = () => {
        try {
            let tok = localStorage.getItem(STORAGE_QUIZ_DEVICE);
            if (!tok) {
                tok = (crypto.randomUUID ? crypto.randomUUID() : `dev-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`);
                localStorage.setItem(STORAGE_QUIZ_DEVICE, tok);
            }
            return tok;
        } catch (_) {
            return `dev-${Date.now()}`;
        }
    };

    async function openCalebQuiz() {
        openSheet(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 fw-bold mb-0">🧠 How well do you know Caleb?</h3>
                <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
            </div>
            <div class="py-3 text-center small text-muted">Loading quiz...</div>
        `);

        const deviceToken = getDeviceToken();
        let state;
        try {
            const res = await fetch(`${quizUrl}?device_token=${encodeURIComponent(deviceToken)}`, {
                headers: { Accept: 'application/json' },
            });
            state = await res.json();
        } catch (_) {
            openSheet('<p class="small text-danger mb-0">Could not load quiz. Try again.</p>');
            return;
        }

        let localDone = false;
        try { localDone = localStorage.getItem(STORAGE_QUIZ_DONE) === '1'; } catch (_) {}

        if (state.already_attempted || localDone) {
            openSheet(`
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h5 fw-bold mb-0">🧠 How well do you know Caleb?</h3>
                    <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
                </div>
                <div class="alert alert-warning small mb-3">You have already used your one attempt on this device!</div>
                <button type="button" class="btn btn-dark w-100 rounded-pill" data-holiday-close>Close</button>
            `);
            return;
        }

        const prizeBanner = state.winner_claimed
            ? '<div class="alert alert-info py-2 px-3 small mb-3">🏆 <strong>The ₦5,000 gift has already been claimed!</strong> You can still play once for fun.</div>'
            : '<div class="alert alert-warning py-2 px-3 small mb-3">💸 <strong>Get all 7 right and win a ₦5,000 gift from Caleb.</strong> First winner only.</div>';

        openSheet(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 fw-bold mb-0">🧠 How well do you know Caleb?</h3>
                <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
            </div>
            ${prizeBanner}
            <form id="holiday-quiz-start-form">
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Your Name</label>
                    <input type="text" id="holiday-quiz-name" maxlength="60" required class="form-control" placeholder="e.g. Tunde">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Snap Username (1 attempt only)</label>
                    <input type="text" id="holiday-quiz-snap" maxlength="60" required class="form-control" placeholder="e.g. @tunde_snaps">
                </div>
                <div id="holiday-quiz-err"></div>
                <button type="submit" class="btn btn-dark w-100 rounded-pill py-2 fw-bold">Start 7 Questions 🧠</button>
            </form>
        `);

        sheetBody.querySelector('#holiday-quiz-start-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const playerName = sheetBody.querySelector('#holiday-quiz-name')?.value?.trim();
            const snapUsername = sheetBody.querySelector('#holiday-quiz-snap')?.value?.trim();
            if (!playerName || !snapUsername) return;

            const questions = state.questions || [];
            const answers = [];
            let current = 0;
            const startedAt = Date.now();

            const renderQuestion = () => {
                const q = questions[current];
                if (!q) return;
                openSheet(`
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge rounded-pill text-bg-dark">Question ${current + 1} of ${questions.length}</span>
                        <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
                    </div>
                    <h3 class="h5 fw-bold mb-3">${q.question}</h3>
                    <div class="d-grid gap-2">
                        ${q.options.map((opt, idx) => `<button type="button" class="holiday-quiz-opt" data-opt-idx="${idx}"></button>`).join('')}
                    </div>
                `);
                sheetBody.querySelectorAll('.holiday-quiz-opt').forEach((btn, idx) => {
                    btn.textContent = q.options[idx];
                    btn.addEventListener('click', async () => {
                        sfxPop();
                        answers.push(q.options[idx]);
                        current += 1;
                        if (current < questions.length) {
                            renderQuestion();
                        } else {
                            const dur = Math.max(1, Math.round((Date.now() - startedAt) / 1000));
                            openSheet('<div class="py-4 text-center small text-muted">Checking your score...</div>');
                            try {
                                const csrf = document.querySelector('#holiday-note-template')?.content.querySelector('[name="_token"]')?.value || '';
                                const resp = await fetch(quizSubmitUrl, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                                    body: JSON.stringify({
                                        name: playerName,
                                        snap_username: snapUsername,
                                        device_token: deviceToken,
                                        duration_seconds: dur,
                                        answers,
                                    }),
                                });
                                const data = await resp.json();
                                if (!resp.ok || !data.ok) {
                                    openSheet(`
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h3 class="h5 fw-bold mb-0">🧠 Quiz</h3>
                                            <button type="button" class="btn-close" data-holiday-close aria-label="Close"></button>
                                        </div>
                                        <div class="alert alert-danger small mb-3">${data.message || 'Attempt rejected.'}</div>
                                        <button type="button" class="btn btn-dark w-100 rounded-pill" data-holiday-close>Close</button>
                                    `);
                                    return;
                                }
                                try { localStorage.setItem(STORAGE_QUIZ_DONE, '1'); } catch (_) {}
                                if (data.is_winner) launchConfetti();
                                sfxGift();
                                const statusMsg = data.is_winner
                                    ? '<div class="alert alert-success small fw-semibold mb-3">🏆 YOU WON THE ₦5,000 GIFT! Screenshot this and send it to Caleb!</div>'
                                    : (data.score === data.total && data.winner_claimed
                                        ? '<div class="alert alert-info small mb-3">🔥 Perfect 7/7! The ₦5,000 gift was already claimed by the first winner.</div>'
                                        : (data.winner_claimed
                                            ? '<div class="alert alert-secondary small mb-3">The ₦5,000 gift has already been claimed. Thanks for playing!</div>'
                                            : '<div class="alert alert-warning small mb-3">Nice try! Only 7/7 wins the ₦5,000 gift.</div>'));
                                openSheet(`
                                    <div class="text-center py-2">
                                        <div style="font-size:2.5rem">${data.is_winner ? '🏆' : '🧠'}</div>
                                        <h3 class="h4 fw-bold mt-2 mb-1">Your Score: ${data.score} / ${data.total}</h3>
                                        <p class="small text-muted mb-3">Completed in ${dur}s</p>
                                        ${statusMsg}
                                        <button type="button" class="btn btn-dark w-100 rounded-pill" data-holiday-close>Done</button>
                                    </div>
                                `);
                            } catch (_) {
                                openSheet('<p class="small text-danger mb-0">Network error submitting quiz.</p>');
                            }
                        }
                    });
                });
            };

            renderQuestion();
        });
    }

    // ------------------------------------------------------------------
    // 24. First-Visit Welcome Quest Pop-Up
    // ------------------------------------------------------------------
    const STORAGE_WELCOME = 'caleb_holiday_welcome_v1';
    try {
        if (!sessionStorage.getItem(STORAGE_WELCOME)) {
            setTimeout(() => {
                openSheet(`
                    <div class="text-center py-2">
                        <div style="font-size:2.6rem">🎄🎁</div>
                        <h3 class="h4 fw-bold mt-2 mb-2">Merry Christmas from Caleb!</h3>
                        <p class="small mb-3">
                            <strong>5 tiny gifts</strong> are hidden across the <strong>Home</strong> and <strong>About</strong> pages.
                            Find all 5, take a screenshot when you unlock <strong>5/5</strong>, and send it to <strong>Caleb</strong> for a reward!
                        </p>
                        <button type="button" class="btn btn-dark w-100 rounded-pill py-2 fw-bold" id="holiday-welcome-ok">Okay, Let's Go! 🎁</button>
                    </div>
                `);
                sheetBody.querySelector('#holiday-welcome-ok')?.addEventListener('click', () => {
                    try { sessionStorage.setItem(STORAGE_WELCOME, '1'); } catch (_) {}
                    closeSheet();
                    unlockAudio();
                });
            }, 350);
        }
    } catch (_) {}
}
