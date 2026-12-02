<nav class="space-y-1" aria-label="Admin">
    @foreach ($items as $i)
        @php $on = request()->routeIs($i['route']); @endphp
        <a href="{{ route($i['route']) }}" @if ($on) aria-current="page" @endif
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ $on ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-secondary hover:text-foreground' }}">
            <x-icon :name="$i['icon']" class="size-4" /> {{ $i['label'] }}
        </a>
    @endforeach
</nav>
