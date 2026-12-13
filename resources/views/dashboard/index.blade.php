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
            <span class="chip"><span class="size-1.5 rounded-full bg-emerald-400 shadow-[0_0_8px] shadow-emerald-400"></span>{{ now()->format('l, j F') }}</span>
            <h1 class="mt-3 font-display text-3xl font-extrabold sm:text-[2.6rem] sm:leading-[1.05]">{{ $greeting }}, {{ $firstName }}</h1>
            <p class="mt-1.5 text-muted">Here is what’s happening in your study space.</p>
        </div>
    </div>

    {{-- Bento grid --}}
    <div class="mt-8 grid auto-rows-[minmax(9.5rem,auto)] grid-cols-2 gap-4 lg:grid-cols-12">

        {{-- Hero tile --}}
        <a href="{{ route('notes.create') }}" class="rise group relative col-span-2 overflow-hidden rounded-[1.75rem] bg-animated p-7 text-white shadow-[0_30px_60px_-30px_rgb(124_58_237/0.9)] lg:col-span-8 lg:row-span-2 lg:p-9">
            <div class="bob-slow absolute -top-24 -right-16 size-80 rounded-full bg-white/10" aria-hidden="true"></div>
            <div class="bob absolute -right-10 -bottom-32 size-72 rounded-full bg-cyan-300/20" aria-hidden="true"></div>
            <div class="relative flex h-full flex-col">
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold backdrop-blur"><x-icon name="spark" :size="14" /> AI note studio</span>
                <h2 class="mt-5 max-w-md font-display text-3xl leading-[1.08] font-extrabold sm:text-4xl">Turn any recording into study notes</h2>
                <p class="mt-3 max-w-sm text-white/80">Drop an MP3, M4A, WAV or video. Transcript, notes, quiz and flashcards in about a minute.</p>
                <div class="mt-auto flex flex-wrap items-end justify-between gap-6 pt-8">
                    <span class="inline-flex min-h-12 items-center gap-2 rounded-full bg-white px-6 text-sm font-bold text-violet-700 shadow-lg transition group-hover:gap-3">
                        Start a new note <x-icon name="arrow-right" :size="16" />
                    </span>
                    <div class="eq flex h-20 items-center gap-1.5" aria-hidden="true">
                        @foreach ([30, 55, 40, 80, 62, 100, 72, 48, 88, 58, 36, 70, 52, 92, 64, 40, 75, 45] as $h)
                            <span class="w-1.5 rounded-full bg-white/50" style="height: {{ $h }}%; --n: {{ $loop->index }}"></span>
                        @endforeach
                    </div>
                </div>
            </div>
        </a>

        {{-- Total notes --}}
        <div class="rise card col-span-2 flex flex-col p-6 lg:col-span-4" style="--i: 1">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-muted">Total notes</p>
                <span class="icon-tile size-9 bg-brand-soft text-brand-ink"><x-icon name="notes" :size="17" /></span>
            </div>
            <p class="mt-3 font-display text-5xl font-extrabold tabular-nums" x-data x-countup="{{ $stats['total']['count'] }}">{{ number_format($stats['total']['count']) }}</p>
            <p class="mt-auto pt-2 text-sm"><span class="font-semibold text-emerald-400">{{ $stats['total']['growth'] }}</span></p>
        </div>

        {{-- Quick actions --}}
        <a href="{{ route('notes.record') }}" class="rise card card-hover group col-span-1 flex flex-col p-5 lg:col-span-2" style="--i: 2">
            <span class="icon-tile size-11 bg-rose-500/15 text-rose-400 transition group-hover:scale-110"><x-icon name="mic" :size="20" /></span>
            <p class="mt-auto pt-4 font-bold">Record</p>
            <p class="text-xs text-muted">Live from your mic</p>
        </a>
        <a href="{{ route('notes.create') }}?mode=text" class="rise card card-hover group col-span-1 flex flex-col p-5 lg:col-span-2" style="--i: 3">
            <span class="icon-tile size-11 bg-emerald-500/15 text-emerald-400 transition group-hover:scale-110"><x-icon name="text" :size="20" /></span>
            <p class="mt-auto pt-4 font-bold">Paste text</p>
            <p class="text-xs text-muted">Skip transcription</p>
        </a>

        {{-- Recent notes --}}
        <div class="rise card col-span-2 p-3 sm:p-4 lg:col-span-7 lg:row-span-2" style="--i: 4">
            <div class="flex items-center justify-between px-2 pt-1 pb-2">
                <h2 class="font-display text-lg font-bold">Recent notes</h2>
                <a href="{{ route('notes.index') }}" class="chip hover:text-ink">View all <x-icon name="arrow-right" :size="13" /></a>
            </div>
            @forelse ($recentNotes as $note)
                <x-note-row :note="$note" />
            @empty
                <div class="px-4 py-12 text-center">
                    <span class="icon-tile mx-auto size-14 bg-brand-soft text-brand-ink"><x-icon name="notes" :size="26" /></span>
                    <p class="mt-4 font-semibold">No notes yet</p>
                    <p class="mt-1 text-sm text-muted">Upload a lecture or record a meeting to create your first one.</p>
                    <a href="{{ route('notes.create') }}" class="btn-primary mt-5">Create a note</a>
                </div>
            @endforelse
        </div>

        {{-- Activity: one series, notes per day --}}
        <div class="rise card col-span-2 p-6 lg:col-span-5" style="--i: 5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold">{{ $weekTotal }} {{ Str::plural('note', $weekTotal) }} this week</h2>
                    <p class="text-sm text-muted">Notes created per day</p>
                </div>
                <span class="chip">7 days</span>
            </div>
            <div class="mt-6 flex h-36 items-end gap-2.5" role="img"
                aria-label="Notes per day: {{ collect($activity)->map(fn ($d) => $d['label'].' '.$d['count'])->implode(', ') }}">
                @foreach ($activity as $day)
                    <div class="group relative flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <div class="pointer-events-none absolute -top-2 z-10 -translate-y-full rounded-full border border-line bg-solid px-2.5 py-1 text-xs whitespace-nowrap opacity-0 shadow-lg transition group-hover:opacity-100">
                            <span class="font-bold">{{ $day['count'] }}</span> · {{ $day['label'] }}
                        </div>
                        <div class="relative w-full max-w-9 flex-1">
                            <div class="absolute inset-0 rounded-full bg-surface-2"></div>
                            <div class="grow-bar absolute inset-x-0 bottom-0 rounded-full bg-brand-gradient transition group-hover:brightness-125"
                                style="--i: {{ $loop->index }}; --h: {{ $day['count'] ? max(8, $day['count'] / $maxDay * 100) : 0 }}%"></div>
                        </div>
                        <span class="text-xs text-muted">{{ mb_substr($day['label'], 0, 2) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Small stats --}}
        <div class="col-span-2 grid grid-cols-2 gap-4 lg:col-span-5">
            @foreach ([
                ['Audio files', $stats['audio']['count'], 'music', 'bg-violet-500/15 text-violet-400'],
                ['Recordings', $stats['recording']['count'], 'mic', 'bg-rose-500/15 text-rose-400'],
                ['Quizzes', $stats['quizzes'], 'quiz', 'bg-amber-500/15 text-amber-400'],
                ['Minutes processed', $stats['minutes'], 'clock', 'bg-cyan-500/15 text-cyan-400'],
            ] as [$label, $value, $icon, $tone])
                <div class="rise card card-hover flex items-center gap-3 p-4" style="--i: {{ 6 + $loop->index }}">
                    <span class="icon-tile size-11 {{ $tone }}"><x-icon :name="$icon" :size="19" /></span>
                    <div class="min-w-0">
                        <p class="font-display text-2xl leading-none font-extrabold tabular-nums" x-data x-countup="{{ $value }}">{{ number_format($value) }}</p>
                        <p class="mt-1 truncate text-xs text-muted">{{ $label }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>
