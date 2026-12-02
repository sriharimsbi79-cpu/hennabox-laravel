@props(['tone' => 'muted'])
@php
    $classes = match ($tone) {
        'ok' => 'bg-leaf/20 text-leaf-deep',
        'warn' => 'bg-primary/40 text-foreground',
        'bad' => 'bg-destructive/10 text-destructive',
        'accent' => 'bg-accent/10 text-accent',
        'solid-bad' => 'bg-destructive text-destructive-foreground',
        default => 'bg-secondary text-muted-foreground',
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider '.$classes]) }}>{{ $slot }}</span>
