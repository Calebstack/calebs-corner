import 'bootstrap';

window.addEventListener('DOMContentLoaded', () => {
    const key = 'cc-theme';
    const saved = localStorage.getItem(key);
    if (saved) document.documentElement.setAttribute('data-bs-theme', saved);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem(key, next);
        });

        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const mic = document.querySelector('[data-voice-mic]');
        if (!SpeechRecognition) mic?.setAttribute('hidden', '');
        mic?.addEventListener('click', () => {
            const recognition = new SpeechRecognition();
            recognition.continuous = true;
            recognition.interimResults = true;
            const input = document.querySelector('[name=message]');
            recognition.onresult = (event) => {
                let finalText = '';
                let interimText = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    if (event.results[i].isFinal) finalText += event.results[i][0].transcript;
                    else interimText += event.results[i][0].transcript;
                }
                input.value = (input.value + finalText + interimText).trim();
            };
            recognition.start();
        });
    });
});
