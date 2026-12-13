<x-layouts.guest title="Sign in" heading="Welcome back" subheading="Sign in to your notes.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="field">
            @error('email') <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="field">
            @error('password') <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <label for="remember" class="flex items-center gap-2 text-sm text-muted">
            <input id="remember" type="checkbox" name="remember" class="size-4 rounded accent-[var(--brand)]"> Keep me signed in
        </label>
        <button class="btn-primary w-full">Sign in</button>
    </form>
    <p class="mt-6 text-center text-sm text-muted">
        New here? <a href="{{ route('register') }}" class="font-semibold text-brand-ink hover:underline">Create an account</a>
    </p>
</x-layouts.guest>
