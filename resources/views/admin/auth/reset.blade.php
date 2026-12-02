@php $field = 'w-full rounded-xl border border-border bg-secondary px-4 py-3 text-base outline-none placeholder:text-muted-foreground/70 focus:ring-2 focus:ring-accent'; $lab = 'mb-2 block text-xs font-medium uppercase tracking-[0.2em] text-accent'; @endphp
<x-layouts.admin-auth title="New password">
    <h1 class="mt-5 font-display text-3xl">Set a new password</h1>
    <form method="POST" action="{{ route('admin.password.update') }}" novalidate class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="r-email" class="{{ $lab }}">Email</label>
            <input id="r-email" name="email" type="email" autocomplete="username" value="{{ old('email', $email) }}" class="{{ $field }}">
        </div>
        <div>
            <label for="r-pass" class="{{ $lab }}">New password</label>
            <input id="r-pass" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" class="{{ $field }}">
        </div>
        <div>
            <label for="r-pass2" class="{{ $lab }}">Confirm password</label>
            <input id="r-pass2" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Type the password again" class="{{ $field }}">
        </div>
        @if ($errors->any()) <p role="alert" class="text-sm text-destructive">{{ $errors->first() }}</p> @endif
        <button type="submit" class="inline-flex w-full items-center justify-center rounded-full bg-primary py-4 text-xs font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">Save password</button>
    </form>
</x-layouts.admin-auth>
