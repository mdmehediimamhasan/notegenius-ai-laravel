<x-layouts.public title="Pricing">
    <section class="mx-auto max-w-[1240px] px-4 py-16 sm:px-6">
        <h1 class="font-display text-4xl font-bold tracking-tight sm:text-5xl">Simple plans</h1>
        <p class="mt-3 max-w-xl text-lg text-muted">Start free with your own AI keys. Paid plans are not open yet.</p>

        <div class="mt-10 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['Free', '$0', 'For trying it out', ['Unlimited notes with your own keys', '25MB per upload', 'Quizzes, flashcards and chat', 'Markdown and PDF export'], true],
                ['Pro', '$9', 'per month, for heavy users', ['Server AI keys included', '200MB uploads, 3-hour recordings', 'Priority models', 'Everything in Free'], false],
                ['Team', '$29', 'per month, up to 10 people', ['Shared workspaces', 'Team note libraries', 'Admin controls', 'Everything in Pro'], false],
            ] as [$name, $price, $sub, $features, $available])
                <div @class(['card flex flex-col p-6', '!border-brand ring-1 ring-brand' => $name === 'Pro'])>
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-xl font-bold">{{ $name }}</h2>
                        @unless ($available) <span class="badge border-line text-muted">Coming soon</span> @endunless
                    </div>
                    <p class="mt-4"><span class="font-display text-4xl font-bold">{{ $price }}</span> <span class="text-sm text-muted">{{ $sub }}</span></p>
                    <ul class="mt-6 space-y-2.5">
                        @foreach ($features as $f)
                            <li class="flex gap-2.5"><x-icon name="check" :size="18" class="mt-0.5 text-brand-ink" /> {{ $f }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-auto pt-8">
                        @if ($available)
                            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="btn-primary w-full">{{ auth()->check() ? 'Your current plan' : 'Start free' }}</a>
                        @else
                            <button class="btn-ghost w-full" disabled>Not available yet</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.public>
