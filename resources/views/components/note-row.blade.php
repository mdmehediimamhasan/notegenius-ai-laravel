@props(['note'])
<a href="{{ route('notes.show', $note) }}"
    class="group flex items-center gap-4 rounded-2xl p-3 transition hover:bg-surface-2">
    <x-source-icon :type="$note->source_type" style="view-transition-name: note-icon-{{ $note->id }}" />
    <div class="min-w-0 flex-1">
        <p class="truncate font-semibold text-ink" style="view-transition-name: note-title-{{ $note->id }}">{{ $note->title }}</p>
        <p class="truncate text-sm text-muted">{{ $note->excerpt(90) ?: 'No content yet' }}</p>
    </div>
    <div class="hidden shrink-0 text-right sm:block">
        <x-status-badge :note="$note" />
        <p class="mt-1 text-xs text-muted">{{ $note->created_at->diffForHumans() }}</p>
    </div>
    <x-icon name="arrow-right" :size="16" class="text-muted opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
</a>
