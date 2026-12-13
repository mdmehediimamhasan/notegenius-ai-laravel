@foreach (['success' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-500', 'error' => 'border-red-500/30 bg-red-500/10 text-red-500'] as $type => $classes)
    @if (session($type))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)" role="status"
            class="mb-5 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm font-medium {{ $classes }}">
            <x-icon :name="$type === 'success' ? 'check' : 'alert'" :size="18" class="mt-0.5" />
            <p class="flex-1">{{ session($type) }}</p>
            <button type="button" @click="show = false" class="opacity-70 hover:opacity-100" aria-label="Dismiss">
                <x-icon name="x" :size="16" />
            </button>
        </div>
    @endif
@endforeach
