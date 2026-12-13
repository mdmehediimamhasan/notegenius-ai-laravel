<x-layouts.app title="My notes">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-3xl font-bold tracking-tight">My notes</h1>
            <p class="mt-1 text-muted">{{ $notes->total() }} {{ Str::plural('note', $notes->total()) }}{{ ($filters['search'] ?? null) ? ' matching “'.$filters['search'].'”' : '' }}</p>
        </div>
        <a href="{{ route('notes.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> New note</a>
    </div>

    {{-- Filters in one row --}}
    <form method="GET" class="mt-6 flex flex-wrap gap-3" x-data @change="$el.submit()">
        <div class="relative min-w-56 flex-1">
            <x-icon name="search" :size="18" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
            <label for="search" class="sr-only">Search</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search titles, transcripts and notes" class="field pl-10">
        </div>
        <label for="source_type" class="sr-only">Type</label>
        <select id="source_type" name="source_type" class="field !w-auto">
            <option value="">All types</option>
            @foreach (['audio' => 'Audio', 'video' => 'Video', 'recording' => 'Recordings', 'text' => 'Text'] as $v => $l)
                <option value="{{ $v }}" @selected(($filters['source_type'] ?? '') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="field !w-auto">
            <option value="">Any status</option>
            @foreach (['completed', 'error', 'pending'] as $s)
                <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <label for="sort" class="sr-only">Sort</label>
        <select id="sort" name="sort" class="field !w-auto">
            <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest first</option>
            <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
            <option value="title" @selected(($filters['sort'] ?? '') === 'title')>Title A–Z</option>
        </select>
        @if (array_filter($filters))
            <a href="{{ route('notes.index') }}" class="btn-ghost">Clear</a>
        @endif
    </form>

    @if ($notes->isEmpty())
        <div class="card mt-6 px-6 py-16 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand-ink"><x-icon name="notes" :size="26" /></span>
            <p class="mt-4 text-lg font-semibold">{{ array_filter($filters) ? 'No notes match these filters' : 'Your notes will live here' }}</p>
            <p class="mt-1 text-muted">{{ array_filter($filters) ? 'Try a different search or clear the filters.' : 'Upload a lecture or record a meeting to get started.' }}</p>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($notes as $note)
                <article class="rise card card-hover group relative flex flex-col overflow-hidden p-5" style="--i: {{ $loop->index }}">
                    <div class="flex items-start justify-between gap-3">
                        <x-source-icon :type="$note->source_type" style="view-transition-name: note-icon-{{ $note->id }}" />
                        <x-status-badge :note="$note" />
                    </div>
                    <h2 class="mt-4 line-clamp-2 font-display text-lg leading-snug font-bold">
                        <a href="{{ route('notes.show', $note) }}" class="after:absolute after:inset-0" style="view-transition-name: note-title-{{ $note->id }}">{{ $note->title }}</a>
                    </h2>
                    <p class="mt-2 line-clamp-3 text-sm text-muted">{{ $note->excerpt(180) ?: 'No content yet.' }}</p>
                    <div class="mt-auto flex items-center gap-3 pt-4 text-xs text-muted">
                        <span>{{ $note->created_at->format('j M Y') }}</span>
                        @if ($note->duration) <span>{{ $note->formattedDuration() }}</span> @endif
                        <span class="ml-auto flex items-center gap-3">
                            <span class="flex items-center gap-1" title="Chat messages"><x-icon name="chat" :size="14" /> {{ $note->chat_messages_count }}</span>
                            <span class="flex items-center gap-1" title="Quizzes"><x-icon name="quiz" :size="14" /> {{ $note->quizzes_count }}</span>
                        </span>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $notes->links() }}</div>
    @endif
</x-layouts.app>
