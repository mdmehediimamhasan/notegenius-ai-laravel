import Alpine from 'alpinejs';

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

const fmtTime = (s) => {
    s = Math.max(0, Math.floor(s || 0));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = String(s % 60).padStart(2, '0');
    return h ? `${h}:${String(m).padStart(2, '0')}:${sec}` : `${m}:${sec}`;
};

/**
 * POST a FormData with real upload progress, then wait for the server
 * (which transcribes + generates in the same request). Resolves with JSON.
 */
function postWithProgress(url, data, onProgress) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
        xhr.upload.onprogress = (e) => e.lengthComputable && onProgress(e.loaded, e.total);
        xhr.upload.onload = () => onProgress(1, 1, true);
        xhr.onload = () => {
            let body = {};
            try { body = JSON.parse(xhr.responseText); } catch { /* not JSON */ }
            if (xhr.status === 422 && body.errors) {
                reject(new Error(Object.values(body.errors).flat().join(' ')));
            } else if (xhr.status === 419) {
                reject(new Error('Your session expired. Refresh the page and try again.'));
            } else if (body.redirect) {
                resolve(body); // created, possibly with a processing error shown on the note page
            } else if (xhr.status >= 400) {
                reject(new Error(body.message || `Upload failed (${xhr.status}).`));
            } else {
                resolve(body);
            }
        };
        xhr.onerror = () => reject(new Error('Network error. Check your connection and try again.'));
        xhr.send(data);
    });
}

document.addEventListener('alpine:init', () => {
    // Numbers count up from 0 when they first appear: <p x-data x-countup="42">
    Alpine.directive('countup', (el, { expression }) => {
        const target = Number(expression) || 0;
        if (!target || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const fmt = new Intl.NumberFormat();
        const start = performance.now();
        const dur = Math.min(1400, 500 + target * 40);
        el.textContent = '0';
        const step = (now) => {
            const p = Math.min(1, (now - start) / dur);
            el.textContent = fmt.format(Math.round(target * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });

    Alpine.store('theme', {
        dark: document.documentElement.dataset.theme !== 'light',
        toggle(e) {
            const apply = () => {
                this.dark = !this.dark;
                const t = this.dark ? 'dark' : 'light';
                document.documentElement.dataset.theme = t;
                localStorage.setItem('notegenius-theme', t);
            };
            if (!document.startViewTransition || reduceMotion()) return apply();
            // Circular reveal that grows from the toggle button.
            const x = e?.clientX ?? innerWidth - 40;
            const y = e?.clientY ?? 40;
            const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
            document.documentElement.classList.add('theme-vt');
            const vt = document.startViewTransition(apply);
            vt.ready.then(() => {
                document.documentElement.animate(
                    { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
                    { duration: 650, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', pseudoElement: '::view-transition-new(root)' },
                );
            });
            vt.finished.finally(() => document.documentElement.classList.remove('theme-vt'));
        },
    });

    Alpine.data('copier', (text) => ({
        copied: false,
        async copy() {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            setTimeout(() => (this.copied = false), 1800);
        },
    }));

    /* ---------- Upload page ---------- */
    Alpine.data('uploader', ({ maxMb, mode }) => ({
        mode,
        file: null,
        drag: false,
        busy: false,
        error: '',
        stage: 0,
        progress: 0,
        loaded: 0,
        total: 0,
        fileName: '',
        steps: ['Uploading', 'Transcribing with Whisper', 'Writing your notes'],
        get progressLabel() {
            const mb = (b) => (b / 1048576).toFixed(1);
            return this.total ? `${mb(this.loaded)} of ${mb(this.total)} MB` : '';
        },
        pick(f) {
            this.error = '';
            if (!f) return;
            if (f.size > maxMb * 1048576) {
                this.error = `That file is ${(f.size / 1048576).toFixed(1)}MB. The limit is ${maxMb}MB.`;
                this.file = null;
                return;
            }
            this.file = f;
        },
        drop(e) {
            this.drag = false;
            const f = e.dataTransfer.files[0];
            if (!f) return;
            const dt = new DataTransfer();
            dt.items.add(f);
            this.$refs.audio.files = dt.files;
            this.pick(f);
        },
        async submit() {
            this.error = '';
            const data = new FormData(this.$refs.form);
            if (this.mode === 'file') {
                if (!this.file) return (this.error = 'Choose an audio or video file first.');
                data.delete('transcript');
                this.steps = ['Uploading', 'Transcribing with Whisper', 'Writing your notes'];
                this.fileName = this.file.name;
            } else {
                if ((data.get('transcript') || '').trim().length < 20) return (this.error = 'Paste at least a few sentences.');
                data.delete('audio');
                this.steps = ['Sending text', 'Reading the transcript', 'Writing your notes'];
                this.fileName = data.get('title') || 'Your text';
            }
            this.busy = true;
            this.stage = 0;
            let timer;
            try {
                const res = await postWithProgress(this.$refs.form.action, data, (l, t, done) => {
                    this.loaded = l; this.total = t; this.progress = (l / t) * 100;
                    if (done && this.stage === 0) {
                        this.stage = 1;
                        // The server does both steps in one request; advance the label after a typical transcription time.
                        timer = setTimeout(() => (this.stage = 2), this.mode === 'file' ? 12000 : 1500);
                    }
                });
                clearTimeout(timer);
                this.stage = 3;
                window.location = res.redirect;
            } catch (e) {
                clearTimeout(timer);
                this.busy = false;
                this.error = e.message;
            }
        },
    }));

    /* ---------- Record page ---------- */
    Alpine.data('recorder', ({ action }) => ({
        state: 'idle', // idle | recording | paused | done
        lang: 'en-US',
        seconds: 0,
        bars: Array(48).fill(8),
        liveText: '',
        title: '',
        audioUrl: '',
        blob: null,
        error: '',
        busy: false,
        progress: 0,
        statusText: '',
        speechSupported: !!(window.SpeechRecognition || window.webkitSpeechRecognition),
        get clock() { return fmtTime(this.seconds); },
        init() {
            this._chunks = [];
        },
        async start() {
            this.error = '';
            try {
                this._stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            } catch {
                this.error = 'Microphone access was blocked. Allow it in your browser’s site settings and try again.';
                return;
            }
            const mime = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'].find((m) => window.MediaRecorder?.isTypeSupported?.(m)) || '';
            this._rec = new MediaRecorder(this._stream, mime ? { mimeType: mime } : {});
            this._chunks = [];
            this._rec.ondataavailable = (e) => e.data.size && this._chunks.push(e.data);
            this._rec.onstop = () => {
                this.blob = new Blob(this._chunks, { type: this._rec.mimeType || 'audio/webm' });
                this.audioUrl = URL.createObjectURL(this.blob);
            };
            this._rec.start(1000);
            this.state = 'recording';
            this.seconds = 0;
            this.liveText = '';
            this._tick = setInterval(() => this.state === 'recording' && this.seconds++, 1000);
            this.visualise();
            this.listen();
        },
        visualise() {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const analyser = ctx.createAnalyser();
            analyser.fftSize = 128;
            ctx.createMediaStreamSource(this._stream).connect(analyser);
            const data = new Uint8Array(analyser.frequencyBinCount);
            this._ctx = ctx;
            const draw = () => {
                if (this.state === 'idle' || this.state === 'done') return;
                analyser.getByteFrequencyData(data);
                if (this.state === 'recording') {
                    this.bars = this.bars.map((_, i) => Math.max(6, (data[i % data.length] / 255) * 100));
                }
                this._raf = requestAnimationFrame(draw);
            };
            draw();
        },
        listen() {
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SR) return;
            const sr = new SR();
            sr.continuous = true;
            sr.interimResults = true;
            sr.lang = this.lang;
            let finalText = '';
            sr.onresult = (e) => {
                let interim = '';
                for (let i = e.resultIndex; i < e.results.length; i++) {
                    const t = e.results[i][0].transcript;
                    e.results[i].isFinal ? (finalText += t + ' ') : (interim += t);
                }
                this.liveText = (finalText + interim).trim();
                this.$nextTick(() => (this.$refs.captions.scrollTop = this.$refs.captions.scrollHeight));
            };
            // Chrome stops after silence; restart while we are still recording.
            sr.onend = () => this.state === 'recording' && sr.start();
            try { sr.start(); } catch { /* already started */ }
            this._sr = sr;
        },
        togglePause() {
            if (this.state === 'recording') {
                this._rec.pause();
                this._sr?.stop();
                this.state = 'paused';
            } else {
                this._rec.resume();
                this.state = 'recording';
                try { this._sr?.start(); } catch { /* ignore */ }
            }
        },
        cleanup() {
            clearInterval(this._tick);
            cancelAnimationFrame(this._raf);
            this._sr && (this._sr.onend = null, this._sr.stop());
            this._stream?.getTracks().forEach((t) => t.stop());
            this._ctx?.close();
            this.bars = Array(48).fill(8);
        },
        stop() {
            this.state = 'done';
            this._rec.stop();
            this.cleanup();
        },
        discard() {
            if (this.state === 'recording' || this.state === 'paused') {
                this._rec.onstop = null;
                this._rec.stop();
                this.cleanup();
            }
            this.state = 'idle';
            this.seconds = 0;
            this.blob = null;
            this.audioUrl = '';
            this.liveText = '';
        },
        async upload() {
            if (!this.blob) return;
            const ext = this.blob.type.includes('mp4') ? 'm4a' : 'webm';
            const data = new FormData();
            data.append('mode', 'file');
            data.append('source_type', 'recording');
            data.append('audio', this.blob, `recording-${new Date().toISOString().slice(0, 16).replace(/[:T]/g, '-')}.${ext}`);
            data.append('title', this.title || `Recording · ${new Date().toLocaleString()}`);
            data.append('duration', this.seconds);
            data.append('client_transcript', this.liveText);
            this.busy = true;
            this.error = '';
            this.statusText = 'Uploading your recording…';
            try {
                const res = await postWithProgress(action, data, (l, t, done) => {
                    this.progress = (l / t) * 40;
                    if (done) {
                        this.progress = 55;
                        this.statusText = 'Transcribing and writing your notes. This usually takes under a minute.';
                    }
                });
                this.progress = 100;
                window.location = res.redirect;
            } catch (e) {
                this.busy = false;
                this.error = e.message;
            }
        },
    }));

    /* ---------- Note page: audio player ---------- */
    Alpine.data('player', (src, knownDuration, updateUrl) => ({
        src,
        playing: false,
        current: 0,
        duration: knownDuration,
        rate: 1,
        // Deterministic pseudo-waveform so it looks the same on every visit.
        shape: Array.from({ length: 90 }, (_, i) => 25 + Math.abs(Math.sin(i * 0.55) * 45 + Math.sin(i * 1.7) * 25)),
        fmt: fmtTime,
        toggle() {
            const a = this.$refs.audio;
            a.paused ? a.play() : a.pause();
            this.playing = !a.paused;
        },
        tick() { this.current = this.$refs.audio.currentTime; },
        loaded() {
            const d = this.$refs.audio.duration;
            if (d && isFinite(d)) {
                if (!knownDuration) {
                    fetch(updateUrl, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                        body: JSON.stringify({ duration: d }),
                    }).catch(() => {});
                }
                this.duration = d;
            }
        },
        seek(e) {
            const r = e.currentTarget.getBoundingClientRect();
            this.$refs.audio.currentTime = ((e.clientX - r.left) / r.width) * (this.duration || 0);
        },
        nudge(s) { this.$refs.audio.currentTime += s; },
    }));

    /* ---------- Note page: chat ---------- */
    Alpine.data('chat', (url, history) => ({
        messages: history,
        input: '',
        thinking: false,
        suggestions: [
            'Summarise this note in 5 bullet points',
            'What are the key terms and their meanings?',
            'Explain the hardest idea simply, with an example',
            'Give me 3 likely exam questions from this',
        ],
        init() { this.$nextTick(() => this.scroll()); },
        scroll() { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; },
        escape(s) {
            const d = document.createElement('div');
            d.textContent = s;
            return d.innerHTML.replace(/\n/g, '<br>');
        },
        async send(text) {
            const message = (text ?? this.input).trim();
            if (!message || this.thinking) return;
            this.messages.push({ role: 'user', html: this.escape(message) });
            this.input = '';
            if (this.$refs.input) this.$refs.input.style.height = 'auto';
            this.thinking = true;
            this.$nextTick(() => this.scroll());
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ message }),
                });
                const body = await res.json();
                if (!res.ok) throw new Error(body.message || 'The AI could not answer.');
                this.messages.push({ role: 'assistant', html: body.message.html });
            } catch (e) {
                this.messages.push({ role: 'assistant', html: `<p><strong>Error:</strong> ${this.escape(e.message)}</p>` });
            } finally {
                this.thinking = false;
                this.$nextTick(() => this.scroll());
            }
        },
    }));

    /* ---------- Note page: "Ask AI" on selected text ---------- */
    Alpine.data('selectionAsk', () => ({
        visible: false,
        top: 0,
        left: 0,
        text: '',
        init() {
            const update = () => {
                const sel = window.getSelection();
                const text = sel?.toString().trim() || '';
                const node = sel?.anchorNode?.parentElement;
                if (text.length < 3 || !node?.closest('[data-askable]')) return (this.visible = false);
                const rect = sel.getRangeAt(0).getBoundingClientRect();
                this.text = text.slice(0, 1200);
                this.top = Math.max(8, rect.top - 44);
                this.left = Math.min(window.innerWidth - 60, Math.max(60, rect.left + rect.width / 2));
                this.visible = true;
            };
            document.addEventListener('mouseup', () => setTimeout(update, 0));
            document.addEventListener('keyup', (e) => e.shiftKey && update());
            document.addEventListener('scroll', () => (this.visible = false), true);
        },
        ask() {
            this.visible = false;
            window.dispatchEvent(new CustomEvent('ask-ai', { detail: `Explain this part of my note:\n"${this.text}"` }));
            window.getSelection()?.removeAllRanges();
        },
    }));

    /* ---------- Note page: quiz ---------- */
    Alpine.data('quiz', (questions, scoreUrl, savedScore) => ({
        questions,
        savedScore,
        collapsed: false,
        index: 0,
        picked: null,
        score: 0,
        finished: false,
        get current() { return this.questions[this.index]; },
        choose(i) {
            this.picked = i;
            if (i === this.current.correctAnswer) this.score++;
        },
        optionClass(i) {
            if (this.picked === null) return 'border-line hover:border-brand/50 hover:bg-brand-soft';
            if (i === this.current.correctAnswer) return 'border-emerald-500 bg-emerald-500/10';
            if (i === this.picked) return 'border-red-500 bg-red-500/10';
            return 'border-line opacity-60';
        },
        next() {
            this.picked = null;
            if (this.index + 1 < this.questions.length) return this.index++;
            this.finished = true;
            if (this.savedScore === null || this.score > this.savedScore) {
                this.savedScore = this.score;
                fetch(scoreUrl, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ score: this.score }),
                }).catch(() => {});
            }
        },
        reset() { Object.assign(this, { index: 0, picked: null, score: 0, finished: false }); },
    }));

    /* ---------- Note page: flashcards ---------- */
    Alpine.data('flashcards', (cards) => ({
        cards,
        i: 0,
        flipped: false,
        get card() { return this.cards[this.i]; },
        go(d) {
            this.flipped = false;
            this.i = (this.i + d + this.cards.length) % this.cards.length;
        },
    }));
});

window.Alpine = Alpine;
Alpine.start();

/* ================= Liquid glass & motion helpers ================= */

// Chromium can refract the backdrop through the SVG filter; other engines keep the plain frosted blur.
if (navigator.userAgentData?.brands?.some((b) => /Chromium/.test(b.brand))) {
    document.documentElement.classList.add('refract');
}

// Specular highlight follows the pointer across glass surfaces.
if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    let raf = 0;
    document.addEventListener('pointermove', (e) => {
        if (raf) return;
        raf = requestAnimationFrame(() => {
            raf = 0;
            const el = e.target.closest?.('.card, .glass, .liquid');
            if (!el) return;
            const r = el.getBoundingClientRect();
            el.style.setProperty('--mx', `${e.clientX - r.left}px`);
            el.style.setProperty('--my', `${e.clientY - r.top}px`);
        });
    }, { passive: true });
}

// Sliding liquid pill under the active tab of every segmented control.
function initPills(root = document) {
    root.querySelectorAll('.segmented').forEach((seg) => {
        if (seg.querySelector(':scope > .pill')) return;
        const pill = document.createElement('span');
        pill.className = 'pill';
        pill.setAttribute('aria-hidden', 'true');
        seg.prepend(pill);
        seg.classList.add('has-pill');
        const place = (animate = true) => {
            const active = seg.querySelector('.tab.active');
            if (!active) return (pill.style.opacity = '0');
            if (!animate) pill.style.transition = 'none';
            pill.style.opacity = '1';
            pill.style.width = `${active.offsetWidth}px`;
            pill.style.transform = `translateX(${active.offsetLeft}px)`;
            if (!animate) requestAnimationFrame(() => (pill.style.transition = ''));
        };
        place(false);
        new MutationObserver(() => place()).observe(seg, { subtree: true, attributes: true, attributeFilter: ['class'] });
        new ResizeObserver(() => place(false)).observe(seg);
        document.fonts?.ready.then(() => place(false));
    });
}

// Elements marked data-reveal glide in when scrolled into view.
function initReveal() {
    const els = document.querySelectorAll('[data-reveal]');
    if (!els.length || reduceMotion() || !('IntersectionObserver' in window)) return;
    const io = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
            if (en.isIntersecting) {
                en.target.classList.add('in');
                io.unobserve(en.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    els.forEach((el) => {
        el.classList.add('reveal');
        io.observe(el);
    });
}

// Morph only the note you clicked: name its icon/title right before navigating.
document.addEventListener('click', (e) => {
    const link = e.target.closest?.('a[href*="/notes/"]');
    if (!link || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
    const scope = link.closest('article') || link;
    scope.querySelectorAll('[data-vt]').forEach((el) => (el.style.viewTransitionName = el.dataset.vt));
}, true);
// Clear names again if the user comes back via the back/forward cache.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-vt]').forEach((el) => (el.style.viewTransitionName = ''));
});
// Pages that arrive through a view transition skip their own entrance animation.
window.addEventListener('pagereveal', (e) => {
    if (e.viewTransition) document.documentElement.classList.add('vt-arrived');
});

const boot = () => {
    initPills();
    initReveal();
};
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', boot) : boot();
