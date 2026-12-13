@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body>
    <x-ambient />
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <filter id="liquid-refract" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feTurbulence type="fractalNoise" baseFrequency="0.006 0.011" numOctaves="2" seed="7" result="noise" />
            <feGaussianBlur in="noise" stdDeviation="2.5" result="soft" />
            <feDisplacementMap in="SourceGraphic" in2="soft" scale="34" xChannelSelector="R" yChannelSelector="G" />
        </filter>
    </svg>
    <header class="vt-topbar sticky top-0 z-40 px-3 pt-3">
        <div class="glass liquid-strong mx-auto flex max-w-[1240px] items-center gap-6 !rounded-full py-2 pr-2 pl-5">
            <x-logo />
            <nav class="ml-auto hidden items-center gap-6 text-sm font-medium text-muted md:flex">
                <a href="{{ route('home') }}#how" class="hover:text-ink">How it works</a>
                <a href="{{ route('home') }}#features" class="hover:text-ink">Features</a>
                <a href="{{ route('pricing') }}" class="hover:text-ink">Pricing</a>
            </nav>
            <div class="ml-auto flex items-center gap-2 md:ml-0">
                <button type="button" x-data @click="$store.theme.toggle($event)" class="grid size-11 place-items-center rounded-xl text-muted hover:bg-surface-2" aria-label="Toggle light and dark mode">
                    <span x-show="$store.theme.dark"><x-icon name="sun" :size="19" /></span>
                    <span x-show="!$store.theme.dark" x-cloak><x-icon name="moon" :size="19" /></span>
                </button>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary">Open dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost hidden sm:inline-flex">Sign in</a>
                    <a href="{{ route('register') }}" class="btn-primary">Get started</a>
                @endauth
            </div>
        </div>
    </header>

    <div class="vt-page">
    {{ $slot }}
    </div>

    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-[1240px] flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm text-muted sm:px-6">
            <x-logo />
            <p>Built with Laravel · Transcription by Groq Whisper · Notes by Groq, Gemini, OpenRouter or Mistral</p>
        </div>
    </footer>
</body>
</html>
