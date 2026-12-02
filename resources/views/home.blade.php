@use('App\Support\Catalog')
@php
    $btn = 'inline-flex items-center justify-center gap-2 rounded-full px-7 py-4 text-sm font-semibold uppercase tracking-[0.12em] transition';
    $card = 'rounded-3xl border border-border bg-card p-5 md:p-6';
    $soak = config('hennabox.soak_choices');
    $minSoak = $soak[0];
    $maxSoak = end($soak);
    $open = Catalog::hourLabel(config('hennabox.store_open'));
    $close = Catalog::hourLabel(config('hennabox.store_close'));
    $town = config('hennabox.town');
    $hours = sprintf('%02d:00', config('hennabox.store_open')).'-'.sprintf('%02d:00', config('hennabox.store_close'));
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => url('/').'#org',
                'name' => 'Henna Box',
                'url' => url('/'),
                'logo' => asset('favicon.png'),
                'image' => asset('images/og-image.jpg'),
                'description' => 'Fresh henna hair colour for ladies and gents, ground every morning and boxed for takeaway.',
                'contactPoint' => ['@type' => 'ContactPoint', 'telephone' => '+'.config('hennabox.whatsapp'), 'contactType' => 'customer service', 'areaServed' => 'IN'],
            ],
            ...array_map(fn ($s) => [
                '@type' => 'Store',
                'name' => 'Henna Box at '.$s['name'],
                'parentOrganization' => ['@id' => url('/').'#org'],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $s['address'],
                    'addressLocality' => $s['town'],
                    'postalCode' => $s['pincode'],
                    'addressRegion' => 'Andhra Pradesh',
                    'addressCountry' => 'IN',
                ],
                'openingHours' => 'Mo-Su '.$hours,
                'hasMap' => Catalog::mapsUrl($s),
                'priceRange' => Catalog::rupees(min(array_column($sizes, 'price'))).' – '.Catalog::rupees(max(array_column($sizes, 'price'))),
            ], $stores),
        ],
    ];
    $facts = [count($shades).' shades', 'Ladies & Gents', "Pickup {$open} – {$close}", count($stores).' stores'];
    $steps = [
        ['icon' => 'palette', 'title' => 'Choose', 'text' => 'Pick Ladies or Gents, your shade, a box size and the store nearest you.'],
        ['icon' => 'clock', 'title' => 'We soak it fresh', 'text' => "Choose a soak time of {$minSoak} to {$maxSoak} hours. We grind and soak your henna and tell you when it is ready."],
        ['icon' => 'package', 'title' => 'Pick up', 'text' => "Collect your box from {$open} to {$close}, within ".config('hennabox.max_soak_hours').' hours of soaking. Or let our staff apply it at the store.'],
    ];
@endphp

<x-layouts.site>
    @push('head')
        {{-- Google: who we are, where the stores are, when they open. --}}
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush

    {{-- Hero --}}
    <section class="grid items-center gap-8 pb-12 pt-3 sm:pb-16 sm:pt-4 md:grid-cols-[minmax(0,1.05fr)_minmax(0,.95fr)]">
        <div>
            <p class="flex items-center gap-3 text-xs uppercase tracking-[0.22em] text-accent">
                <span class="h-px w-9 bg-primary"></span> Fresh · Takeaway
            </p>
            <h1 class="mt-4 font-display text-[2.6rem] leading-[1.04] md:text-7xl">
                Fresh henna, <em class="not-italic text-accent">boxed</em> for your hair.
            </h1>
            <p class="mt-5 max-w-[46ch] text-lg text-muted-foreground">
                Ground fresh every morning. Pick your shade, box size and nearest store, then choose
                how long it soaks ({{ $minSoak }} to {{ $maxSoak }} hours). We tell you when it is ready,
                any time from {{ $open }} to {{ $close }}.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ url('/order') }}" class="{{ $btn }} bg-primary text-primary-foreground hover:brightness-105">Order a box</a>
                <a href="#how" class="{{ $btn }} border border-border bg-card text-foreground hover:border-accent hover:text-accent">How it works</a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted-foreground">
                @foreach ($facts as $fact)
                    <li class="flex items-center gap-2"><span class="size-1.5 rotate-45 bg-leaf"></span>{{ $fact }}</li>
                @endforeach
            </ul>
        </div>
        <div class="flex justify-center">
            <div class="relative w-full max-w-[340px] sm:max-w-[400px] md:max-w-[480px]">
                <img src="{{ asset('images/henna-art.webp') }}" width="928" height="1152" decoding="async" fetchpriority="high"
                     alt="Painted illustration of a woman with long dark hair beside a wooden bowl of fresh green henna, henna leaves and small flowers"
                     class="h-auto w-full object-contain">
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <x-section id="how" kicker="How it works" title="Three simple steps">
        <ol class="grid gap-4 md:grid-cols-3">
            @foreach ($steps as $i => $step)
                <li class="{{ $card }}">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 flex-none items-center justify-center rounded-full bg-secondary text-accent">
                            <x-icon :name="$step['icon']" class="size-5" />
                        </span>
                        <span class="text-xs font-medium uppercase tracking-[0.2em] text-muted-foreground">Step {{ $i + 1 }}</span>
                    </div>
                    <h3 class="mt-4 font-display text-2xl">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-muted-foreground">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </x-section>

    {{-- Shades --}}
    <x-section id="shades" kicker="Shades" title="Find your colour" intro="Tap a shade to start your order with it.">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($shades as $shade)
                <li>
                    <a href="{{ url('/order').'?shade='.rawurlencode($shade['id']) }}"
                       class="group flex h-full w-full flex-col items-start gap-3 rounded-2xl border border-border bg-card p-4 text-left transition hover:border-accent focus-visible:outline-2 focus-visible:outline-accent">
                        {{-- Swatch colour comes from the shade data, the one allowed inline colour. --}}
                        <span class="size-12 rounded-full shadow-md transition group-hover:scale-105" style="background: {{ $shade['hex'] }}" aria-hidden="true"></span>
                        <span>
                            <b class="block font-medium leading-tight">{{ $shade['id'] }}</b>
                            <small class="text-xs text-muted-foreground">{{ $shade['note'] }}</small>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-section>

    {{-- Prices --}}
    <x-section id="prices" kicker="Prices" title="Box sizes" intro="Every box is ground fresh on the day. Prices include the soak.">
        <ul class="grid gap-4 md:grid-cols-3">
            @foreach ($sizes as $size)
                <li class="{{ $card }} flex flex-col">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="font-display text-2xl">{{ $size['id'] }}</h3>
                        <span class="rounded-full bg-accent/15 px-2.5 py-0.5 text-xs font-semibold text-accent">{{ $size['grams'] }} g</span>
                    </div>
                    <p class="mt-2 flex-1 text-muted-foreground">{{ $size['desc'] }}</p>
                    <p class="mt-4 font-display text-3xl text-accent">{{ Catalog::rupees($size['price']) }}</p>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 flex items-start gap-2 text-sm text-muted-foreground">
            <x-icon name="sparkles" class="mt-0.5 size-4 flex-none text-accent" />
            <span>Want it applied for you? Choose in-store application for
                <b class="font-medium text-foreground">+{{ Catalog::rupees(config('hennabox.service_fee')) }}</b> when you order.</span>
        </p>
    </x-section>

    {{-- Stores --}}
    <x-section id="stores" kicker="Stores & timings" title="Pick up near you"
               :intro="'Open daily '.$open.' – '.$close.' · '.$town.', '.config('hennabox.region')">
        <ul class="grid gap-4 md:grid-cols-3">
            @foreach ($stores as $store)
                <li class="{{ $card }} flex flex-col">
                    <h3 class="font-display text-2xl">{{ $store['name'] }}</h3>
                    <p class="mt-2 flex flex-1 items-start gap-2 text-muted-foreground">
                        <x-icon name="map-pin" class="mt-0.5 size-4 flex-none text-accent" />
                        <span>{{ $store['address'] }}, {{ $store['town'] }} – {{ $store['pincode'] }}</span>
                    </p>
                    <a href="{{ Catalog::mapsUrl($store) }}" target="_blank" rel="noopener noreferrer"
                       class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-accent hover:underline">
                        Directions <x-icon name="arrow-right" class="size-4" />
                    </a>
                </li>
            @endforeach
        </ul>
    </x-section>

    {{-- Call to action --}}
    <section class="mb-16 rounded-3xl bg-secondary px-6 py-10 text-center md:py-14">
        <h2 class="font-display text-3xl leading-tight md:text-4xl">Ready for fresh henna?</h2>
        <p class="mx-auto mt-3 max-w-[44ch] text-muted-foreground">Order now and we will tell you exactly when your box is ready.</p>
        <a href="{{ url('/order') }}" class="{{ $btn }} mt-6 bg-primary text-primary-foreground hover:brightness-105">Order a box</a>
    </section>
</x-layouts.site>
