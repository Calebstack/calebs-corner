import 'bootstrap';
import { Toast } from 'bootstrap';

window.showToast = (message, variant = 'success') => {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const el = document.createElement('div');
    const bgClass = variant === 'error' ? 'text-bg-danger' : variant === 'info' ? 'text-bg-primary' : 'text-bg-success';
    el.className = `toast align-items-center ${bgClass} border-0`;
    el.setAttribute('role', 'alert');

    const wrap = document.createElement('div');
    wrap.className = 'd-flex';
    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = message;
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn-close btn-close-white me-2 m-auto';
    btn.setAttribute('data-bs-dismiss', 'toast');
    btn.setAttribute('aria-label', 'Close');

    wrap.append(body, btn);
    el.append(wrap);
    container.append(el);

    const toast = new Toast(el, { delay: 4500 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    toast.show();
};

window.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar toggle
    const sidebar = document.getElementById('app-sidebar');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => sidebar?.classList.toggle('is-open'));
    });

    // Auto-show flash toasts rendered by Blade
    document.querySelectorAll('[data-flash-toast]').forEach((el) => {
        window.showToast(el.dataset.flashToast, el.dataset.flashVariant || 'success');
    });

    // Voice controls (feature-detected, hidden if unsupported)
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const micBtn = document.querySelector('[data-voice-mic]');
    const messageInput = document.querySelector('#assistant-form [name=message]');

    if (micBtn) {
        if (!SpeechRecognition) {
            micBtn.setAttribute('hidden', '');
        } else {
            let recognition = null;
            let listening = false;
            let baseText = '';

            micBtn.addEventListener('click', () => {
                if (!messageInput) return;

                if (listening && recognition) {
                    recognition.stop();
                    return;
                }

                recognition = new SpeechRecognition();
                recognition.continuous = true;
                recognition.interimResults = true;
                baseText = messageInput.value ? `${messageInput.value.trim()} ` : '';

                recognition.onstart = () => {
                    listening = true;
                    micBtn.classList.add('is-listening');
                    micBtn.title = 'Stop listening';
                };

                recognition.onresult = (event) => {
                    let transcript = '';
                    for (let i = 0; i < event.results.length; i++) {
                        transcript += event.results[i][0].transcript;
                    }
                    messageInput.value = (baseText + transcript).trim();
                };

                recognition.onerror = () => {
                    window.showToast('Voice recognition encountered an error.', 'error');
                };

                recognition.onend = () => {
                    listening = false;
                    micBtn.classList.remove('is-listening');
                    micBtn.title = 'Speak';
                };

                recognition.start();
            });
        }
    }

    const readAloudWrap = document.querySelector('[data-read-aloud-wrap]');
    if (readAloudWrap && !('speechSynthesis' in window)) {
        readAloudWrap.setAttribute('hidden', '');
    }

    // Leads bulk selection select-all checkbox
    const selectAll = document.getElementById('select-all-leads');
    if (selectAll) {
        selectAll.addEventListener('change', () => {
            document.querySelectorAll('.lead-checkbox').forEach((cb) => {
                cb.checked = selectAll.checked;
            });
        });
    }
    // Scroll reveal
    const revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealEls.length) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((en) => {
                if (en.isIntersecting) {
                    en.target.classList.add('is-in');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-in'));
    }

    // Public nav: blur/shadow after scrolling
    const pubNav = document.querySelector('.co-pubnav');
    if (pubNav) {
        const onScroll = () => pubNav.classList.toggle('is-scrolled', window.scrollY > 12);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Public nav burger
    const pubNavEl = document.querySelector('.co-pubnav');
    const burger = document.querySelector('[data-pubnav-toggle]');
    if (pubNavEl && burger) {
        burger.addEventListener('click', () => {
            const open = pubNavEl.classList.toggle('is-open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.querySelectorAll('.nav-sheet a').forEach((a) => a.addEventListener('click', () => pubNavEl.classList.remove('is-open')));
    }

    // Count-up numbers
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = Number(el.dataset.count) || 0;
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce || target === 0) { el.textContent = target.toLocaleString(); return; }
        const dur = 900;
        const t0 = performance.now();
        const tick = (now) => {
            const p = Math.min(1, (now - t0) / dur);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased).toLocaleString();
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    // Assistant prompt chips fill the composer
    document.querySelectorAll('[data-prompt-chip]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const input = document.querySelector('#assistant-form [name=message]');
            if (!input) return;
            input.value = chip.dataset.promptChip;
            input.focus();
        });
    });

    // Looping background video: always muted, always playing, never pausable
    document.querySelectorAll('video[data-loop-video]').forEach((v) => {
        v.muted = true;
        v.loop = true;
        v.controls = false;
        const play = () => { const p = v.play(); if (p && p.catch) p.catch(() => {}); };
        v.addEventListener('pause', () => { if (!document.hidden) play(); });
        v.addEventListener('contextmenu', (e) => e.preventDefault());
        document.addEventListener('visibilitychange', () => { if (!document.hidden) play(); });
        play();
    });

    // Login: show/hide password
    document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePw);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    });
});
