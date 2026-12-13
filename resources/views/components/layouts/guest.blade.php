@props(['title' => null, 'heading', 'subheading' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body>
    <x-ambient />
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        {{-- Brand panel --}}
        <section class="relative m-3 hidden overflow-hidden rounded-[2rem] bg-animated p-12 text-white lg:flex lg:flex-col">
            <div class="absolute -top-24 -right-24 size-96 rounded-full bg-white/10" aria-hidden="true"></div>
            <div class="absolute -bottom-32 -left-20 size-80 rounded-full bg-cyan-300/20" aria-hidden="true"></div>
            <a href="{{ route('home') }}" class="relative flex items-center gap-2.5 font-display text-lg font-bold">
                <span class="grid size-9 place-items-center rounded-xl bg-white/15">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 10v4M8 7v10M12 4v16M16 8v8M20 11v2" /></svg>
                </span>
                NoteGenius
            </a>
            <div class="relative my-auto max-w-md">
                <h2 class="font-display text-[2.6rem] leading-[1.05] font-extrabold">An hour of lecture becomes five minutes of reading.</h2>
                <p class="mt-4 text-lg text-white/80">Upload or record audio. NoteGenius transcribes it, writes structured notes, and builds a quiz so you can check what stuck.</p>
                <div class="eq mt-10 flex h-24 items-center gap-1.5" aria-hidden="true">
                    @foreach ([30, 55, 40, 80, 62, 95, 70, 45, 85, 60, 35, 75, 50, 90, 65, 40, 70, 30, 55, 45, 80, 35] as $h)
                        <span class="w-2 rounded-full bg-white/70" style="height: {{ $h }}%; --n: {{ $loop->index }}"></span>
                    @endforeach
                </div>
            </div>
            <p class="relative text-sm text-white/70">Works in English and বাংলা.</p>
        </section>

        {{-- Form --}}
        <main class="flex items-center justify-center px-4 py-12 sm:px-8">
            <div class="rise glass vt-page w-full max-w-md p-7 sm:p-9">
                <x-logo class="mb-10 lg:hidden" />
                <h1 class="font-display text-3xl font-bold tracking-tight">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="mt-2 text-muted">{{ $subheading }}</p>
                @endif
                <div class="mt-8">
                    <x-flash />
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
</body>
</html>
