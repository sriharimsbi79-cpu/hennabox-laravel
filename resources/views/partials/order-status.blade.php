{{--
    Live status of one order. Used on the track page (full) and on My account (compact).
    Needs: $order (with store), $now. Optional: $compact (bool).
--}}
@use('App\Support\Catalog')
@use('App\Support\TrackingText')
@use('App\Enums\OrderStatus')
@php
    $compact = $compact ?? false;
    $text = TrackingText::status($order, $now);
    $step = TrackingText::step($order);
    $rows = [
        'Shade' => $order->shade_id,
        'Box' => $order->size_id.' · '.$order->grams.' g',
        'For' => $order->who->value,
        'Soak time' => $order->soak_hours.' hours',
        'Soak starts' => TrackingText::when($order->soak_start),
        'Ready for pickup' => TrackingText::when($order->pickup_at),
        'Collect by' => TrackingText::when($order->use_by),
        'Payment' => TrackingText::payment($order),
        'Total' => Catalog::rupees($order->total),
    ];
@endphp
<section aria-live="polite" class="{{ $compact ? 'rounded-2xl border border-accent/40 bg-secondary/60 p-4' : 'mt-6 rounded-3xl border border-border bg-card p-5 md:p-7' }}">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-[0.16em] text-muted-foreground">
                @if ($compact) <span class="font-semibold text-accent">Your current order</span> · @endif {{ $order->ref }}
            </p>
            <h2 class="mt-1 font-display {{ $compact ? 'text-xl' : 'text-3xl' }} {{ $order->status === OrderStatus::Cancelled ? 'text-destructive' : '' }}">{{ $text['title'] }}</h2>
            <p class="mt-1 {{ $compact ? 'text-sm' : '' }} text-muted-foreground">{{ $text['detail'] }}</p>
        </div>
        @unless ($compact)
            <a href="{{ route('track', ['ref' => $order->ref]) }}" aria-label="Check again"
               class="flex-none rounded-full border border-border p-2.5 text-accent hover:bg-secondary">
                <x-icon name="refresh-cw" class="size-4" />
            </a>
        @endunless
    </div>

    @if ($step >= 0)
        <ol class="mt-5 grid grid-cols-4 gap-2">
            @foreach (TrackingText::STEPS as $i => $label)
                <li>
                    <span class="block h-2 rounded-full {{ $i <= $step ? 'bg-accent' : 'bg-border' }}"></span>
                    <span class="mt-1.5 block text-xs {{ $i <= $step ? 'font-medium' : 'text-muted-foreground' }}">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($order->awaitingPayment())
        <div class="mt-5 rounded-2xl border border-accent/40 bg-secondary p-4">
            <p class="font-medium">Payment pending</p>
            <p class="mt-1 text-sm text-muted-foreground">We start soaking only after payment.</p>
            {{-- The "Pay now" button arrives with online payments (Phase 5). --}}
            <a href="{{ Catalog::whatsappUrl("Hi Henna Box! I need help paying for my order {$order->ref}.") }}" target="_blank" rel="noopener noreferrer"
               class="mt-3 inline-block text-sm font-semibold text-accent hover:underline">Need help paying? WhatsApp us</a>
        </div>
    @endif

    <div class="mt-5 flex items-start gap-2 rounded-2xl border border-dashed border-border p-4 text-sm">
        <x-icon name="map-pin" class="mt-0.5 size-5 flex-none text-accent" />
        <div class="min-w-0">
            <b class="font-medium">{{ $order->store->name }}</b>
            <p class="text-muted-foreground">{{ $order->store->address }}, {{ $order->store->town }} {{ $order->store->pincode }}</p>
            <a href="{{ TrackingText::mapsUrl($order) }}" target="_blank" rel="noopener noreferrer"
               class="mt-1 inline-block font-semibold text-accent hover:underline">Directions</a>
        </div>
    </div>

    @if ($compact)
        <a href="{{ route('track', ['ref' => $order->ref]) }}" class="mt-3 inline-block text-sm font-semibold text-accent hover:underline">Open full tracking →</a>
    @else
        <dl class="mt-5 grid grid-cols-[auto_minmax(0,1fr)] gap-x-5 gap-y-2.5 text-sm">
            @foreach ($rows as $k => $v)
                <dt class="text-muted-foreground">{{ $k }}</dt>
                <dd class="text-right [overflow-wrap:anywhere]">{{ $v }}</dd>
            @endforeach
        </dl>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4 text-xs text-muted-foreground">
            <span>Checked at {{ $now->format('g:i A') }}</span>
            <a href="{{ Catalog::whatsappUrl("Hi Henna Box! Question about my order {$order->ref}.") }}" target="_blank" rel="noopener noreferrer"
               class="font-semibold text-accent hover:underline">Questions? WhatsApp the store</a>
        </div>
    @endif
</section>
