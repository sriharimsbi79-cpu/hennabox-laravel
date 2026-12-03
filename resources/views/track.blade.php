@php
    $lab = 'mb-2 block text-xs font-medium uppercase tracking-[0.2em] text-accent';
    $input = 'w-full rounded-xl border border-border bg-secondary px-4 py-3.5 text-base outline-none placeholder:text-muted-foreground/70 focus:ring-2 focus:ring-accent';
    $btn = 'inline-flex items-center justify-center gap-2 rounded-full px-6 py-3.5 text-sm font-semibold uppercase tracking-[0.12em] transition disabled:opacity-60';
@endphp

<x-layouts.site title="Track your order · Henna Box" description="See if your fresh henna box is soaking, ready or collected.">
    @if ($order && $order->isActive())
        {{-- Keep an open order up to date, like the old app's one-minute refresh. --}}
        @push('head')
            <meta http-equiv="refresh" content="60">
        @endpush
    @endif

    <div class="mx-auto max-w-[640px] pb-16 pt-4">
        <h1 class="font-display text-4xl leading-tight md:text-5xl">Track your order</h1>
        <p class="mt-3 text-muted-foreground">Enter the reference from your order and the phone number you ordered with.</p>

        <form method="POST" action="{{ route('track.lookup') }}" novalidate x-data="{ busy: false }" @submit="busy = true"
              class="mt-6 grid gap-4 rounded-3xl border border-border bg-card p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end md:p-6">
            @csrf
            <div>
                <label for="t-ref" class="{{ $lab }}">Reference</label>
                <input id="t-ref" name="ref" autocapitalize="characters" maxlength="20" placeholder="HB-1A2B3C"
                       value="{{ old('ref', $ref) }}" class="{{ $input }} uppercase" @error('ref') aria-invalid="true" @enderror>
            </div>
            <div>
                <label for="t-phone" class="{{ $lab }}">Phone number</label>
                <input id="t-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" maxlength="16" placeholder="10-digit mobile"
                       value="{{ old('phone', $phone) }}" class="{{ $input }}" @error('phone') aria-invalid="true" @enderror>
            </div>
            <button type="submit" :disabled="busy" class="{{ $btn }} bg-primary text-primary-foreground hover:brightness-105">
                <span x-text="busy ? 'Checking…' : 'Track'">Track</span>
            </button>
            @if ($errors->any())
                <p role="alert" class="text-sm text-destructive sm:col-span-3">{{ $errors->first() }}</p>
            @endif
        </form>

        @if (count($recentRefs) > 1)
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-muted-foreground">Your recent orders:</span>
                @foreach ($recentRefs as $r)
                    <a href="{{ route('track', ['ref' => $r]) }}"
                       class="rounded-full border px-3 py-1 {{ $order && $order->ref === $r ? 'border-accent text-accent' : 'border-border hover:border-accent hover:text-accent' }}">{{ $r }}</a>
                @endforeach
            </div>
        @endif

        @if ($order)
            @include('partials.order-status', ['order' => $order, 'now' => $now])
        @endif
    </div>
</x-layouts.site>
