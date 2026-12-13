<x-layouts.app title="Record">
    <div x-data="recorder({ action: '{{ route('notes.store') }}' })" x-init="init()">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-bold tracking-tight">Record</h1>
                <p class="mt-1 text-muted">Record a lecture or meeting straight from your microphone.</p>
            </div>
            <div class="w-44">
                <label for="lang" class="label">Live caption language</label>
                <select id="lang" x-model="lang" :disabled="state !== 'idle'" class="field !py-2">
                    <option value="en-US">English</option>
                    <option value="bn-BD">বাংলা</option>
                </select>
            </div>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
            {{-- Recorder: timer, waveform, controls --}}
            <section class="card flex flex-col items-center px-6 py-10 text-center" x-show="!busy">
                <p class="flex items-center gap-2 text-sm font-semibold"
                    :class="state === 'recording' ? 'text-rose-500' : 'text-muted'">
                    <span class="size-2.5 rounded-full" :class="state === 'recording' ? 'bg-rose-500 animate-pulse' : 'bg-muted/50'"></span>
                    <span x-text="{ idle: 'Ready to record', recording: 'Recording', paused: 'Paused', done: 'Recording finished' }[state]"></span>
                </p>
                <p class="mt-4 font-display text-6xl font-bold tabular-nums sm:text-7xl" x-text="clock"></p>

                <div class="wave mt-8 flex h-28 w-full max-w-md items-center justify-center gap-[3px]" aria-hidden="true">
                    <template x-for="(h, i) in bars" :key="i">
                        <span :style="`height:${h}%`" :class="state === 'recording' ? '' : '!bg-muted/40'"></span>
                    </template>
                </div>

                <div class="mt-10 flex items-center gap-5">
                    <template x-if="state === 'idle'">
                        <button @click="start()" class="pulse-ring grid size-20 place-items-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30 transition hover:scale-105" aria-label="Start recording">
                            <x-icon name="mic" :size="30" />
                        </button>
                    </template>
                    <template x-if="state === 'recording' || state === 'paused'">
                        <div class="flex items-center gap-5">
                            <button @click="togglePause()" class="grid size-14 place-items-center rounded-full border border-line bg-surface-2 hover:bg-surface" :aria-label="state === 'paused' ? 'Resume' : 'Pause'">
                                <template x-if="state === 'paused'"><x-icon name="play" :size="22" /></template>
                                <template x-if="state === 'recording'"><x-icon name="pause" :size="22" /></template>
                            </button>
                            <button @click="stop()" class="grid size-20 place-items-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30" aria-label="Stop recording">
                                <x-icon name="stop" :size="28" />
                            </button>
                            <button @click="discard()" class="grid size-14 place-items-center rounded-full border border-line bg-surface-2 text-muted hover:text-red-500" aria-label="Discard recording">
                                <x-icon name="trash" :size="20" />
                            </button>
                        </div>
                    </template>
                </div>

                {{-- After stopping --}}
                <div x-show="state === 'done'" x-cloak class="mt-8 w-full max-w-md space-y-4 text-left">
                    <audio :src="audioUrl" controls class="w-full"></audio>
                    <div>
                        <label for="rec-title" class="label">Title <span class="font-normal text-muted">(optional)</span></label>
                        <input id="rec-title" x-model="title" class="field" placeholder="e.g. Physics lecture, week 4">
                    </div>
                    <div class="flex gap-3">
                        <button @click="upload()" class="btn-primary flex-1"><x-icon name="spark" :size="18" /> Generate notes</button>
                        <button @click="discard()" class="btn-ghost">Discard</button>
                    </div>
                </div>

                <p x-show="error" x-cloak x-text="error" class="mt-6 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-500" role="alert"></p>
            </section>

            {{-- Processing --}}
            <section x-show="busy" x-cloak class="card p-8" aria-live="polite">
                <h2 class="font-display text-2xl font-bold">Working on your recording</h2>
                <p class="mt-1 text-muted" x-text="statusText"></p>
                <div class="mt-6 h-2 overflow-hidden rounded-full bg-surface-2">
                    <div class="h-full rounded-full bg-brand-gradient transition-all" :style="`width:${progress}%`"></div>
                </div>
            </section>

            {{-- Live captions --}}
            <section class="card flex min-h-80 flex-col p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-lg font-bold">Live captions</h2>
                    <span class="text-xs text-muted" x-text="speechSupported ? 'Browser speech recognition' : 'Not supported in this browser'"></span>
                </div>
                <div class="mt-4 flex-1 overflow-y-auto rounded-xl bg-surface-2 p-4 text-sm leading-relaxed" x-ref="captions">
                    <p x-show="!liveText" class="text-muted">Captions appear here while you speak. They are a backup: the final transcript comes from Whisper after you stop.</p>
                    <p x-text="liveText"></p>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
