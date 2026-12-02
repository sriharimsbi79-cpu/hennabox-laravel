@php $field = 'w-full rounded-xl border border-border bg-secondary px-4 py-3 text-base outline-none placeholder:text-muted-foreground/70 focus:ring-2 focus:ring-accent'; @endphp
<x-layouts.admin-auth title="Forgot password">
    <h1 class="mt-5 font-display text-3xl">Forgot password</h1>
    <p class="mt-2 text-sm text-muted-foreground">Enter your admin email. We will send a link to set a new password.</p>
    @if (session('status'))
        <p role="status" class="mt-5 rounded-xl bg-leaf/15 px-4 py-3 text-sm text-leaf-deep">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('admin.password.email') }}" novalidate class="mt-6 space-y-4">
        @csrf
        <label for="f-email" class="mb-2 block text-xs font-medium uppercase tracking-[0.2em] text-accent">Email</label>
        <input id="f-email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" class="{{ $field }}">
        @if ($errors->any()) <p role="alert" class="text-sm text-destructive">{{ $errors->first() }}</p> @endif
        <button type="submit" class="inline-flex w-full items-center justify-center rounded-full bg-primary py-4 text-xs font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">Send link</button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route('admin.login') }}" class="text-accent hover:underline">Back to sign in</a></p>
</x-layouts.admin-auth>
