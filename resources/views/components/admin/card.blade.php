@props(['title' => null])
<section {{ $attributes->merge(['class' => 'rounded-2xl border border-border bg-card p-4 md:p-5']) }}>
    @if ($title)
        <h2 class="mb-3 flex items-center gap-2 font-display text-lg">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
