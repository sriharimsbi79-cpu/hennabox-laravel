<x-layouts.site :title="$post['title'].' · Messy Look'" :description="$post['description']" og-type="article">
    @push('head')
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post['title'],
            'description' => $post['description'],
            'datePublished' => $post['date']->toAtomString(),
            'url' => route('blog.show', $post['slug']),
            'publisher' => ['@type' => 'Organization', 'name' => 'Henna Box', 'url' => url('/')],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush

    <article class="mx-auto max-w-[680px] pt-4">
        <a href="{{ route('blog') }}" class="text-xs uppercase tracking-[0.22em] text-accent hover:underline">← Messy Look</a>
        <h1 class="mt-4 font-display text-4xl leading-tight md:text-5xl">{{ $post['title'] }}</h1>
        <time datetime="{{ $post['date']->toDateString() }}" class="mt-3 block text-sm text-muted-foreground">{{ $post['date']->format('j F Y') }}</time>

        {{-- Made from Markdown with raw HTML stripped (App\Support\Blog). --}}
        <div class="post-body mt-8">{!! $post['html'] !!}</div>

        <div class="mt-12 rounded-3xl bg-secondary px-6 py-8 text-center">
            <p class="font-display text-2xl">Try fresh henna</p>
            <a href="{{ route('order') }}" class="mt-4 inline-flex items-center justify-center rounded-full bg-primary px-7 py-3.5 text-sm font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">Order a box</a>
        </div>

        @if ($more->isNotEmpty())
            <h2 class="mt-12 font-display text-2xl">More from Messy Look</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($more as $p)
                    <li><a href="{{ route('blog.show', $p['slug']) }}" class="text-accent hover:underline">{{ $p['title'] }}</a></li>
                @endforeach
            </ul>
        @endif
    </article>
</x-layouts.site>
