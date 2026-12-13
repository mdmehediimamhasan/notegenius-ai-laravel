<x-layouts.app title="Upload">
    <div x-data="uploader({ maxMb: {{ $maxMb }}, mode: '{{ request('mode') === 'text' || old('mode') === 'text' ? 'text' : 'file' }}' })">
        <h1 class="font-display text-3xl font-bold tracking-tight">New note</h1>
        <p class="mt-1 text-muted">Upload audio or video, or paste a transcript. NoteGenius does the rest.</p>

        {{-- Processing view: shows how audio becomes transcript becomes notes --}}
        <div x-show="busy" x-cloak class="card mt-8 p-6 sm:p-10" aria-live="polite">
            <div class="mx-auto max-w-lg">
                <h2 class="font-display text-2xl font-bold" x-text="fileName || 'Your text'"></h2>
                <p class="mt-1 text-muted">Keep this tab open. Long recordings can take a minute or two.</p>
                <ol class="mt-8 space-y-5">
                    <template x-for="(step, i) in steps" :key="i">
                        <li class="flex items-center gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full border-2 text-sm font-bold"
                                :class="stage > i ? 'border-emerald-500 bg-emerald-500 text-white' : (stage === i ? 'border-brand text-brand-ink' : 'border-line text-muted')">
                                <template x-if="stage > i"><x-icon name="check" :size="18" /></template>
                                <template x-if="stage <= i"><span x-text="i + 1"></span></template>
                            </span>
                            <div class="flex-1">
                                <p class="font-semibold" :class="stage < i && 'text-muted'" x-text="step"></p>
                                <div x-show="stage === i" class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-2">
                                    <div class="h-full rounded-full bg-brand-gradient transition-all"
                                        :class="i === 0 ? '' : 'w-1/3 animate-[slide_1.4s_ease-in-out_infinite]'"
                                        :style="i === 0 ? `width:${progress}%` : ''"></div>
                                </div>
                                <p x-show="stage === 0 && i === 0" class="mt-1 text-xs text-muted tabular-nums" x-text="progressLabel"></p>
                            </div>
                        </li>
                    </template>
                </ol>
            </div>
        </div>

        <form x-show="!busy" x-ref="form" method="POST" action="{{ route('notes.store') }}" enctype="multipart/form-data"
            @submit.prevent="submit" class="mt-8 space-y-6">
            @csrf
            <input type="hidden" name="mode" :value="mode">

            <div class="segmented" role="tablist">
                <button type="button" role="tab" class="tab" :class="mode === 'file' && 'active'" :aria-selected="mode === 'file'" @click="mode = 'file'">
                    <span class="flex items-center gap-2"><x-icon name="upload" :size="16" /> Audio or video file</span>
                </button>
                <button type="button" role="tab" class="tab" :class="mode === 'text' && 'active'" :aria-selected="mode === 'text'" @click="mode = 'text'">
                    <span class="flex items-center gap-2"><x-icon name="text" :size="16" /> Paste text</span>
                </button>
            </div>

            <div x-show="error" x-cloak class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-500" x-text="error" role="alert"></div>
            @if ($errors->any())
                <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-500" role="alert">
                    @foreach ($errors->all() as $e) <p>{{ $e }}</p> @endforeach
                </div>
            @endif

            {{-- File drop zone --}}
            <div x-show="mode === 'file'" x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-y-3 blur-sm" x-transition:enter-end="opacity-100 translate-y-0 blur-0">
                <label for="audio" @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop.prevent="drop($event)"
                    class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-6 py-14 text-center transition"
                    :class="drag ? 'border-brand bg-brand-soft' : (file ? 'border-emerald-500/50 bg-emerald-500/5' : 'border-line bg-surface hover:border-brand/50')">
                    <span class="grid size-16 place-items-center rounded-2xl"
                        :class="file ? 'bg-emerald-500/15 text-emerald-500' : 'bg-brand-soft text-brand-ink'">
                        <x-icon name="upload" :size="28" />
                    </span>
                    <template x-if="!file">
                        <div>
                            <p class="mt-5 text-lg font-semibold">Drop a file here, or <span class="text-brand-ink underline">browse</span></p>
                            <p class="mt-1 text-sm text-muted">{{ strtoupper(implode(' · ', array_slice($extensions, 0, 9))) }} up to {{ $maxMb }}MB</p>
                        </div>
                    </template>
                    <template x-if="file">
                        <div>
                            <p class="mt-5 text-lg font-semibold break-all" x-text="file.name"></p>
                            <p class="mt-1 text-sm text-muted" x-text="(file.size / 1048576).toFixed(1) + ' MB · click to change'"></p>
                        </div>
                    </template>
                </label>
                <input id="audio" x-ref="audio" name="audio" type="file" class="sr-only"
                    accept="audio/*,video/mp4,video/webm,.{{ implode(',.', $extensions) }}" @change="pick($event.target.files[0])">
            </div>

            {{-- Paste text --}}
            <div x-show="mode === 'text'" x-cloak x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-y-3 blur-sm" x-transition:enter-end="opacity-100 translate-y-0 blur-0">
                <label for="transcript" class="label">Transcript or text</label>
                <textarea id="transcript" name="transcript" rows="12" class="field font-mono text-sm leading-relaxed"
                    placeholder="Paste a lecture transcript, meeting minutes, or any long text (English or বাংলা)…">{{ old('transcript') }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="title" class="label">Title <span class="font-normal text-muted">(optional)</span></label>
                    <input id="title" name="title" value="{{ old('title') }}" class="field" placeholder="AI will suggest one">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button class="btn-primary px-6"><x-icon name="spark" :size="18" /> Generate notes</button>
                <p class="text-sm text-muted">Transcription uses Groq Whisper. Add keys in <a href="{{ route('settings') }}" class="text-brand-ink underline">Settings</a>.</p>
            </div>
        </form>
    </div>
</x-layouts.app>
