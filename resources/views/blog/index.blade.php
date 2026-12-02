<x-layouts.site title="Messy Look · Henna Box blog" description="Messy Look, the Henna Box blog on fresh henna hair colour.">
    <div class="mx-auto max-w-[760px] pt-4">
        <p class="flex items-center gap-3 text-xs uppercase tracking-[0.22em] text-accent">
            <span class="h-px w-9 bg-primary"></span> The Henna Box blog
        </p>
        <h1 class="mt-4 font-display text-5xl leading-tight md:text-6xl">Messy Look</h1>

        @if ($posts->isEmpty())
            <div class="mt-12 rounded-2xl border border-border bg-secondary px-6 py-10 text-center text-muted-foreground">
                No posts yet. Check back soon.
            </div>
        @else
            <ul class="mt-10 divide-y divide-border border-y border-border">
                @foreach ($posts as $p)
                    <li>
                        <a href="{{ route('blog.show', $p['slug']) }}" class="group block py-6">
                            <time datetime="{{ $p['date']->toDateString() }}" class="text-xs uppercase tracking-[0.18em] text-muted-foreground">{{ $p['date']->format('j F Y') }}</time>
                            <h2 class="mt-2 font-display text-3xl leading-tight group-hover:text-accent">{{ $p['title'] }}</h2>
                            <p class="mt-2 text-muted-foreground">{{ $p['description'] }}</p>
                            <span class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-accent">Read <x-icon name="arrow-right" class="size-4" /></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.site>
