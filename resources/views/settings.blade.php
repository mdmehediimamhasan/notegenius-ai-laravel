<x-layouts.app title="Settings">
    <h1 class="font-display text-3xl font-bold tracking-tight">Settings</h1>
    <p class="mt-1 text-muted">Your profile, AI provider keys and password.</p>

    <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        {{-- API keys --}}
        <section class="card p-6">
            <div class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-brand-soft text-brand-ink"><x-icon name="key" :size="18" /></span>
                <div>
                    <h2 class="font-display text-lg font-bold">AI provider keys</h2>
                    <p class="text-sm text-muted">Stored encrypted. NoteGenius tries them in this order and falls back automatically.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('settings.keys') }}" class="mt-6 space-y-5">
                @csrf @method('PATCH')
                @foreach ($providers as $key => $p)
                    @php $field = $key.'_api_key'; $has = (bool) $user->{$field}; $server = (bool) config("services.$key.key"); @endphp
                    <div x-data="{ show: false }">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <label for="{{ $field }}" class="label !mb-0">{{ $loop->iteration }}. {{ $p['name'] }}</label>
                            <a href="{{ $p['url'] }}" target="_blank" rel="noopener" class="text-xs text-brand-ink hover:underline">Get a key</a>
                        </div>
                        <p class="mb-2 text-xs text-muted">{{ $p['use'] }}</p>
                        <div class="flex gap-2">
                            <input id="{{ $field }}" name="{{ $field }}" :type="show ? 'text' : 'password'" autocomplete="off" class="field font-mono text-sm"
                                placeholder="{{ $has ? $user->maskedKey($key).' (saved, type to replace)' : ($server ? 'Using the server key' : 'Paste your key') }}">
                            <button type="button" @click="show = !show" class="btn-ghost !px-3 text-xs" x-text="show ? 'Hide' : 'Show'"></button>
                        </div>
                        <div class="mt-1.5 flex items-center gap-3 text-xs">
                            @if ($has)
                                <span class="text-emerald-500">Your key is active</span>
                                <label for="remove_{{ $field }}" class="flex items-center gap-1.5 text-muted">
                                    <input id="remove_{{ $field }}" type="checkbox" name="remove_{{ $field }}" value="1" class="accent-red-500"> Remove
                                </label>
                            @elseif ($server)
                                <span class="text-muted">Server key in use</span>
                            @else
                                <span class="text-muted">Not configured</span>
                            @endif
                        </div>
                        @error($field) <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button class="btn-primary">Save keys</button>
            </form>
        </section>

        <div class="space-y-6">
            {{-- Profile --}}
            <section class="card p-6">
                <h2 class="flex items-center gap-2 font-display text-lg font-bold"><x-icon name="user" :size="18" /> Profile</h2>
                <form method="POST" action="{{ route('settings.profile') }}" class="mt-5 space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label for="name" class="label">Name</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="field">
                        @error('name') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" value="{{ $user->email }}" disabled class="field opacity-60">
                    </div>
                    <button class="btn-primary">Save profile</button>
                </form>
            </section>

            {{-- Password --}}
            <section class="card p-6">
                <h2 class="flex items-center gap-2 font-display text-lg font-bold"><x-icon name="lock" :size="18" /> Password</h2>
                <form method="POST" action="{{ route('settings.password') }}" class="mt-5 space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label for="current_password" class="label">Current password</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="field">
                        @error('current_password') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="label">New password</label>
                        <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password" class="field">
                        @error('password') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Confirm new password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field">
                    </div>
                    <button class="btn-primary">Change password</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
