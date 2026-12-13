@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body class="h-full">
    <x-ambient />
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <filter id="liquid-refract" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feTurbulence type="fractalNoise" baseFrequency="0.006 0.011" numOctaves="2" seed="7" result="noise" />
            <feGaussianBlur in="noise" stdDeviation="2.5" result="soft" />
            <feDisplacementMap in="SourceGraphic" in2="soft" scale="34" xChannelSelector="R" yChannelSelector="G" />
        </filter>
    </svg>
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
        $noteCount = $user->notes()->count();
    @endphp

    <div x-data="{ open: false }" class="flex min-h-screen">
        {{-- Mobile overlay --}}
        <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"></div>

        {{-- Floating glass sidebar --}}
        <aside :class="open ? 'translate-x-0' : '-translate-x-[110%]'"
            class="liquid liquid-strong vt-sidebar fixed inset-y-3 left-3 z-50 flex w-[260px] flex-col !rounded-[1.75rem] transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]
                max-lg:!bg-solid/90 lg:sticky lg:top-3 lg:h-[calc(100vh-1.5rem)] lg:translate-x-0">
            <div class="flex items-center justify-between px-5 pt-5 pb-4">
                <x-logo />
                <button class="grid size-10 place-items-center rounded-full text-muted hover:bg-surface-2 lg:hidden" @click="open = false" aria-label="Close menu">
                    <x-icon name="x" />
                </button>
            </div>

            <div class="px-4 pb-4">
                <a href="{{ route('notes.create') }}" class="btn-primary w-full">
                    <x-icon name="plus" :size="18" /> New note
                </a>
            </div>

            <p class="px-6 pb-2 text-xs font-semibold text-muted/80">Workspace</p>
            <nav class="flex-1 space-y-1 overflow-y-auto px-4" aria-label="Main">
                @foreach ($nav as [$route, $label, $icon])
                    @php $active = request()->routeIs($route) || ($route === 'notes.index' && request()->routeIs('notes.show')); @endphp
                    <a href="{{ route($route) }}" @class(['nav-link', 'active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$icon" :size="19" /> {{ $label }}
                        @if ($route === 'notes.index' && $noteCount)
                            <span class="ml-auto rounded-full bg-surface-2 px-2 py-0.5 text-xs text-muted tabular-nums">{{ $noteCount }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="relative mx-4 mb-3 overflow-hidden rounded-3xl border border-white/10 bg-brand-gradient p-4 text-white">
                <div class="absolute -top-8 -right-8 size-28 rounded-full bg-white/15" aria-hidden="true"></div>
                <div class="absolute -right-2 -bottom-10 size-20 rounded-full bg-cyan-300/25" aria-hidden="true"></div>
                <p class="relative flex items-center gap-1.5 text-sm font-bold"><x-icon name="spark" :size="16" /> NoteGenius Pro</p>
                <p class="relative mt-1 text-xs leading-relaxed text-white/80">Longer recordings, priority models and team sharing.</p>
                <a href="{{ route('pricing') }}" class="relative mt-3 inline-flex min-h-9 items-center gap-1 rounded-full bg-white px-3.5 text-xs font-bold text-violet-700">
                    See plans <x-icon name="arrow-right" :size="13" />
                </a>
            </div>

            <div class="flex items-center gap-3 border-t border-line px-4 py-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-gradient font-bold text-white ring-2 ring-white/10">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                    <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="grid size-10 place-items-center rounded-full text-muted hover:bg-red-500/10 hover:text-red-500" title="Sign out" aria-label="Sign out">
                        <x-icon name="logout" :size="18" />
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="vt-topbar sticky top-0 z-30 px-3 pt-3 sm:px-5">
                <div class="glass liquid-strong flex items-center gap-3 !rounded-full px-2 py-2 sm:px-3">
                    <button class="grid size-10 place-items-center rounded-full text-muted hover:bg-surface-2 lg:hidden" @click="open = true" aria-label="Open menu">
                        <x-icon name="menu" />
                    </button>
                    <form action="{{ route('notes.index') }}" method="GET" class="relative max-w-md flex-1" role="search">
                        <x-icon name="search" :size="18" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-muted" />
                        <label for="global-search" class="sr-only">Search notes</label>
                        <input id="global-search" name="search" value="{{ request('search') }}" type="search"
                            placeholder="Search your notes…" class="field !rounded-full !border-transparent !py-2 pl-11">
                    </form>
                    <div class="ml-auto flex items-center gap-1.5">
                        <a href="{{ route('notes.record') }}" class="hidden min-h-10 items-center gap-2 rounded-full px-3 text-sm font-semibold text-muted hover:bg-surface-2 hover:text-ink sm:inline-flex">
                            <span class="size-2 rounded-full bg-rose-500 shadow-[0_0_10px] shadow-rose-500"></span> Record
                        </a>
                        <button type="button" x-data @click="$store.theme.toggle($event)" class="grid size-10 place-items-center rounded-full text-muted hover:bg-surface-2 hover:text-ink" aria-label="Toggle light and dark mode">
                            <span x-show="$store.theme.dark"><x-icon name="sun" :size="19" /></span>
                            <span x-show="!$store.theme.dark" x-cloak><x-icon name="moon" :size="19" /></span>
                        </button>
                        <a href="{{ route('settings') }}" class="grid size-10 place-items-center rounded-full bg-brand-gradient text-sm font-bold text-white" aria-label="Account settings">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </a>
                    </div>
                </div>
            </header>

            <main class="vt-page w-full max-w-[1280px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
