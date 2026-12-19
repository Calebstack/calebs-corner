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
    // Theme toggle (persisted in localStorage)
    const themeKey = 'cc-theme';
    const savedTheme = localStorage.getItem(themeKey);
    if (savedTheme) {
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    }

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem(themeKey, next);
        });
    });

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
});
