{{-- Filter chips as links. $options: [value => label], $counts: [value => n] (optional), $param: query key. --}}
@props(['options', 'current', 'param', 'counts' => [], 'label'])
<nav class="flex flex-wrap gap-2" aria-label="{{ $label }}">
    @foreach ($options as $value => $text)
        <a href="{{ request()->fullUrlWithQuery([$param => $value]) }}" @if ((string) $current === (string) $value) aria-current="true" @endif
           class="rounded-full border px-3.5 py-1.5 text-sm transition {{ (string) $current === (string) $value ? 'border-accent bg-accent text-accent-foreground' : 'border-border bg-secondary hover:border-accent/50' }}">
            {{ $text }}@if (array_key_exists($value, $counts))<span class="ml-1 opacity-70">{{ $counts[$value] }}</span>@endif
        </a>
    @endforeach
</nav>
