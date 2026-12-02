@props(['title', 'hint' => null])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="font-display text-3xl leading-tight">{{ $title }}</h1>
        @if ($hint)
            <p class="mt-1 text-sm text-muted-foreground">{{ $hint }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
