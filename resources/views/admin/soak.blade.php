@use('App\Support\AdminReports')
<x-layouts.admin title="Soak plan" :scope="$scope" autorefresh>
    <x-admin.page-title title="Soak plan" hint="Mix these at the time shown. Boxes of the same shade at the same time are added together." />

    @if ($days->isEmpty())
        <x-admin.empty>No boxes waiting to be soaked.</x-admin.empty>
    @else
        <div class="space-y-6">
            @foreach ($days as $groups)
                @php $first = $groups->first()['at']; @endphp
                <section>
                    <h2 class="mb-2 font-display text-xl">{{ $first->isToday() ? 'Today' : ($first->isTomorrow() ? 'Tomorrow' : $first->format('l j M')) }}</h2>
                    <ul class="space-y-3">
                        @foreach ($groups as $g)
                            @php $due = $g['at']->lte($now); $n = $g['orders']->count(); @endphp
                            <li class="rounded-2xl border p-4 {{ $due ? 'border-destructive/50 bg-destructive/5' : 'border-border bg-card' }}">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="flex items-center gap-2 text-sm text-muted-foreground">
                                            <x-icon name="clock" class="size-4 text-accent" /> {{ $g['at']->format('g:i A') }}
                                            @if ($due) <x-admin.badge tone="solid-bad">Start now</x-admin.badge> @endif
                                        </p>
                                        <p class="mt-1 flex items-center gap-2 font-display text-2xl">
                                            <x-admin.swatch :hex="$hexes[$g['shade']] ?? null" class="size-4" /> {{ $g['shade'] }} · {{ $g['grams'] }} g
                                        </p>
                                        <p class="text-sm text-muted-foreground">{{ $n }} {{ $n === 1 ? 'box' : 'boxes' }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('admin.soak.start') }}">
                                        @csrf
                                        <input type="hidden" name="group" value="{{ $g['key'] }}">
                                        <x-admin.btn><x-icon name="droplets" class="size-4" /> {{ $n > 1 ? 'Start all' : 'Start soaking' }}</x-admin.btn>
                                    </form>
                                </div>
                                <ul class="mt-3 divide-y divide-border rounded-xl bg-secondary/50 text-sm">
                                    @foreach ($g['orders'] as $o)
                                        <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                                            <span><b class="font-medium">{{ $o->customer_name }}</b> · {{ $o->size_id }} {{ $o->grams }} g · {{ $o->store->name }}</span>
                                            <span class="text-xs text-muted-foreground">{{ $o->ref }} · ready {{ AdminReports::when($o->pickup_at) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif

    <x-admin.card class="mt-8" title="Soaking now">
        @if ($soaking->isEmpty())
            <x-admin.empty>Nothing is soaking right now.</x-admin.empty>
        @else
            <ul class="space-y-2 text-sm">
                @foreach ($soaking as $o)
                    @php $done = $o->pickup_at->lte($now); @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-secondary/60 px-3 py-2.5">
                        <span class="flex items-center gap-2">
                            <x-admin.swatch :hex="$hexes[$o->shade_id] ?? null" />
                            <b class="font-medium">{{ $o->customer_name }}</b> · {{ $o->shade_id }} {{ $o->size_id }} · {{ $o->store->name }}
                        </span>
                        <span class="flex items-center gap-3">
                            <span class="text-xs {{ $done ? 'font-semibold text-leaf-deep' : 'text-muted-foreground' }}">{{ $done ? 'Ready now' : 'Ready '.AdminReports::when($o->pickup_at) }}</span>
                            <form method="POST" action="{{ route('admin.orders.advance', $o) }}">
                                @csrf
                                <x-admin.btn variant="outline">Mark ready</x-admin.btn>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    @if ($waitingPay > 0)
        <p class="mt-4 text-sm text-muted-foreground">{{ $waitingPay }} online {{ $waitingPay === 1 ? 'order is' : 'orders are' }} waiting for payment and not shown in the plan yet.</p>
    @endif
</x-layouts.admin>
