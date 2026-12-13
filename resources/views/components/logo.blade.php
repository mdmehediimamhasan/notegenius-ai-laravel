<a href="{{ auth()->check() ? route('dashboard') : route('home') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2.5']) }}>
    <span class="grid size-9 place-items-center rounded-xl bg-brand-gradient text-white">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M4 10v4M8 7v10M12 4v16M16 8v8M20 11v2" />
        </svg>
    </span>
    <span class="font-display text-lg font-bold tracking-tight text-ink">NoteGenius</span>
</a>
