{{-- Admin button. <x-admin.btn variant="primary|outline|danger" [as="a" href=...]> --}}
@props(['variant' => 'primary', 'as' => 'button'])
@php
    $classes = 'inline-flex items-center justify-center gap-2 rounded-full px-4 py-2 text-xs font-semibold uppercase tracking-[0.1em] transition disabled:cursor-not-allowed disabled:opacity-50 '
        .match ($variant) {
            'outline' => 'border border-accent/40 text-accent hover:bg-secondary',
            'danger' => 'border border-destructive/40 text-destructive hover:bg-destructive/5',
            default => 'bg-primary text-primary-foreground hover:brightness-105',
        };
@endphp
@if ($as === 'a')
    <a {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
