{{-- Top header + ☰ menu drawer (Alpine). Expects $here: home|order|track|blog|'' --}}
@php
    $desktopLink = fn (bool $active) => 'rounded-full px-3.5 py-2 text-sm font-medium transition '
        .($active ? 'bg-secondary text-accent' : 'text-muted-foreground hover:text-foreground');
    $row = fn (bool $active) => 'flex items-center gap-3.5 rounded-xl px-3.5 py-3 text-base transition '
        .($active ? 'bg-secondary text-accent' : 'text-foreground hover:bg-secondary');
    $icon = 'size-5 flex-none text-accent';
    $help = \App\Support\Catalog::whatsappUrl('Hi Henna Box! I have a question.');
    $open = \App\Support\Catalog::hourLabel(config('hennabox.store_open'));
    $close = \App\Support\Catalog::hourLabel(config('hennabox.store_close'));
    $signedIn = auth()->check();
    $accountUrl = $signedIn ? route('account') : route('login');
    $accountLabel = $signedIn ? 'My account' : 'Sign in';
@endphp
<div x-data="{ open: false }" x-effect="document.body.style.overflow = open ? 'hidden' : ''" @keydown.escape.window="open = false">
    <header class="flex items-center justify-between gap-4 py-5">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 whitespace-nowrap font-display text-2xl">
            <x-leaf /> Henna Box
        </a>

        <nav aria-label="Main" class="hidden items-center gap-1 lg:flex">
            <a href="{{ url('/order') }}" class="{{ $desktopLink($here === 'order') }}">Order a box</a>
            <a href="{{ url('/track') }}" class="{{ $desktopLink($here === 'track') }}">Track order</a>
            <a href="{{ url('/blog') }}" class="{{ $desktopLink($here === 'blog') }}">Messy Look</a>
            <a href="{{ url('/') }}#stores" class="{{ $desktopLink(false) }}">Stores</a>
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ $accountUrl }}"
               class="hidden items-center gap-2 rounded-full border border-accent/40 bg-secondary/60 px-3.5 py-2 text-xs font-medium text-accent transition hover:border-accent hover:bg-secondary lg:flex">
                <x-icon name="user-round" class="size-4" /> {{ $accountLabel }}
            </a>
            <button type="button" @click="open = true" aria-label="Open menu" :aria-expanded="open"
                    class="flex size-11 items-center justify-center rounded-full border border-border bg-card text-foreground transition hover:border-accent hover:text-accent">
                <x-icon name="menu" class="size-5" />
            </button>
        </div>
    </header>

    <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex justify-end" role="dialog" aria-modal="true" aria-label="Menu">
        <button type="button" aria-label="Close menu" @click="open = false" class="absolute inset-0 bg-foreground/40"></button>
        <aside class="relative flex h-full w-[86vw] max-w-[360px] flex-col overflow-y-auto bg-background px-4 pb-6 shadow-xl">
            <div class="flex items-center justify-between py-5 pl-2">
                <span class="flex items-center gap-2.5 font-display text-2xl"><x-leaf /> Henna Box</span>
                <button type="button" @click="open = false" aria-label="Close menu"
                        class="flex size-11 items-center justify-center rounded-full text-muted-foreground transition hover:bg-secondary hover:text-foreground">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <nav aria-label="Menu" class="grid gap-1" @click="$event.target.closest('a') && (open = false)">
                <a href="{{ url('/') }}" class="{{ $row($here === 'home') }}"><x-icon name="house" :class="$icon" /> Home</a>
                <a href="{{ url('/order') }}" class="{{ $row($here === 'order') }}"><x-icon name="shopping-bag" :class="$icon" /> Order a box</a>
                <a href="{{ url('/track') }}" class="{{ $row($here === 'track') }}"><x-icon name="package-search" :class="$icon" /> Track order</a>
                <a href="{{ url('/blog') }}" class="{{ $row($here === 'blog') }}"><x-icon name="book-open" :class="$icon" /> Messy Look</a>
                <div class="my-2 border-t border-border"></div>
                <a href="{{ url('/') }}#how" class="{{ $row(false) }}"><x-icon name="list-ordered" :class="$icon" /> How it works</a>
                <a href="{{ url('/') }}#shades" class="{{ $row(false) }}"><x-icon name="palette" :class="$icon" /> Shades</a>
                <a href="{{ url('/') }}#prices" class="{{ $row(false) }}"><x-icon name="indian-rupee" :class="$icon" /> Prices</a>
                <a href="{{ url('/') }}#stores" class="{{ $row(false) }}"><x-icon name="store" :class="$icon" /> Stores &amp; timings</a>
                <a href="{{ $help }}" target="_blank" rel="noopener noreferrer" class="{{ $row(false) }}"><x-icon name="message-circle" :class="$icon" /> Help on WhatsApp</a>
            </nav>

            <div class="mt-auto border-t border-border pt-4">
                <a href="{{ $accountUrl }}"
                   class="flex w-full items-center justify-center gap-2 rounded-full bg-primary px-6 py-3.5 text-sm font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">
                    <x-icon name="user-round" class="size-4" /> {{ $accountLabel }}
                </a>
                <p class="mt-3 text-center text-xs text-muted-foreground">Stores open daily {{ $open }} – {{ $close }}</p>
            </div>
        </aside>
    </div>
</div>
