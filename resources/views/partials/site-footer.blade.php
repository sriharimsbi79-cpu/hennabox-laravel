@php
    $lab = 'mb-2.5 block text-xs font-medium uppercase tracking-[0.2em] text-accent';
    $link = 'hover:text-foreground hover:underline';
    $soak = config('hennabox.soak_choices');
@endphp
<footer class="border-t border-border pt-10 text-sm md:pt-12">
    <div class="grid grid-cols-2 gap-x-6 gap-y-8 lg:grid-cols-[1.4fr_1fr_1fr]">
        <div class="col-span-2 lg:col-span-1">
            <span class="flex items-center gap-2.5 font-display text-2xl"><x-leaf /> Henna Box</span>
            <p class="mt-3 max-w-[34ch] text-muted-foreground">
                Fresh henna hair colour for ladies and gents, ground every morning and boxed for takeaway.
                {{ config('hennabox.town') }}, {{ config('hennabox.region') }}.
            </p>
        </div>
        <nav aria-label="Footer">
            <h3 class="{{ $lab }}">Quick links</h3>
            <ul class="space-y-1.5 text-muted-foreground">
                <li><a href="{{ url('/order') }}" class="{{ $link }}">Order a box</a></li>
                <li><a href="{{ url('/track') }}" class="{{ $link }}">Track order</a></li>
                <li><a href="{{ url('/') }}#stores" class="{{ $link }}">Stores</a></li>
                <li><a href="{{ url('/blog') }}" class="{{ $link }}">Messy Look</a></li>
            </ul>
        </nav>
        <div>
            <h3 class="{{ $lab }}">Store hours</h3>
            <ul class="space-y-1.5 text-muted-foreground">
                <li>Daily <b class="font-medium text-foreground">{{ \App\Support\Catalog::hourLabel(config('hennabox.store_open')) }} – {{ \App\Support\Catalog::hourLabel(config('hennabox.store_close')) }}</b></li>
                <li>Soak {{ $soak[0] }}–{{ end($soak) }} hours</li>
                <li>Collect within {{ config('hennabox.max_soak_hours') }} hours</li>
            </ul>
        </div>
    </div>
    <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-border py-4 pr-20 text-xs text-muted-foreground md:mt-8">
        <span>© {{ date('Y') }} Henna Box</span>
    </div>
</footer>
