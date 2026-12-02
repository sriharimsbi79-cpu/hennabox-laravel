<div class="border-t border-border pt-4">
    <p class="truncate text-xs text-muted-foreground" title="{{ $email }}">{{ $email }}</p>
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="mt-2 flex items-center gap-2 text-sm text-accent hover:underline"><x-icon name="log-out" class="size-4" /> Sign out</button>
    </form>
    <a href="{{ route('home') }}" class="mt-2 block text-xs text-muted-foreground hover:text-foreground">Open the website →</a>
</div>
