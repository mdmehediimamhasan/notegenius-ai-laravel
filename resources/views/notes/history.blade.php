<x-layouts.app title="History">
    <h1 class="font-display text-3xl font-bold tracking-tight">History</h1>
    <p class="mt-1 text-muted">Everything you have processed, newest first.</p>

    @forelse ($groups as $label => $notes)
        <section class="mt-8">
            <h2 class="mb-3 text-sm font-semibold text-muted">{{ $label }} · {{ $notes->count() }}</h2>
            <ol class="relative ml-5 border-l border-line">
                @foreach ($notes as $note)
                    <li class="relative pb-2 pl-6">
                        <span class="absolute top-6 -left-[5px] size-2.5 rounded-full {{ $note->status === 'completed' ? 'bg-brand-gradient' : ($note->status === 'error' ? 'bg-red-500' : 'bg-muted') }}"></span>
                        <div class="card">
                            <div class="flex items-center gap-3 p-1">
                                <div class="flex-1"><x-note-row :note="$note" /></div>
                                <span class="hidden pr-4 text-sm text-muted tabular-nums md:block">{{ $note->created_at->format('g:i a') }}</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @empty
        <div class="card mt-8 px-6 py-16 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand-ink"><x-icon name="clock" :size="26" /></span>
            <p class="mt-4 text-lg font-semibold">Nothing here yet</p>
            <p class="mt-1 text-muted">Your processed recordings will appear on this timeline.</p>
        </div>
    @endforelse
</x-layouts.app>
