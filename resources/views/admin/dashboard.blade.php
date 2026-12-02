@use('App\Support\AdminReports')
@use('App\Support\Catalog')
@php $m = $stats['money']; @endphp
<x-layouts.admin title="Today" :scope="$scope" autorefresh>
    <x-admin.page-title title="Today" :hint="$now->format('l j F').' · '.$scope->label()" />

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-admin.stat label="Orders today" :value="$stats['placedToday']" tone="accent" />
        <x-admin.stat label="Soak now" :value="$stats['soakNow']" :tone="$stats['soakNow'] ? 'bad' : null" sub="Time to start soaking" />
        <x-admin.stat label="Soaking" :value="$stats['soaking']" />
        <x-admin.stat label="Ready to collect" :value="$stats['ready']" tone="leaf" />
        <x-admin.stat label="Collected today" :value="Catalog::rupees($m['paid'])" tone="leaf"
                      :sub="'Counter '.Catalog::rupees($m['paidCounter']).' · Online '.Catalog::rupees($m['paidOnline'])" />
        <x-admin.stat label="Past collect-by" :value="$stats['overdue']" :tone="$stats['overdue'] ? 'bad' : null" sub="Call these customers" />
    </section>

    @if ($lowStock->isNotEmpty())
        <x-admin.card class="mt-5 border-destructive/40">
            <x-slot:title><x-icon name="package" class="size-5 text-destructive" /> Low box stock</x-slot:title>
            <ul class="flex flex-wrap gap-2 text-sm">
                @foreach ($lowStock as $r)
                    <li class="rounded-full bg-destructive/10 px-3 py-1 text-destructive">{{ $scope->placeName($r->location) }} · {{ $r->size_id }}: <b>{{ $r->qty }}</b></li>
                @endforeach
            </ul>
            <a href="{{ route('admin.stock') }}" class="mt-3 inline-block text-sm font-semibold text-accent hover:underline">Open box stock →</a>
        </x-admin.card>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-admin.card>
            <x-slot:title><x-icon name="droplets" class="size-5 text-leaf" /> Next to soak</x-slot:title>
            @if ($nextSoak->isEmpty())
                <x-admin.empty>Nothing waiting to be soaked.</x-admin.empty>
            @else
                <ul class="space-y-2">
                    @foreach ($nextSoak as $g)
                        @php $due = $g['at']->lte($now); $n = $g['orders']->count(); @endphp
                        <li class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 {{ $due ? 'bg-destructive/10' : 'bg-secondary/60' }}">
                            <span class="flex items-center gap-2 text-sm">
                                <x-admin.swatch :hex="$hexes[$g['shade']] ?? null" />
                                <b class="font-medium">{{ $g['shade'] }}</b> · {{ $g['grams'] }} g · {{ $n }} {{ $n === 1 ? 'box' : 'boxes' }}
                            </span>
                            <span class="text-xs {{ $due ? 'font-semibold text-destructive' : 'text-muted-foreground' }}">{{ $due ? 'Start now' : AdminReports::when($g['at']) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('admin.soak') }}" class="mt-3 inline-block text-sm font-semibold text-accent hover:underline">Open soak plan →</a>
        </x-admin.card>

        <x-admin.card>
            <x-slot:title><x-icon name="triangle-alert" class="size-5 text-accent" /> Ready to collect</x-slot:title>
            @if ($readyList->isEmpty())
                <x-admin.empty>No boxes waiting for pickup.</x-admin.empty>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($readyList as $o)
                        @php $late = $o->use_by->lt($now); @endphp
                        <li class="flex items-center justify-between gap-3 rounded-xl bg-secondary/60 px-3 py-2.5">
                            <span>
                                <b class="font-medium">{{ $o->customer_name }}</b> · {{ $o->shade_id }} {{ $o->size_id }}
                                <span class="block text-xs text-muted-foreground">{{ $o->store->name }}</span>
                            </span>
                            <span class="text-right text-xs {{ $late ? 'font-semibold text-destructive' : 'text-muted-foreground' }}">{{ $late ? 'Past collect-by' : 'Collect by '.AdminReports::when($o->use_by) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('admin.orders') }}" class="mt-3 inline-block text-sm font-semibold text-accent hover:underline">Open orders →</a>
        </x-admin.card>
    </div>

    <h2 class="mb-3 mt-8 font-display text-xl">Latest orders</h2>
    @if ($latest->isEmpty())
        <x-admin.empty>No orders yet. New orders from the website will show here.</x-admin.empty>
    @else
        <ul class="space-y-3">
            @foreach ($latest as $o)
                @include('admin.partials.order-card', ['o' => $o])
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
