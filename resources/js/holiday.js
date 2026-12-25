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
    const STORAGE_GIFTS = 'caleb_holiday_gifts_v1';
    const STORAGE_GLOBE = 'caleb_holiday_snowglobe_v1';

    const GIFTS_DATA = {
        1: {
            title: 'Gift #1 · The Coffee Stash',
            text: "You found Caleb's emergency December espresso! Fun fact: 80% of this website's animations were coded after midnight.",
            hint: 'Next clue → Scroll down on Home to "A tour of the corner" and check Card 01 (corner.php) for Gift #2!',
        },
        2: {
            title: 'Gift #2 · Secret Source Code',
            text: 'Inside corner.php: vibe() actually returns "festive" for the next 5 days until New Year!',
            hint: 'Next clue → Scroll to the bottom of Home ("Want the full backstory?") to find Gift #3!',
        },
        3: {
            title: 'Gift #3 · The VIP Pass',
            text: 'Still no login for you guys — but you officially have Honorary Christmas VIP status at Caleb\'s Corner.',
            hint: 'Next clue → Tap "Read about Caleb" to visit the About page and check the "Fun facts, unfiltered" heading for Gift #4!',
        },
        4: {
            title: 'Gift #4 · The Bloopers Reel',
            text: 'Every "clean interface" Caleb ships starts with at least 47 deleted CSS experiments. Worth it.',
            hint: 'Final clue → Scroll down to the Clash Royale "Side quest" Arena on About and look right below the Hog 2.6 deck for Gift #5!',
        },
        5: {
            title: 'Gift #5 · Clash Royale Secret',
            text: "Caleb's Clash Royale trophy count is classified, but rumor has it he never loses with Hog 2.6 Cycle.",
            hint: 'If you missed any earlier gifts, check Home (Hero, Card 01, Bottom CTA) and About (Fun Facts heading)!',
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
            const wind = isBlizzard ? 2.1 : 0;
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
    // 2. Interactive Fairy Lights
    // ------------------------------------------------------------------
    const lightsWrap = document.getElementById('holiday-lights');
    if (lightsWrap) {
        const colors = ['#ff5b3a', '#ffd65a', '#3e63dd', '#1f8a63', '#ff8fa3'];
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
    const cappedSelectors = '.co-pill, .bento .bt, .fun-card, .tool-card, .cta-band, .arena';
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
            btn.innerHTML = isFound
                ? `<span>🎁</span><span class="holiday-gift-badge">✓</span>`
                : `<span>🎁</span><span class="holiday-gift-badge">${id}</span>`;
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
            <button type="button" class="btn btn-dark w-100 rounded-pill" data-holiday-close>Got it</button>
        `);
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
    // 8. New Year's Eve Live Countdown Pill (with Seconds)
    // ------------------------------------------------------------------
    const nyeEl = document.getElementById('holiday-nye-countdown');
    if (nyeEl) {
        const targetTs = new Date('2027-01-01T00:00:00').getTime();
        let celebrated = false;
        const pad = (n) => String(n).padStart(2, '0');
        const updateCountdown = () => {
            const diff = targetTs - Date.now();
            if (diff <= 0) {
                nyeEl.textContent = 'Happy 2027! 🎆';
                if (!celebrated) {
                    celebrated = true;
                    launchConfetti();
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
    // 11. "Catch the Falling Crown" 15-Second Mobile Arcade
    // ------------------------------------------------------------------
    const arcadeBtn = document.getElementById('holiday-btn-arcade');
    const STORAGE_HIGHSCORE = 'caleb_holiday_crown_hs_v1';

    arcadeBtn?.addEventListener('click', () => {
        let highScore = 0;
        try { highScore = Number(localStorage.getItem(STORAGE_HIGHSCORE) || 0); } catch (_) {}

        const overlay = document.createElement('div');
        overlay.className = 'holiday-arcade-overlay';
        overlay.innerHTML = `
            <div class="holiday-arcade-hud">
                <div class="fw-bold">👑 Score: <span data-arcade-score>0</span></div>
                <div class="badge rounded-pill text-bg-warning text-dark fs-6 px-3"><span data-arcade-time>15</span>s</div>
                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-arcade-exit>Exit</button>
            </div>
            <div class="holiday-arcade-stage" data-arcade-stage></div>
        `;
        document.body.appendChild(overlay);

        const scoreEl = overlay.querySelector('[data-arcade-score]');
        const timeEl = overlay.querySelector('[data-arcade-time]');
        const stage = overlay.querySelector('[data-arcade-stage]');
        let score = 0;
        let timeLeft = 15;
        let running = true;

        const cleanup = () => {
            running = false;
            clearInterval(spawnTimer);
            clearInterval(clockTimer);
            overlay.remove();
        };

        overlay.querySelector('[data-arcade-exit]').addEventListener('click', cleanup);

        const ITEMS = [
            { icon: '👑', pts: 10 },
            { icon: '👑', pts: 10 },
            { icon: '⭐', pts: 25 },
            { icon: '❄️', pts: 5 },
            { icon: '💣', pts: -10 },
        ];

        const spawnItem = () => {
            if (!running || !stage) return;
            const pick = ITEMS[Math.floor(Math.random() * ITEMS.length)];
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'holiday-arcade-item';
            btn.textContent = pick.icon;
            btn.style.left = `${8 + Math.random() * (window.innerWidth - 72)}px`;
            stage.appendChild(btn);

            const dur = 1900 + Math.random() * 1100;
            const anim = btn.animate(
                [
                    { transform: 'translateY(0) rotate(0deg)' },
                    { transform: `translateY(${window.innerHeight + 60}px) rotate(${Math.random() > 0.5 ? 25 : -25}deg)` },
                ],
                { duration: dur, easing: 'linear' }
            );

            btn.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                if (!running) return;
                score = Math.max(0, score + pick.pts);
                if (scoreEl) scoreEl.textContent = String(score);
                showToastChip(e.clientX, e.clientY, pick.pts > 0 ? `+${pick.pts}` : `${pick.pts}`);
                btn.remove();
            }, { once: true });

            anim.onfinish = () => btn.remove();
        };

        const spawnTimer = setInterval(spawnItem, 420);
        spawnItem();

        const clockTimer = setInterval(() => {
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
                        <div style="font-size:2.5rem">${isNewBest ? '🏆' : '👑'}</div>
                        <h3 class="h4 fw-bold mt-2">${isNewBest ? 'New High Score!' : "Time's Up!"}</h3>
                        <p class="mb-1 fs-5 fw-bold text-danger">${score} points</p>
                        <p class="small text-muted mb-3">Best score: ${highScore} pts</p>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-dark flex-fill rounded-pill" data-arcade-replay>Play Again</button>
                            <button type="button" class="btn btn-outline-dark flex-fill rounded-pill" data-arcade-close>Done</button>
                        </div>
                    </div>
                `;
                stage.appendChild(res);
                res.querySelector('[data-arcade-close]').addEventListener('click', cleanup);
                res.querySelector('[data-arcade-replay]').addEventListener('click', () => {
                    cleanup();
                    arcadeBtn.click();
                });
            }
        }, 1000);
    });
}
