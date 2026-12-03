@use('App\Support\Catalog')
@php $btn = 'inline-flex items-center justify-center gap-2 rounded-full px-7 py-4 text-sm font-semibold uppercase tracking-[0.12em] transition'; @endphp
<x-layouts.site :title="'Order '.$order->ref.' · Henna Box'" noindex whatsapp-desktop-only>
    <section class="mx-auto max-w-[680px] pb-24 pt-6">
        <div class="relative rounded-3xl border border-border bg-card p-5 md:p-9">
            <div class="pointer-events-none absolute inset-[7px] rounded-[18px] border border-primary/30"></div>
            <div class="relative" x-data="{ copied: false }">
                <span class="inline-block rounded-full bg-secondary px-3 py-1 text-xs uppercase tracking-[0.16em] text-accent">Order received</span>
                <h1 class="mt-4 font-display text-3xl md:text-4xl">Your fresh henna box is ordered</h1>
                <p class="mt-2 text-muted-foreground">Reference <b class="text-foreground">{{ $order->ref }}</b></p>

                @if ($order->awaitingPayment())
                    <div role="status" class="mt-5 rounded-2xl border border-accent/40 bg-secondary p-4">
                        <p class="font-medium">Payment pending</p>
                        <p class="mt-1 text-sm text-muted-foreground">Pay online to confirm your order. We start soaking only after payment.</p>
                        {{-- The "Pay now" button arrives with online payments (Phase 5). --}}
                    </div>
                @endif

                <div class="my-6 border-t border-dashed border-border"></div>

                <dl class="mt-4 grid grid-cols-[auto_minmax(0,1fr)] gap-y-2.5">
                    @foreach ($rows as [$k, $v])
                        <dt class="pr-5 text-sm text-muted-foreground {{ $k === 'Total' ? 'border-t border-border pt-3' : '' }}">{{ $k }}</dt>
                        <dd class="text-right [overflow-wrap:anywhere] {{ $k === 'Total' ? 'border-t border-border pt-3 font-display text-xl' : '' }}">{{ $v }}</dd>
                    @endforeach
                </dl>

                <p class="mt-6 text-sm text-muted-foreground">The store has your order and will soak your henna on time. Show this reference when you collect your box.</p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('track', ['ref' => $order->ref]) }}" class="{{ $btn }} bg-primary text-primary-foreground hover:brightness-105">Track this order</a>
                    <a href="{{ Catalog::whatsappUrl($text) }}" target="_blank" rel="noopener noreferrer" class="{{ $btn }} bg-whatsapp text-whatsapp-foreground">Questions? WhatsApp the store</a>
                    <button type="button" class="{{ $btn }} border border-accent text-accent hover:bg-secondary"
                            @click="navigator.clipboard.writeText(@js($text)).then(() => copied = true)"
                            x-text="copied ? 'Copied!' : 'Copy order details'">Copy order details</button>
                    <a href="{{ route('order') }}" class="{{ $btn }} border border-accent text-accent hover:bg-secondary">Order another</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
