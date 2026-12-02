@php
    $lab = 'mb-2 block text-xs font-medium uppercase tracking-[0.2em] text-accent';
    $field = 'w-full rounded-xl border border-border bg-secondary py-3 pl-11 pr-4 text-base outline-none placeholder:text-muted-foreground/70 focus:ring-2 focus:ring-accent';
@endphp
<x-layouts.admin-auth title="Sign in">
    <h1 class="mt-5 font-display text-3xl">Store admin</h1>
    <p class="mt-2 text-sm text-muted-foreground">Sign in to see today’s orders and soak schedule.</p>

    @if (session('status'))
        <p role="status" class="mt-5 rounded-xl bg-leaf/15 px-4 py-3 text-sm text-leaf-deep">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" novalidate class="mt-6 space-y-5" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <div>
            <label for="a-email" class="{{ $lab }}">Email</label>
            <div class="relative">
                <x-icon name="mail" class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <input id="a-email" name="email" type="email" autocomplete="username" placeholder="you@example.com" value="{{ old('email') }}" class="{{ $field }}">
            </div>
        </div>
        <div>
            <label for="a-pass" class="{{ $lab }}">Password</label>
            <div class="relative">
                <x-icon name="lock" class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <input id="a-pass" name="password" type="password" autocomplete="current-password" placeholder="Password" class="{{ $field }}">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="size-4 accent-accent" checked> Keep me signed in on this device
        </label>
        @if ($errors->any())
            <p role="alert" class="text-sm text-destructive">{{ $errors->first() }}</p>
        @endif
        <button type="submit" :disabled="busy"
                class="inline-flex w-full items-center justify-center rounded-full bg-primary py-4 text-xs font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105 disabled:opacity-60">
            <span x-text="busy ? 'Please wait…' : 'Sign in'">Sign in</span>
        </button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route('admin.password.request') }}" class="text-accent hover:underline">Forgot password?</a></p>
</x-layouts.admin-auth>
