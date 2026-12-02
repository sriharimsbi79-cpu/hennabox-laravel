<x-layouts.admin-auth title="Waiting for access">
    <h1 class="mt-5 font-display text-3xl">Waiting for access</h1>
    <p class="mt-3 text-sm text-muted-foreground">
        You are signed in as <b class="text-foreground">{{ $email }}</b>, but this account is not an admin yet.
        Ask the owner to give it admin access, then sign in again.
    </p>
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-full border border-accent/40 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-accent transition hover:bg-secondary">
            <x-icon name="log-out" class="size-4" /> Sign out
        </button>
    </form>
</x-layouts.admin-auth>
