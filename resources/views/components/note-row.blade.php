@props(['note'])
<a href="{{ route('notes.show', $note) }}"
    class="group flex items-center gap-4 rounded-xl p-3 transition hover:bg-surface-2">
    <x-source-icon :type="$note->source_type" />
    <div class="min-w-0 flex-1">
        <p class="truncate font-semibold text-ink group-hover:text-brand-ink">{{ $note->title }}</p>
        <p class="truncate text-sm text-muted">{{ $note->excerpt(90) ?: 'No content yet' }}</p>
    </div>
    <div class="hidden shrink-0 text-right sm:block">
        <x-status-badge :note="$note" />
        <p class="mt-1 text-xs text-muted">{{ $note->created_at->diffForHumans() }}</p>
    </div>
</a>
