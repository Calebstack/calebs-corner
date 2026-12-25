import 'bootstrap';
import { Toast } from 'bootstrap';
import { initHolidayMode } from './holiday';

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

    // Voice controls (Whisper via MediaRecorder -> /voice/transcribe, with Web Speech API fallback)
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const canMediaRecord = !!(navigator.mediaDevices?.getUserMedia && window.MediaRecorder);
    const activeVoiceControllers = new Set();

    function resolveVoiceTarget(btn) {
        if (btn.dataset.voiceTarget) {
            return document.querySelector(btn.dataset.voiceTarget);
        }
        return btn.closest('form')?.querySelector('textarea, input[type="text"], input:not([type])')
            || document.querySelector('#assistant-form [name=message]');
    }

    function pickAudioMimeType() {
        const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'];
        return candidates.find((t) => MediaRecorder.isTypeSupported(t)) || '';
    }

    function bindVoiceButton(micBtn) {
        if (!micBtn || micBtn.dataset.voiceBound === '1') return;
        micBtn.dataset.voiceBound = '1';

        if (!canMediaRecord && !SpeechRecognition) {
            micBtn.setAttribute('hidden', '');
            return;
        }

        const origHtml = micBtn.innerHTML;
        let state = 'idle'; // 'idle' | 'recording' | 'transcribing'
        let mediaRecorder = null;
        let mediaStream = null;
        let chunks = [];
        let cancelled = false;
        let recognition = null;
        let speechBase = '';

        const setIdle = () => {
            state = 'idle';
            micBtn.disabled = false;
            micBtn.classList.remove('is-listening');
            micBtn.innerHTML = origHtml;
            micBtn.title = 'Speak';
        };

        const stopStream = () => {
            mediaStream?.getTracks().forEach((t) => t.stop());
            mediaStream = null;
        };

        const controller = {
            target: () => resolveVoiceTarget(micBtn),
            cancel: () => {
                cancelled = true;
                speechBase = '';
                if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                    mediaRecorder.stop();
                }
                stopStream();
                if (recognition) {
                    try { recognition.abort(); } catch (_) {}
                    recognition = null;
                }
                setIdle();
            },
        };
        activeVoiceControllers.add(controller);

        micBtn.addEventListener('click', async () => {
            const target = resolveVoiceTarget(micBtn);
            if (!target || state === 'transcribing') return;

            if (canMediaRecord) {
                if (state === 'recording' && mediaRecorder) {
                    cancelled = false;
                    state = 'transcribing';
                    micBtn.disabled = true;
                    micBtn.classList.remove('is-listening');
                    micBtn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
                    micBtn.title = 'Transcribing…';
                    mediaRecorder.stop();
                    return;
                }

                try {
                    mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    const mimeType = pickAudioMimeType();
                    chunks = [];
                    cancelled = false;
                    mediaRecorder = mimeType ? new MediaRecorder(mediaStream, { mimeType }) : new MediaRecorder(mediaStream);

                    mediaRecorder.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) chunks.push(e.data);
                    };

                    mediaRecorder.onstop = async () => {
                        stopStream();
                        if (cancelled) {
                            chunks = [];
                            setIdle();
                            return;
                        }

                        const blob = new Blob(chunks, { type: mimeType || 'audio/webm' });
                        chunks = [];

                        if (blob.size < 100) {
                            setIdle();
                            return;
                        }

                        const ext = (mimeType || '').includes('mp4') ? 'm4a' : (mimeType || '').includes('ogg') ? 'ogg' : 'webm';
                        const fd = new FormData();
                        fd.append('audio', blob, `recording.${ext}`);

                        try {
                            const res = await fetch('/voice/transcribe', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                                    'Accept': 'application/json',
                                },
                                body: fd,
                            });
                            const data = await res.json();
                            if (!res.ok || !data.ok) {
                                window.showToast(data.error || 'Voice transcription failed.', 'error');
                            } else if (data.text) {
                                const current = target.value.trim();
                                target.value = current ? `${current} ${data.text}` : data.text;
                                target.dispatchEvent(new Event('input', { bubbles: true }));
                                target.focus();
                            }
                        } catch (_) {
                            window.showToast('Could not reach voice transcription service.', 'error');
                        } finally {
                            setIdle();
                        }
                    };

                    state = 'recording';
                    micBtn.classList.add('is-listening');
                    micBtn.innerHTML = '<i class="bi bi-stop-fill"></i>';
                    micBtn.title = 'Stop & transcribe';
                    mediaRecorder.start();
                } catch (_) {
                    stopStream();
                    setIdle();
                    window.showToast('Microphone access denied or unavailable.', 'error');
                }
                return;
            }

            // Fallback: Web Speech API
            if (state === 'recording' && recognition) {
                recognition.stop();
                return;
            }

            cancelled = false;
            recognition = new SpeechRecognition();
            recognition.continuous = false;
            recognition.interimResults = true;
            speechBase = target.value ? `${target.value.trim()} ` : '';

            recognition.onstart = () => {
                state = 'recording';
                micBtn.classList.add('is-listening');
                micBtn.title = 'Stop listening';
            };
            recognition.onresult = (event) => {
                if (cancelled) return;
                let transcript = '';
                for (let i = 0; i < event.results.length; i++) {
                    transcript += event.results[i][0].transcript;
                }
                target.value = (speechBase + transcript).trim();
                target.dispatchEvent(new Event('input', { bubbles: true }));
            };
            recognition.onerror = () => {
                window.showToast('Voice recognition encountered an error.', 'error');
            };
            recognition.onend = () => {
                speechBase = '';
                recognition = null;
                setIdle();
            };
            recognition.start();
        });
    }

    window.initVoiceButtons = (root = document) => {
        root.querySelectorAll('[data-voice-mic]').forEach(bindVoiceButton);
    };

    window.resetVoiceFor = (formEl) => {
        activeVoiceControllers.forEach((ctrl) => {
            const target = ctrl.target();
            if (!formEl || (target && formEl.contains(target))) {
                ctrl.cancel();
            }
        });
    };

    window.initVoiceButtons(document);

    // Ensure submitting any form cancels any active recording so old text never returns
    document.addEventListener('submit', (e) => {
        if (e.target instanceof HTMLFormElement) {
            window.resetVoiceFor(e.target);
        }
    }, true);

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

    initHolidayMode();
});
