<x-layouts.guest title="Create account" heading="Create your account" subheading="Free to start. Bring your own AI keys, or use the server's.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <div>
            <label for="name" class="label">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="field">
            @error('name') <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="field">
            @error('email') <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" minlength="6" class="field">
            @error('password') <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field">
        </div>
        <button class="btn-primary w-full">Create account</button>
    </form>
    <p class="mt-6 text-center text-sm text-muted">
        Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-ink hover:underline">Sign in</a>
    </p>
</x-layouts.guest>
