@props(['label', 'value', 'tone' => null, 'sub' => null])
@php
    $color = match ($tone) {
        'accent' => 'text-accent',
        'leaf' => 'text-leaf-deep',
        'bad' => 'text-destructive',
        default => 'text-foreground',
    };
@endphp
<div class="rounded-2xl border border-border bg-card px-4 py-4">
    <p class="text-[11px] uppercase tracking-[0.16em] text-muted-foreground">{{ $label }}</p>
    <p class="mt-1.5 font-display text-3xl {{ $color }}">{{ $value }}</p>
    @if ($sub)
        <p class="mt-0.5 text-xs text-muted-foreground">{{ $sub }}</p>
    @endif
</div>
