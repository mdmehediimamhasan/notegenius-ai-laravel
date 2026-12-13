@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body class="h-full">
    @php
        $nav = [
            ['dashboard', 'Dashboard', 'dashboard'],
            ['notes.create', 'Upload', 'upload'],
            ['notes.record', 'Record', 'mic'],
            ['notes.index', 'My notes', 'notes'],
            ['notes.history', 'History', 'clock'],
            ['settings', 'Settings', 'settings'],
        ];
        $user = auth()->user();
    @endphp

    <div x-data="{ open: false }" class="flex min-h-screen">
        {{-- Mobile overlay --}}
        <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-40 bg-black/60 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-line bg-surface transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex items-center justify-between px-5 py-5">
                <x-logo />
                <button class="grid size-11 place-items-center rounded-xl text-muted lg:hidden" @click="open = false" aria-label="Close menu">
                    <x-icon name="x" />
                </button>
            </div>

            <div class="px-4 pb-3">
                <a href="{{ route('notes.create') }}" class="btn-primary w-full">
                    <x-icon name="plus" :size="18" /> New note
                </a>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3" aria-label="Main">
                @foreach ($nav as [$route, $label, $icon])
                    @php $active = request()->routeIs($route) || ($route === 'notes.index' && request()->routeIs('notes.show')); @endphp
                    <a href="{{ route($route) }}" @class(['nav-link', 'active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$icon" :size="19" /> {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="mx-3 mb-3 rounded-2xl bg-brand-soft p-4">
                <p class="text-sm font-semibold text-ink">NoteGenius Pro</p>
                <p class="mt-1 text-xs leading-relaxed text-muted">Longer recordings, priority AI models and team sharing.</p>
                <a href="{{ route('pricing') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-brand-ink hover:underline">
                    See plans <x-icon name="arrow-right" :size="14" />
                </a>
            </div>

            <div class="flex items-center gap-3 border-t border-line px-4 py-4">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand font-semibold text-white">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                    <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="grid size-10 place-items-center rounded-xl text-muted hover:bg-red-500/10 hover:text-red-500" title="Sign out" aria-label="Sign out">
                        <x-icon name="logout" :size="18" />
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-line bg-bg/85 px-4 py-3 backdrop-blur sm:px-6">
                <button class="grid size-11 place-items-center rounded-xl text-muted hover:bg-surface-2 lg:hidden" @click="open = true" aria-label="Open menu">
                    <x-icon name="menu" />
                </button>
                <form action="{{ route('notes.index') }}" method="GET" class="relative max-w-md flex-1" role="search">
                    <x-icon name="search" :size="18" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
                    <label for="global-search" class="sr-only">Search notes</label>
                    <input id="global-search" name="search" value="{{ request('search') }}" type="search"
                        placeholder="Search your notes…" class="field !py-2 pl-10">
                </form>
                <div class="ml-auto flex items-center gap-1">
                    <button type="button" x-data @click="$store.theme.toggle()" class="grid size-11 place-items-center rounded-xl text-muted hover:bg-surface-2 hover:text-ink" aria-label="Toggle light and dark mode">
                        <span x-show="$store.theme.dark"><x-icon name="sun" :size="19" /></span>
                        <span x-show="!$store.theme.dark" x-cloak><x-icon name="moon" :size="19" /></span>
                    </button>
                </div>
            </header>

            <main class="w-full max-w-[1240px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
