/**
 * Caleb's Corner — Holiday Interactive Layer
 * Falling snow, Christmas music, interactive fairy lights,
 * snow caps, Midnight Snowglobe night mode, NYE countdown + fireworks,
 * Santa hat, sleigh flyby, icicles, gyroscope parallax, and Freeze Spell.
 */
export function initHolidayMode() {
    if (!document.body.classList.contains('is-holiday')) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isMobile = window.innerWidth < 768;
    const STORAGE_GLOBE = 'caleb_holiday_snowglobe_v1';

    // ------------------------------------------------------------------
    // 1. Falling Snow Canvas
    // ------------------------------------------------------------------
    const canvas = document.getElementById('holiday-snow-canvas');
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
            ctx.clearRect(0, 0, w, h);
            for (const f of flakes) {
                f.y += f.vy;
                f.x += f.vx + Math.sin(f.y * 0.012) * 0.25;
                if (f.y > h + 6) {
                    f.y = -6;
                    f.x = Math.random() * w;
                }
                if (f.x > w + 6) f.x = -6;
                if (f.x < -6) f.x = w + 6;
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${f.a})`;
                ctx.fill();
            }
            requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    }

    // ------------------------------------------------------------------
    // 2. Cozy Polyphonic Christmas Music Box & SFX (ON by default)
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

    const sfxSnap = () => { playTone(1046, 0.06, 'triangle', 0.05); setTimeout(() => playTone(620, 0.08, 'sine', 0.04), 45); };
    const sfxGift = () => { [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => setTimeout(() => playBell(f, 0.3, 0.065), i * 90)); };

    function showToastChip(x, y, text) {
        const chip = document.createElement('div');
        chip.className = 'holiday-hit-chip';
        chip.style.left = `${Math.min(Math.max(x, 80), window.innerWidth - 80)}px`;
        chip.style.top = `${Math.max(y, 50)}px`;
        chip.textContent = text;
        document.body.appendChild(chip);
        setTimeout(() => chip.remove(), 1150);
    }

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
    // 3. Interactive Fairy Lights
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
    // 4. Snow Caps & Rolling Snowballs (Touch + Pointer)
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
    // 5. Snowglobe Night Mode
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
    // 6. Fireworks & New Year's Eve Live Countdown Pill (Africa/Lagos)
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

    const nyeEl = document.getElementById('holiday-nye-countdown');
    const nyeBar = document.querySelector('.holiday-nye-bar');
    if (nyeEl) {
        const targetTs = new Date('2027-01-01T00:00:00+01:00').getTime();
        let celebrated = false;
        let nyeFireworksIv = null;
        const pad = (n) => String(n).padStart(2, '0');

        const launchScreenFireworks = () => {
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

    document.querySelector('.holiday-nye-bar')?.addEventListener('click', (e) => {
        launchFireworks(e.clientX, e.clientY);
        showToastChip(e.clientX, e.clientY + 35, '🎆 Happy Early 2027!');
    });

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
    // 7. Draggable / Tappable Santa Hat on Photo Arch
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
    // 8. Santa's Sleigh Flyby (automatically every 5s, random directions)
    // ------------------------------------------------------------------
    const sleighEl = document.getElementById('holiday-sleigh');
    const flySleigh = () => {
        if (!sleighEl || reduceMotion) return;
        const w = window.innerWidth;
        const h = window.innerHeight;
        const mode = Math.floor(Math.random() * 4);
        let keyframes;
        if (mode === 0) {
            sleighEl.style.top = `${10 + Math.random() * 45}%`;
            sleighEl.style.left = '-220px';
            keyframes = [
                { transform: 'translate(0, 15px) scaleX(-1) rotate(5deg)', opacity: 0.95 },
                { transform: `translate(${w * 0.55}px, -30px) scaleX(-1) rotate(-4deg)`, opacity: 1, offset: 0.5 },
                { transform: `translate(${w + 280}px, 10px) scaleX(-1) rotate(5deg)`, opacity: 0 },
            ];
        } else if (mode === 1) {
            sleighEl.style.top = `${12 + Math.random() * 50}%`;
            sleighEl.style.left = `${w + 60}px`;
            keyframes = [
                { transform: 'translate(0, 10px) rotate(-5deg)', opacity: 0.95 },
                { transform: `translate(-${w * 0.55}px, -30px) rotate(4deg)`, opacity: 1, offset: 0.5 },
                { transform: `translate(-${w + 340}px, 15px) rotate(-5deg)`, opacity: 0 },
            ];
        } else if (mode === 2) {
            sleighEl.style.top = '0px';
            sleighEl.style.left = '-180px';
            keyframes = [
                { transform: `translate(0, ${h * 0.08}px) scaleX(-1) rotate(-14deg)`, opacity: 0.95 },
                { transform: `translate(${w + 260}px, ${h * 0.72}px) scaleX(-1) rotate(-10deg)`, opacity: 0 },
            ];
        } else {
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
    // 9. Hanging Tap-to-Snap Icicles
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
    // 10. Clash Royale "Freeze Spell"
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
}
