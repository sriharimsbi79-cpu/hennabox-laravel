@props(['id', 'kicker', 'title', 'intro' => null])
<section id="{{ $id }}" class="scroll-mt-6 border-t border-border py-14 md:py-20">
    <p class="flex items-center gap-3 text-xs uppercase tracking-[0.22em] text-accent">
        <span class="h-px w-9 bg-primary"></span> {{ $kicker }}
    </p>
    <h2 class="mt-4 font-display text-4xl leading-tight md:text-5xl">{{ $title }}</h2>
    @if ($intro)
        <p class="mt-3 max-w-[60ch] text-muted-foreground">{{ $intro }}</p>
    @endif
    <div class="mt-8">{{ $slot }}</div>
</section>
