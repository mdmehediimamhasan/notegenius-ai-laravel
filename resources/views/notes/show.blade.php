<x-layouts.app :title="$note->title">
    @php
        $mcqs = $note->quizzes->where('quiz_type', 'mcq')->values();
        $decks = $note->quizzes->where('quiz_type', 'flashcard')->values();
        $tabs = [
            'notes' => ['AI notes', 'spark'],
            'transcript' => ['Transcript', 'text'],
            'quiz' => ['Quiz', 'quiz'],
            'flashcards' => ['Flashcards', 'cards'],
        ];
        $openChat = $tab === 'chat';
        $tab = array_key_exists($tab, $tabs) ? $tab : 'notes';
        $chatHistory = $note->chatMessages->map(fn ($m) => [
            'role' => $m->role,
            'html' => (string) Str::markdown($m->content, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
        ]);
    @endphp

    <div x-data="{ tab: '{{ $tab }}', editingTitle: false, chatOpen: {{ $openChat ? 'true' : 'false' }} }"
        x-init="$watch('tab', t => history.replaceState(null, '', '?tab=' + t))">

        <a href="{{ route('notes.index') }}" class="no-print inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink">
            <x-icon name="arrow-left" :size="16" /> All notes
        </a>

        {{-- Header --}}
        <div class="mt-4 flex flex-wrap items-start gap-4">
            <x-source-icon :type="$note->source_type" class="!size-12" style="view-transition-name: note-icon-{{ $note->id }}" />
            <div class="min-w-0 flex-1">
                <div x-show="!editingTitle" class="flex items-start gap-2">
                    <h1 class="font-display text-2xl leading-tight font-bold tracking-tight sm:text-3xl" style="view-transition-name: note-title-{{ $note->id }}">{{ $note->title }}</h1>
                    <button @click="editingTitle = true; $nextTick(() => $refs.title.focus())" class="no-print mt-1 grid size-9 shrink-0 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-ink" aria-label="Rename note">
                        <x-icon name="edit" :size="16" />
                    </button>
                </div>
                <form x-show="editingTitle" x-cloak method="POST" action="{{ route('notes.update', $note) }}" class="flex gap-2">
                    @csrf @method('PATCH')
                    <label for="note-title" class="sr-only">Title</label>
                    <input id="note-title" x-ref="title" name="title" value="{{ $note->title }}" class="field" required maxlength="180" @keydown.escape="editingTitle = false">
                    <button class="btn-primary">Save</button>
                    <button type="button" class="btn-ghost" @click="editingTitle = false">Cancel</button>
                </form>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                    <x-status-badge :note="$note" />
                    <span>{{ $note->created_at->format('j M Y, g:i a') }}</span>
                    @if ($note->duration) <span>· {{ $note->formattedDuration() }}</span> @endif
                    @if ($note->generated_by) <span>· Notes by {{ $note->generated_by }}</span> @endif
                </div>
            </div>

            <div class="no-print flex flex-wrap gap-2">
                <form method="POST" action="{{ route('notes.regenerate', $note) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button class="btn-ghost" :disabled="busy">
                        <span :class="busy && 'animate-spin'"><x-icon name="refresh" :size="17" /></span>
                        <span x-text="busy ? 'Working…' : '{{ $note->status === 'error' ? 'Retry' : 'Regenerate' }}'"></span>
                    </button>
                </form>
                <a href="{{ route('notes.download', $note) }}" data-no-prefetch class="btn-ghost" title="Download Markdown"><x-icon name="download" :size="17" /> .md</a>
                <button onclick="window.print()" class="btn-ghost" title="Print or save as PDF"><x-icon name="printer" :size="17" /> PDF</button>
                <form method="POST" action="{{ route('notes.destroy', $note) }}" onsubmit="return confirm('Delete this note, its chat and quizzes? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button class="btn-danger" aria-label="Delete note"><x-icon name="trash" :size="17" /></button>
                </form>
            </div>
        </div>

        @if ($note->status === 'error')
            <div class="mt-6 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-500" role="alert">
                <p class="font-semibold">Processing failed</p>
                <p class="mt-0.5">{{ $note->error_message }}</p>
            </div>
        @endif

        {{-- Audio player --}}
        @if ($note->audioUrl())
            <div class="no-print card mt-6 p-4" x-data="player('{{ $note->audioUrl() }}', {{ (int) ($note->duration ?? 0) }}, '{{ route('notes.update', $note) }}')">
                <audio x-ref="audio" :src="src" preload="metadata" @timeupdate="tick" @loadedmetadata="loaded" @ended="playing = false" class="hidden"></audio>
                <div class="flex items-center gap-4">
                    <button @click="toggle()" class="grid size-12 shrink-0 place-items-center rounded-full bg-brand-gradient text-white" :aria-label="playing ? 'Pause' : 'Play'">
                        <template x-if="!playing"><x-icon name="play" :size="20" /></template>
                        <template x-if="playing"><x-icon name="pause" :size="20" /></template>
                    </button>
                    <div class="flex h-12 flex-1 cursor-pointer items-center gap-[2px]" @click="seek($event)" role="slider" aria-label="Seek" :aria-valuenow="Math.round(current)" aria-valuemin="0" :aria-valuemax="Math.round(duration)" tabindex="0"
                        @keydown.right="nudge(5)" @keydown.left="nudge(-5)">
                        <template x-for="(h, i) in shape" :key="i">
                            <span class="flex-1 rounded-full transition-colors" :style="`height:${h}%`"
                                :class="i / shape.length < current / (duration || 1) ? 'bg-brand-gradient' : 'bg-muted/30'"></span>
                        </template>
                    </div>
                    <span class="w-24 shrink-0 text-right text-sm text-muted tabular-nums" x-text="fmt(current) + ' / ' + fmt(duration)"></span>
                    <select x-model.number="rate" @change="$refs.audio.playbackRate = rate" class="field !w-auto !py-1.5 text-sm" aria-label="Playback speed">
                        <option value="0.75">0.75×</option><option value="1">1×</option><option value="1.25">1.25×</option><option value="1.5">1.5×</option><option value="2">2×</option>
                    </select>
                </div>
            </div>
        @endif

        <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="min-w-0">
        {{-- Tabs --}}
        <div class="no-print overflow-x-auto">
            <div class="segmented" role="tablist">
                @foreach ($tabs as $key => [$label, $icon])
                    <button type="button" role="tab" class="tab" :class="tab === '{{ $key }}' && 'active'" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'">
                        <span class="flex items-center gap-2"><x-icon :name="$icon" :size="16" /> {{ $label }}
                            @if ($key === 'quiz' && $mcqs->count()) <span class="text-xs text-muted">{{ $mcqs->count() }}</span> @endif
                            @if ($key === 'flashcards' && $decks->count()) <span class="text-xs text-muted">{{ $decks->count() }}</span> @endif
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Notes --}}
        <section x-show="tab === 'notes'" x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-y-3 blur-sm" x-transition:enter-end="opacity-100 translate-y-0 blur-0" class="rise card mt-4 p-6 sm:p-10" style="--i: 1">
            @if ($note->generated_notes)
                <div class="no-print mb-4 flex justify-end">
                    <button x-data="copier(@js($note->generated_notes))" @click="copy()" class="btn-ghost !min-h-9 text-xs">
                        <x-icon name="copy" :size="15" /> <span x-text="copied ? 'Copied' : 'Copy Markdown'"></span>
                    </button>
                </div>
                <article class="note-prose" data-askable>{!! $note->notesHtml() !!}</article>
            @else
                <p class="py-10 text-center text-muted">No AI notes yet. Use <strong>Regenerate</strong> to create them from the transcript.</p>
            @endif
        </section>

        {{-- Transcript --}}
        <section x-show="tab === 'transcript'" x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-y-3 blur-sm" x-transition:enter-end="opacity-100 translate-y-0 blur-0" x-cloak class="card mt-4 p-6 sm:p-8" x-data="{ edit: false }">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-muted">
                    {{ $note->transcribed_by ? 'Transcribed by '.$note->transcribed_by : 'Transcript' }}
                    @if ($note->transcript) · {{ number_format(str_word_count($note->transcript)) }} words @endif
                </p>
                <div class="flex gap-2">
                    @if ($note->transcript)
                        <button x-data="copier(@js($note->transcript))" @click="copy()" class="btn-ghost !min-h-9 text-xs">
                            <x-icon name="copy" :size="15" /> <span x-text="copied ? 'Copied' : 'Copy'"></span>
                        </button>
                    @endif
                    <button @click="edit = !edit" class="btn-ghost !min-h-9 text-xs"><x-icon name="edit" :size="15" /> <span x-text="edit ? 'Cancel' : 'Edit'"></span></button>
                </div>
            </div>
            <div x-show="!edit" data-askable class="max-w-3xl leading-relaxed whitespace-pre-line">{{ $note->transcript ?: 'No transcript yet.' }}</div>
            <form x-show="edit" x-cloak method="POST" action="{{ route('notes.update', $note) }}" class="space-y-3">
                @csrf @method('PATCH')
                <label for="transcript-edit" class="sr-only">Transcript</label>
                <textarea id="transcript-edit" name="transcript" rows="16" class="field leading-relaxed">{{ $note->transcript }}</textarea>
                <p class="text-sm text-muted">Fix any misheard words, save, then press <strong>Regenerate</strong> for better notes.</p>
                <button class="btn-primary">Save transcript</button>
            </form>
        </section>

        {{-- Quiz --}}
        <section x-show="tab === 'quiz'" x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-y-3 blur-sm" x-transition:enter-end="opacity-100 translate-y-0 blur-0" x-cloak class="mt-4 space-y-4">
            <div class="card flex flex-wrap items-center justify-between gap-3 p-5">
                <div>
                    <h2 class="font-display text-lg font-bold">Test yourself</h2>
                    <p class="text-sm text-muted">10 multiple-choice questions written from this note.</p>
                </div>
                <form method="POST" action="{{ route('notes.quizzes.store', $note) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf <input type="hidden" name="type" value="mcq">
                    <button class="btn-primary" :disabled="busy"><x-icon name="spark" :size="17" /> <span x-text="busy ? 'Writing questions…' : 'New quiz'"></span></button>
                </form>
            </div>
            @foreach ($mcqs as $quiz)
                <div class="card p-5 sm:p-6" x-data="quiz(@js($quiz->questions), '{{ route('quizzes.score', $quiz) }}', {{ $quiz->score ?? 'null' }})" @if (! $loop->first) x-init="collapsed = true" @endif>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button @click="collapsed = !collapsed" class="text-left">
                            <p class="font-semibold">Quiz from {{ $quiz->created_at->format('j M, g:i a') }}</p>
                            <p class="text-sm text-muted">{{ $quiz->total_q }} {{ Str::plural('question', $quiz->total_q) }}
                                <span x-show="savedScore !== null">· Best attempt <span x-text="savedScore"></span>/{{ $quiz->total_q }}</span></p>
                        </button>
                        <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}" onsubmit="return confirm('Delete this quiz?')">
                            @csrf @method('DELETE')
                            <button class="text-sm text-muted hover:text-red-500">Delete</button>
                        </form>
                    </div>
                    <div x-show="!collapsed" class="mt-5">
                        <template x-if="!finished">
                            <div>
                                <div class="flex items-center justify-between text-sm text-muted">
                                    <span x-text="`Question ${index + 1} of ${questions.length}`"></span>
                                    <span x-text="`Score ${score}`"></span>
                                </div>
                                <div class="mt-2 h-1.5 rounded-full bg-surface-2"><div class="h-full rounded-full bg-brand-gradient transition-all" :style="`width:${(index / questions.length) * 100}%`"></div></div>
                                <p class="mt-5 text-lg font-semibold" x-text="current.question"></p>
                                <div class="mt-4 grid gap-2">
                                    <template x-for="(opt, oi) in current.options" :key="oi">
                                        <button @click="choose(oi)" :disabled="picked !== null"
                                            class="flex min-h-12 items-center gap-3 rounded-xl border px-4 py-2.5 text-left transition"
                                            :class="optionClass(oi)">
                                            <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-surface-2 text-sm font-bold" x-text="'ABCDEFG'[oi]"></span>
                                            <span x-text="opt"></span>
                                        </button>
                                    </template>
                                </div>
                                <div x-show="picked !== null" class="mt-4 rounded-xl bg-surface-2 p-4 text-sm">
                                    <p class="font-semibold" :class="picked === current.correctAnswer ? 'text-emerald-500' : 'text-red-500'"
                                        x-text="picked === current.correctAnswer ? 'Correct' : 'Not quite'"></p>
                                    <p class="mt-1 text-muted" x-text="current.explanation"></p>
                                    <button @click="next()" class="btn-primary mt-3" x-text="index + 1 < questions.length ? 'Next question' : 'See result'"></button>
                                </div>
                            </div>
                        </template>
                        <template x-if="finished">
                            <div class="py-6 text-center">
                                <p class="font-display text-5xl font-bold tabular-nums"><span x-text="score"></span><span class="text-muted">/<span x-text="questions.length"></span></span></p>
                                <p class="mt-2 text-muted" x-text="score / questions.length >= 0.8 ? 'Excellent, you know this well.' : (score / questions.length >= 0.5 ? 'Good. Review the notes and try again.' : 'Worth another read through the notes.')"></p>
                                <button @click="reset()" class="btn-ghost mt-5"><x-icon name="refresh" :size="17" /> Try again</button>
                            </div>
                        </template>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Flashcards --}}
        <section x-show="tab === 'flashcards'" x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-y-3 blur-sm" x-transition:enter-end="opacity-100 translate-y-0 blur-0" x-cloak class="mt-4 space-y-4">
            <div class="card flex flex-wrap items-center justify-between gap-3 p-5">
                <div>
                    <h2 class="font-display text-lg font-bold">Flashcards</h2>
                    <p class="text-sm text-muted">Tap a card to flip it. Use arrow keys to move.</p>
                </div>
                <form method="POST" action="{{ route('notes.quizzes.store', $note) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf <input type="hidden" name="type" value="flashcard">
                    <button class="btn-primary" :disabled="busy"><x-icon name="spark" :size="17" /> <span x-text="busy ? 'Making cards…' : 'New deck'"></span></button>
                </form>
            </div>
            @if ($deck = $decks->first())
                <div class="card p-5 sm:p-8" x-data="flashcards(@js($deck->questions))" @keydown.window.right="tab === 'flashcards' && go(1)" @keydown.window.left="tab === 'flashcards' && go(-1)">
                    <button @click="flipped = !flipped" class="relative mx-auto block min-h-64 w-full max-w-xl rounded-2xl border border-line p-8 text-center transition"
                        :class="flipped ? 'bg-brand-gradient text-white' : 'bg-surface-2'" aria-live="polite">
                        <span class="absolute top-4 left-5 text-xs font-semibold tracking-wide uppercase opacity-60" x-text="flipped ? 'Answer' : 'Question'"></span>
                        <span class="flex min-h-48 items-center justify-center text-xl leading-snug font-semibold" x-text="flipped ? card.back : card.front"></span>
                    </button>
                    <div class="mt-5 flex items-center justify-center gap-4">
                        <button @click="go(-1)" class="btn-ghost" aria-label="Previous card"><x-icon name="arrow-left" :size="18" /></button>
                        <span class="w-20 text-center text-sm text-muted tabular-nums" x-text="`${i + 1} / ${cards.length}`"></span>
                        <button @click="go(1)" class="btn-ghost" aria-label="Next card"><x-icon name="arrow-right" :size="18" /></button>
                    </div>
                </div>
                @if ($decks->count() > 1)
                    <p class="text-sm text-muted">Showing your newest deck. {{ $decks->count() - 1 }} older {{ Str::plural('deck', $decks->count() - 1) }} kept.</p>
                @endif
            @endif
        </section>
        </div>

        {{-- Chatbot about this note: side panel on wide screens, bottom sheet on phones --}}
        <div x-show="chatOpen" x-cloak x-transition.opacity @click="chatOpen = false" class="no-print fixed inset-0 z-40 bg-black/50 xl:hidden"></div>
        <aside id="note-chat" aria-label="Chat about this note"
            :class="chatOpen ? 'translate-y-0' : 'translate-y-full'"
            class="no-print card fixed inset-x-0 bottom-0 z-50 flex h-[85vh] flex-col rounded-b-none transition-transform duration-300
                xl:sticky xl:top-24 xl:z-auto xl:h-[calc(100vh-17.5rem)] xl:min-h-[26rem] xl:translate-y-0 xl:rounded-b-2xl"
            x-data="chat('{{ route('notes.chat', $note) }}', @js($chatHistory))"
            @ask-ai.window="chatOpen = true; input = $event.detail; $nextTick(() => $refs.input.focus())">
            <div class="flex items-center gap-3 border-b border-line px-4 py-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-gradient text-white"><x-icon name="spark" :size="17" /></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold leading-tight">Ask this note</p>
                    <p class="truncate text-xs text-muted">Answers only from “{{ Str::limit($note->title, 40) }}”</p>
                </div>
                <form method="POST" action="{{ route('notes.chat.clear', $note) }}" x-show="messages.length" onsubmit="return confirm('Clear this conversation?')">
                    @csrf @method('DELETE')
                    <button class="grid size-9 place-items-center rounded-lg text-muted hover:bg-red-500/10 hover:text-red-500" title="Clear chat" aria-label="Clear chat"><x-icon name="trash" :size="16" /></button>
                </form>
                <button type="button" @click="chatOpen = false" class="grid size-9 place-items-center rounded-lg text-muted hover:bg-surface-2 xl:hidden" aria-label="Close chat"><x-icon name="x" :size="18" /></button>
            </div>

            <div x-ref="log" class="flex-1 space-y-4 overflow-y-auto p-4" aria-live="polite">
                <template x-if="!messages.length">
                    <div class="pt-4">
                        <p class="text-sm text-muted">Ask a question, or select any text in the note and press <strong class="text-ink">Ask AI</strong>.</p>
                        <div class="mt-4 grid gap-2">
                            <template x-for="s in suggestions">
                                <button @click="send(s)" class="rounded-xl border border-line px-3 py-2.5 text-left text-sm hover:border-brand/50 hover:bg-brand-soft" x-text="s"></button>
                            </template>
                        </div>
                    </div>
                </template>
                <template x-for="(m, i) in messages" :key="i">
                    <div class="flex" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                        <div class="max-w-[90%] rounded-2xl px-3.5 py-2 text-[15px]"
                            :class="m.role === 'user' ? 'bg-brand-gradient text-white rounded-br-md' : 'bg-surface-2 rounded-bl-md'">
                            <div class="note-prose prose-sm" :class="m.role === 'user' && '[&_*]:!text-white'" x-html="m.html"></div>
                        </div>
                    </div>
                </template>
                <div x-show="thinking" class="flex gap-1.5 px-2 py-1" aria-label="AI is thinking">
                    <span class="size-2 animate-bounce rounded-full bg-muted"></span>
                    <span class="size-2 animate-bounce rounded-full bg-muted [animation-delay:150ms]"></span>
                    <span class="size-2 animate-bounce rounded-full bg-muted [animation-delay:300ms]"></span>
                </div>
            </div>

            <form @submit.prevent="send()" class="flex items-end gap-2 border-t border-line p-3">
                <label for="chat-input" class="sr-only">Message</label>
                <textarea id="chat-input" x-ref="input" x-model="input" rows="1" :disabled="thinking"
                    @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send() }"
                    @input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'"
                    class="field max-h-36 resize-none" placeholder="Ask about this note…"></textarea>
                <button class="btn-primary !px-3" :disabled="thinking || !input.trim()" aria-label="Send"><x-icon name="send" :size="18" /></button>
            </form>
        </aside>
        </div>

        {{-- Phone: open the chat --}}
        <button type="button" @click="chatOpen = true" x-show="!chatOpen"
            class="no-print fixed right-4 bottom-4 z-30 inline-flex min-h-12 items-center gap-2 rounded-full bg-brand-gradient px-5 font-semibold text-white shadow-xl shadow-black/30 xl:hidden">
            <x-icon name="chat" :size="18" /> Ask AI
        </button>

        {{-- Floating "Ask AI" for selected note text --}}
        <button type="button" x-data="selectionAsk" x-show="visible" x-cloak :style="`top:${top}px;left:${left}px`"
            @mousedown.prevent @click="ask()"
            class="no-print fixed z-50 inline-flex min-h-9 -translate-x-1/2 items-center gap-1.5 rounded-full bg-ink px-3 text-sm font-semibold text-bg shadow-lg">
            <x-icon name="spark" :size="14" /> Ask AI
        </button>
    </div>
</x-layouts.app>
