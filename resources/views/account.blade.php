@use('App\Support\Catalog')
@use('App\Support\TrackingText')
@php
    $lab = 'mb-1.5 block text-xs font-medium uppercase tracking-[0.2em] text-accent';
    $input = 'w-full rounded-xl border border-border bg-secondary px-3.5 py-2.5 text-base outline-none focus:ring-2 focus:ring-accent';
    $card = 'rounded-3xl border border-border bg-card p-5 md:p-6';
    $gender = old('gender', $profile?->gender?->value ?? 'Ladies');
@endphp

<x-layouts.site title="My account · Henna Box" noindex>
    <div class="mx-auto grid max-w-[640px] gap-5 pb-16 pt-4">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="flex size-12 items-center justify-center rounded-full bg-primary/15 text-accent">
                    <x-icon name="user-round" class="size-6" />
                </span>
                <div>
                    <h1 class="font-display text-3xl leading-tight">My account</h1>
                    <p class="break-all text-sm text-muted-foreground">{{ $user->email }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-full border border-border px-4 py-2 text-sm font-medium transition hover:border-accent hover:text-accent">
                    <x-icon name="log-out" class="size-4" /> Sign out
                </button>
            </form>
        </div>

        @if (session('status'))
            <p role="status" class="flex items-center gap-2 rounded-2xl bg-leaf/15 px-4 py-3 text-sm text-leaf-deep">
                <x-icon name="circle-check" class="size-4" /> {{ session('status') }}
            </p>
        @endif

        @if ($current)
            @include('partials.order-status', ['order' => $current, 'now' => $now, 'compact' => true])
        @endif

        <a href="{{ route('track') }}" class="flex w-full items-center justify-center gap-2 rounded-full border border-accent py-3 text-xs font-semibold uppercase tracking-wider text-accent hover:bg-secondary">
            <x-icon name="search" class="size-4" /> Track an order
        </a>

        {{-- My details --}}
        <section class="{{ $card }}">
            <h2 class="font-display text-2xl">My details</h2>
            <p class="mt-1 text-sm text-muted-foreground">Used to fill in your next order. Orders placed with this phone are added to your account.</p>
            <form method="POST" action="{{ route('account.profile') }}" class="mt-4 grid gap-4" novalidate>
                @csrf
                <div>
                    <label for="p-name" class="{{ $lab }}">Name</label>
                    <input id="p-name" name="full_name" autocomplete="name" maxlength="120" value="{{ old('full_name', $profile?->full_name) }}" class="{{ $input }}">
                    @error('full_name') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-phone" class="{{ $lab }}">Phone number</label>
                    <input id="p-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" maxlength="16" placeholder="10-digit mobile"
                           value="{{ old('phone', $profile?->phone) }}" class="{{ $input }}">
                    @error('phone') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
                </div>
                <fieldset>
                    <legend class="{{ $lab }}">Henna for</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['Ladies', 'Gents'] as $g)
                            <label class="flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-sm font-medium transition has-[:checked]:border-accent has-[:checked]:bg-secondary has-[:checked]:text-accent border-border">
                                <input type="radio" name="gender" value="{{ $g }}" class="sr-only" @checked($gender === $g)> {{ $g }}
                            </label>
                        @endforeach
                    </div>
                    @error('gender') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
                </fieldset>
                <button type="submit" class="rounded-full bg-primary px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">Save details</button>
            </form>
        </section>

        {{-- Order history --}}
        <section class="{{ $card }}">
            <h2 class="font-display text-2xl">My orders</h2>
            @if ($orders->isEmpty())
                <p class="mt-2 text-sm text-muted-foreground">No orders yet.</p>
                <a href="{{ route('order') }}" class="mt-4 inline-flex rounded-full bg-primary px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">Order a box</a>
            @else
                <ul class="mt-4 divide-y divide-border">
                    @foreach ($orders as $o)
                        <li class="flex items-start gap-3 py-3">
                            {{-- Swatch colour is the shade's own colour (data). --}}
                            <span class="mt-1 size-4 flex-none rounded-full" style="background: {{ $hexes[$o->shade_id] ?? '#8b4a28' }}" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                    <a href="{{ route('track', ['ref' => $o->ref]) }}" class="font-medium hover:text-accent hover:underline">{{ $o->ref }}</a>
                                    <span class="text-sm font-medium">{{ Catalog::rupees($o->total) }}</span>
                                </div>
                                <p class="text-sm text-muted-foreground">{{ $o->shade_id }} · {{ $o->size_id }} box · {{ $o->store->name }}</p>
                                <p class="text-xs text-muted-foreground">{{ $o->created_at->format('j M Y') }} · {{ TrackingText::status($o, $now)['title'] }}</p>
                                <a href="{{ route('order', ['shade' => $o->shade_id, 'size' => $o->size_id, 'store' => $o->store_id, 'again' => 1]) }}"
                                   class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-accent hover:underline">
                                    <x-icon name="rotate-ccw" class="size-3.5" /> Order again
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.site>
