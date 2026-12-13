<x-layouts.public>
    {{-- Hero: the product itself is the picture --}}
    <section class="overflow-hidden">
        <div class="mx-auto grid max-w-[1240px] items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:pt-24 lg:pb-20">
            <div>
                <span class="chip"><span class="rounded-full bg-brand-gradient px-2 py-0.5 text-[11px] font-bold text-white">New</span> Chat with any note, in English or বাংলা</span>
                <h1 class="mt-6 font-display text-[2.6rem] leading-[1.02] font-extrabold sm:text-6xl">
                    Record the lecture. Read the notes. Pass the quiz.
                </h1>
                <p class="mt-5 max-w-xl text-lg text-muted">
                    NoteGenius transcribes any audio or video, writes clean structured notes, and turns them into quizzes and flashcards. In English and বাংলা.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn-primary px-6 text-base">Start free <x-icon name="arrow-right" :size="18" /></a>
                    <a href="{{ route('login') }}" class="btn-ghost px-6 text-base">I have an account</a>
                </div>
                <div class="mt-8 flex flex-wrap gap-2">
                    @foreach (['Whisper transcription', 'Structured notes', 'Quizzes & flashcards', 'MP3 · M4A · WAV · MP4'] as $chip)
                        <span class="chip"><x-icon name="check" :size="13" class="text-emerald-400" /> {{ $chip }}</span>
                    @endforeach
                </div>
            </div>

            {{-- Product mock --}}
            <div class="relative">
                <div class="absolute -inset-6 -z-10 rounded-[2rem] bg-brand/20 blur-3xl" aria-hidden="true"></div>
                <div class="card overflow-hidden shadow-2xl shadow-black/30">
                    <div class="flex items-center gap-3 border-b border-line px-5 py-4">
                        <x-source-icon type="audio" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">Biology 101: How cells make energy</p>
                            <p class="text-xs text-muted">48:12 · Transcribed by Groq Whisper</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 px-5 py-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-gradient text-white"><x-icon name="pause" :size="16" /></span>
                        <div class="eq flex h-10 flex-1 items-center gap-[2px]" aria-hidden="true">
                            @foreach ([30, 50, 70, 45, 85, 60, 95, 75, 40, 65, 90, 55, 35, 70, 80, 50, 60, 40, 75, 55, 30, 65, 45, 80, 50, 35, 60, 40, 55, 30] as $i => $h)
                                <span class="flex-1 rounded-full {{ $i < 12 ? 'bg-brand-gradient' : 'bg-muted/30' }}" style="height: {{ $h }}%; --n: {{ $i }}"></span>
                            @endforeach
                        </div>
                        <span class="text-xs text-muted tabular-nums">19:04</span>
                    </div>
                    <div class="px-5 pb-1">
                        <div class="segmented text-sm font-semibold">
                            <span class="tab active flex items-center">AI notes</span>
                            <span class="tab flex items-center">Transcript</span>
                            <span class="tab hidden items-center sm:flex">Quiz</span>
                        </div>
                    </div>
                    <div class="space-y-3 px-6 py-5 text-[15px]">
                        <p class="font-display text-lg font-bold">Overview</p>
                        <p class="text-muted">Cellular respiration turns glucose into ATP in three stages. Most of the energy comes from the electron transport chain inside the mitochondria.</p>
                        <p class="pt-1 font-display text-lg font-bold">Key takeaways</p>
                        <ul class="space-y-1.5">
                            @foreach (['Glycolysis happens in the cytoplasm and yields 2 ATP', 'The Krebs cycle feeds electrons to NADH and FADH₂', 'Oxidative phosphorylation produces about 34 ATP'] as $point)
                                <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-gradient"></span>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                {{-- Floating glass chips --}}
                <div class="bob glass absolute -bottom-7 -left-5 hidden items-center gap-2.5 !rounded-2xl px-3.5 py-2.5 text-sm sm:flex" aria-hidden="true">
                    <span class="icon-tile size-8 bg-emerald-500/15 text-emerald-400"><x-icon name="check" :size="16" /></span>
                    <span><span class="font-bold">Transcribed</span><br><span class="text-xs text-muted">48 min in 14 s</span></span>
                </div>
                <div class="bob-slow glass absolute -top-9 -right-4 hidden max-w-60 items-start gap-2.5 !rounded-2xl px-3.5 py-3 text-sm sm:flex" aria-hidden="true">
                    <span class="icon-tile size-8 bg-brand-gradient text-white"><x-icon name="chat" :size="15" /></span>
                    <span><span class="font-bold">Ask AI</span><br><span class="text-xs text-muted">“Where is most ATP made?” → Electron transport chain</span></span>
                </div>
                <p class="mt-12 text-center text-xs text-muted">Example note</p>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="relative overflow-hidden bg-animated text-white">
        <div class="mx-auto max-w-[1240px] px-4 py-16 sm:px-6">
            <h2 data-reveal class="font-display text-3xl font-bold tracking-tight sm:text-4xl">From audio to answers in three steps</h2>
            <div class="mt-10 grid gap-8 md:grid-cols-3">
                @foreach ([
                    ['upload', 'Upload or record', 'Drop a file, record from your mic, or paste a transcript you already have.'],
                    ['text', 'Transcribe', 'Whisper large-v3 turns speech into text, with Bangla and English detected automatically.'],
                    ['spark', 'Study', 'Get structured notes, then chat with them, take a quiz, or flip through flashcards.'],
                ] as $i => [$icon, $title, $body])
                    <div data-reveal style="--i: {{ $i }}">
                        <span class="grid size-12 place-items-center rounded-2xl bg-white/15"><x-icon :name="$icon" :size="22" /></span>
                        <h3 class="mt-4 text-xl font-bold">{{ $title }}</h3>
                        <p class="mt-2 text-white/80">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="mx-auto max-w-[1240px] px-4 py-16 sm:px-6">
        <h2 data-reveal class="font-display text-3xl font-bold tracking-tight sm:text-4xl">Everything a study session needs</h2>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['notes', 'Structured notes', 'Overview, key takeaways, detailed sections, action items and open questions, in clean Markdown.'],
                ['chat', 'Ask your notes', 'A chat that answers only from your lecture, so it doesn’t drift into made-up facts.'],
                ['quiz', 'Auto quizzes', 'Ten multiple-choice questions with explanations, scored as you go.'],
                ['cards', 'Flashcards', 'Fifteen cards per deck. Flip with a tap, move with the arrow keys.'],
                ['mic', 'Live recording', 'Record in the browser with live captions as a backup transcript.'],
                ['download', 'Export anywhere', 'Download Markdown or save a clean PDF straight from the note.'],
            ] as [$icon, $title, $body])
                <div data-reveal class="card card-hover p-6" style="--i: {{ $loop->index % 3 }}">
                    <span class="icon-tile size-12 bg-brand-gradient text-white shadow-lg shadow-violet-500/30"><x-icon :name="$icon" :size="20" /></span>
                    <h3 class="mt-4 text-lg font-bold">{{ $title }}</h3>
                    <p class="mt-1.5 text-muted">{{ $body }}</p>
                </div>
            @endforeach
        </div>
        <div data-reveal class="glass mt-12 flex flex-wrap items-center justify-between gap-4 p-8 sm:p-10">
            <p class="font-display text-2xl font-bold">Your next lecture could already be notes.</p>
            <a href="{{ route('register') }}" class="btn-primary px-6 text-base">Create a free account</a>
        </div>
    </section>
</x-layouts.public>
