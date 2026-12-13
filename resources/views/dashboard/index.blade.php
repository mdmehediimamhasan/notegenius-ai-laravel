<x-layouts.app title="Dashboard">
    @php
        $firstName = explode(' ', auth()->user()->name)[0];
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $maxDay = max(1, collect($activity)->max('count'));
        $weekTotal = collect($activity)->sum('count');
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-muted">{{ now()->format('l, j F') }}</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ $greeting }}, {{ $firstName }}</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('notes.record') }}" class="btn-ghost"><x-icon name="mic" :size="18" /> Record</a>
            <a href="{{ route('notes.create') }}" class="btn-primary"><x-icon name="upload" :size="18" /> Upload audio</a>
        </div>
    </div>

    {{-- Quick start: the main thing people come here to do --}}
    <section class="mt-8 grid gap-4 md:grid-cols-3">
        <a href="{{ route('notes.create') }}" class="group relative overflow-hidden rounded-2xl bg-brand p-6 text-white md:col-span-2">
            <div class="relative z-10 max-w-sm">
                <h2 class="font-display text-2xl font-bold leading-tight">Turn a recording into study notes</h2>
                <p class="mt-2 text-white/80">Drop an MP3, M4A, WAV or video file. Transcript, notes, quiz and flashcards in about a minute.</p>
                <span class="mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-violet-700 transition group-hover:gap-3">
                    Start a new note <x-icon name="arrow-right" :size="16" />
                </span>
            </div>
            <div class="absolute inset-y-0 right-0 hidden w-1/2 items-center justify-end gap-1.5 pr-8 sm:flex" aria-hidden="true">
                @foreach ([35, 60, 45, 85, 65, 100, 72, 50, 88, 58, 38, 70, 52, 92, 64, 42] as $h)
                    <span class="w-2 rounded-full bg-white/30" style="height: {{ $h * 0.7 }}%"></span>
                @endforeach
            </div>
        </a>
        <a href="{{ route('notes.create') }}?mode=text" class="card group flex flex-col p-6 transition hover:border-brand/40">
            <span class="grid size-10 place-items-center rounded-xl bg-emerald-500/15 text-emerald-500"><x-icon name="text" :size="18" /></span>
            <h2 class="mt-4 font-display text-lg font-bold">Paste a transcript</h2>
            <p class="mt-1 text-sm text-muted">Already have text from Zoom, YouTube or a document? Skip transcription.</p>
            <span class="mt-auto pt-4 text-sm font-semibold text-brand-ink group-hover:underline">Paste text</span>
        </a>
    </section>

    {{-- Key figures --}}
    <section class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Your numbers">
        @foreach ([
            ['Total notes', $stats['total']['count'], $stats['total']['growth']],
            ['Uploaded audio', $stats['audio']['count'], $stats['audio']['growth']],
            ['Live recordings', $stats['recording']['count'], $stats['recording']['growth']],
            ['Quizzes taken', $stats['quizzes'], $stats['minutes'].' min of audio processed'],
        ] as [$label, $value, $sub])
            <div class="card p-5">
                <p class="text-sm text-muted">{{ $label }}</p>
                <p class="mt-2 font-display text-3xl font-bold tabular-nums">{{ number_format($value) }}</p>
                <p class="mt-1 text-xs text-muted">{{ $sub }}</p>
            </div>
        @endforeach
    </section>

    <section class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        {{-- Recent notes --}}
        <div class="card p-3 sm:p-4">
            <div class="flex items-center justify-between px-2 pb-2">
                <h2 class="font-display text-lg font-bold">Recent notes</h2>
                <a href="{{ route('notes.index') }}" class="text-sm font-semibold text-brand-ink hover:underline">View all</a>
            </div>
            @forelse ($recentNotes as $note)
                <x-note-row :note="$note" />
            @empty
                <div class="px-4 py-12 text-center">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand-ink"><x-icon name="notes" :size="26" /></span>
                    <p class="mt-4 font-semibold">No notes yet</p>
                    <p class="mt-1 text-sm text-muted">Upload a lecture or record a meeting to create your first one.</p>
                    <a href="{{ route('notes.create') }}" class="btn-primary mt-5">Create a note</a>
                </div>
            @endforelse
        </div>

        {{-- Activity: one series, notes per day --}}
        <div class="card p-5">
            <h2 class="font-display text-lg font-bold">
                {{ $weekTotal }} {{ Str::plural('note', $weekTotal) }} in the last 7 days
            </h2>
            <p class="text-sm text-muted">Notes created per day</p>
            <div class="mt-6 flex h-44 items-end gap-2 border-b border-line" role="img"
                aria-label="Notes per day: {{ collect($activity)->map(fn ($d) => $d['label'].' '.$d['count'])->implode(', ') }}">
                @foreach ($activity as $day)
                    <div class="group relative flex h-full flex-1 items-end justify-center">
                        <div class="pointer-events-none absolute -top-1 z-10 -translate-y-full rounded-lg border border-line bg-surface-2 px-2 py-1 text-xs whitespace-nowrap opacity-0 shadow-lg transition group-hover:opacity-100">
                            <span class="font-semibold">{{ $day['count'] }}</span> {{ Str::plural('note', $day['count']) }} · {{ $day['label'] }}
                        </div>
                        <div class="w-full max-w-7 rounded-t bg-brand transition group-hover:brightness-125"
                            style="height: {{ $day['count'] ? max(4, $day['count'] / $maxDay * 100) : 0 }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-2 text-center text-xs text-muted">
                @foreach ($activity as $day)
                    <span class="flex-1">{{ $day['label'] }}</span>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.app>
