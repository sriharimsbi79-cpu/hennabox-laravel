{{--
    Admin layout: sidebar (desktop), menu drawer + bottom tabs (phone),
    store picker, flash messages.
    <x-layouts.admin title="Orders" :scope="$scope" [autorefresh]>...</x-layouts.admin>
--}}
@props(['title', 'scope', 'autorefresh' => false])
@php
    $items = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'tab' => true],
        ['route' => 'admin.orders', 'label' => 'Orders', 'icon' => 'clipboard-list', 'tab' => true],
        ['route' => 'admin.soak', 'label' => 'Soak plan', 'icon' => 'droplets', 'tab' => true],
        ['route' => 'admin.payments', 'label' => 'Payments', 'icon' => 'wallet', 'tab' => true],
        ['route' => 'admin.stock', 'label' => 'Box stock', 'icon' => 'package'],
        ['route' => 'admin.stores', 'label' => 'Stores', 'icon' => 'store', 'owner' => true],
        ['route' => 'admin.shades', 'label' => 'Shades', 'icon' => 'palette', 'owner' => true],
        ['route' => 'admin.sizes', 'label' => 'Box sizes', 'icon' => 'ruler', 'owner' => true],
        ['route' => 'admin.staff', 'label' => 'Staff', 'icon' => 'users', 'owner' => true],
    ];
    $items = array_values(array_filter($items, fn ($i) => empty($i['owner']) || $scope->isOwner()));
    $email = auth()->user()->email;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Henna Box admin</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Rozha+One&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background font-sans text-foreground antialiased"
      @if ($autorefresh) data-autorefresh="60" @endif>

    {{-- Flash message --}}
    @if (session('status') || session('error'))
        @php $bad = (bool) session('error'); @endphp
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, {{ $bad ? 8000 : 4000 }})"
             class="fixed inset-x-0 top-3 z-50 flex justify-center px-4" role="{{ $bad ? 'alert' : 'status' }}">
            <div class="flex max-w-md items-start gap-3 rounded-2xl px-4 py-3 text-sm shadow-lg {{ $bad ? 'bg-destructive text-destructive-foreground' : 'bg-leaf-deep text-primary-foreground' }}">
                <span class="flex-1">{{ session('error') ?? session('status') }}</span>
                <button type="button" @click="show = false" aria-label="Close message" class="opacity-80 hover:opacity-100"><x-icon name="x" class="size-4" /></button>
            </div>
        </div>
    @endif

    <div x-data="{ menu: false }" @keydown.escape.window="menu = false">
        {{-- Desktop sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col justify-between border-r border-border bg-card p-5 lg:flex">
            <div class="space-y-7">
                @include('admin.partials.brand', ['scope' => $scope])
                @include('admin.partials.nav', ['items' => $items])
            </div>
            @include('admin.partials.account', ['email' => $email])
        </aside>

        {{-- Phone menu --}}
        <div x-show="menu" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
            <div class="absolute inset-0 bg-foreground/40" @click="menu = false"></div>
            <div class="relative flex h-full w-72 max-w-[85vw] flex-col justify-between bg-card p-5 shadow-2xl">
                <div class="space-y-7">
                    <div class="flex items-start justify-between">
                        @include('admin.partials.brand', ['scope' => $scope])
                        <button type="button" @click="menu = false" aria-label="Close menu" class="rounded-full p-1.5 hover:bg-secondary"><x-icon name="x" class="size-5" /></button>
                    </div>
                    @include('admin.partials.nav', ['items' => $items])
                </div>
                @include('admin.partials.account', ['email' => $email])
            </div>
        </div>

        <div class="lg:pl-60">
            <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-border bg-background/95 px-4 py-3 backdrop-blur sm:px-6">
                <div class="flex items-center gap-2">
                    <button type="button" @click="menu = true" aria-label="Open menu" class="rounded-full p-2 hover:bg-secondary lg:hidden"><x-icon name="menu" class="size-5" /></button>
                    <span class="font-display text-xl lg:hidden">Henna Box</span>
                </div>
                @if ($scope->isOwner())
                    <form method="POST" action="{{ route('admin.store-filter') }}">
                        @csrf
                        <select name="store" aria-label="Store" onchange="this.form.submit()"
                                class="max-w-[11rem] rounded-full border border-border bg-secondary px-3.5 py-1.5 text-sm outline-none focus:ring-2 focus:ring-accent">
                            <option value="all" @selected($scope->all())>All stores</option>
                            @foreach ($scope->stores()->where('archived', false) as $s)
                                <option value="{{ $s->id }}" @selected($scope->store === $s->id)>{{ $s->name }}{{ $s->active ? '' : ' (closed)' }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="ml-2 text-sm text-accent">Show</button></noscript>
                    </form>
                @else
                    <span class="rounded-full border border-border bg-secondary px-3.5 py-1.5 text-sm">{{ $scope->label() }}</span>
                @endif
            </header>

            <main class="mx-auto max-w-6xl px-4 pb-28 pt-6 sm:px-6 lg:pb-12">
                {{ $slot }}
            </main>
        </div>

        {{-- Phone bottom tabs --}}
        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-border bg-card pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Quick">
            @foreach (array_filter($items, fn ($i) => ! empty($i['tab'])) as $i)
                @php $on = request()->routeIs($i['route']); @endphp
                <a href="{{ route($i['route']) }}" @if ($on) aria-current="page" @endif
                   class="flex flex-col items-center gap-0.5 py-2.5 text-[11px] {{ $on ? 'text-accent' : 'text-muted-foreground' }}">
                    <x-icon :name="$i['icon']" class="size-5" /> {{ $i['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    @if ($autorefresh)
        {{-- Keep the lists fresh (the old app re-read every 30 s). Never while someone is typing. --}}
        <script>
            setInterval(() => {
                const typing = document.activeElement && ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName);
                if (!typing && document.visibilityState === 'visible') location.reload();
            }, 60000);
        </script>
    @endif
</body>
</html>
