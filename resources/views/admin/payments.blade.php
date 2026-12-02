@use('App\Support\AdminReports')
@use('App\Support\Catalog')
<x-layouts.admin title="Payments" :scope="$scope">
    <x-admin.page-title title="Payments" hint="Money is counted by the day the order was placed.">
        <x-admin.btn as="a" variant="outline" href="{{ route('admin.payments.export', ['range' => $range]) }}"
                     :class="$inRangeCount === 0 ? 'pointer-events-none opacity-50' : ''" :aria-disabled="$inRangeCount === 0 ? 'true' : 'false'">
            <x-icon name="download" class="size-4" /> Download CSV
        </x-admin.btn>
    </x-admin.page-title>

    @if ($scope->isOwner())
        @php $ready = $razorpay['RAZORPAY_KEY_ID'] && $razorpay['RAZORPAY_KEY_SECRET']; @endphp
        <x-admin.card class="mb-5">
            <x-slot:title>Online payment (Razorpay) <x-admin.badge :tone="$ready ? 'ok' : 'bad'">{{ $ready ? 'On' : 'Off' }}</x-admin.badge></x-slot:title>
            <ul class="space-y-1.5 text-sm">
                @foreach ($razorpay as $name => $ok)
                    <li class="flex flex-wrap items-center gap-2">
                        <x-admin.badge :tone="$ok ? 'ok' : 'bad'">{{ $ok ? 'Found' : 'Missing' }}</x-admin.badge>
                        <code class="font-mono text-xs">{{ $name }}</code>
                        <span class="text-muted-foreground">· {{ $name === 'RAZORPAY_WEBHOOK_SECRET' ? 'Marks orders paid even if the customer closes the page' : 'Needed for online payment' }}</span>
                    </li>
                @endforeach
            </ul>
            @unless ($ready)
                <p class="mt-3 text-sm text-muted-foreground">Add the missing keys to the <code class="font-mono text-xs">.env</code> file on the server. Online payment is switched on in Phase 5.</p>
            @endunless
        </x-admin.card>
    @endif

    <x-admin.chips label="Date range" param="range" :current="$range" :options="['today' => 'Today', '7' => 'Last 7 days', '31' => 'Last 31 days']" />

    <section class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-admin.stat label="Collected" :value="Catalog::rupees($total['paid'])" tone="leaf" :sub="$total['count'].' orders'" />
        <x-admin.stat label="At counter" :value="Catalog::rupees($total['paidCounter'])" />
        <x-admin.stat label="Online" :value="Catalog::rupees($total['paidOnline'])" />
        <x-admin.stat label="Still due" :value="Catalog::rupees($total['due'])" :tone="$total['due'] ? 'accent' : null" />
    </section>

    <x-admin.card class="mt-5" title="Day by day">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[28rem] text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-muted-foreground">
                        <th class="py-2 pr-3 font-medium">Day</th>
                        <th class="py-2 pr-3 text-right font-medium">Orders</th>
                        <th class="py-2 pr-3 text-right font-medium">Counter</th>
                        <th class="py-2 pr-3 text-right font-medium">Online</th>
                        <th class="py-2 pr-3 text-right font-medium">Collected</th>
                        <th class="py-2 text-right font-medium">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($days as $d)
                        <tr>
                            <td class="py-2 pr-3">{{ $d['day']->format('D j M') }}</td>
                            <td class="py-2 pr-3 text-right">{{ $d['m']['count'] }}</td>
                            <td class="py-2 pr-3 text-right">{{ Catalog::rupees($d['m']['paidCounter']) }}</td>
                            <td class="py-2 pr-3 text-right">{{ Catalog::rupees($d['m']['paidOnline']) }}</td>
                            <td class="py-2 pr-3 text-right font-medium">{{ Catalog::rupees($d['m']['paid']) }}</td>
                            <td class="py-2 text-right text-muted-foreground">{{ Catalog::rupees($d['m']['due']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-admin.card title="To collect at the counter">
            @if ($dueActive->isEmpty())
                <x-admin.empty>No payments waiting.</x-admin.empty>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($dueActive as $o)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-secondary/60 px-3 py-2.5">
                            <span>
                                <b class="font-medium">{{ $o->customer_name }}</b> · {{ Catalog::rupees($o->total) }}
                                <span class="block text-xs text-muted-foreground">{{ $o->store->name }} · ready {{ AdminReports::when($o->pickup_at) }}</span>
                            </span>
                            @if ($o->payment_method === \App\Enums\PaymentMethod::Counter)
                                <form method="POST" action="{{ route('admin.orders.paid', $o) }}">
                                    @csrf
                                    <x-admin.btn variant="outline">Mark paid</x-admin.btn>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>

        <x-admin.card title="Refunds to give">
            @if ($refunds->isEmpty())
                <x-admin.empty>No refunds pending.</x-admin.empty>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($refunds as $o)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-destructive/5 px-3 py-2.5">
                            <span>
                                <b class="font-medium">{{ $o->customer_name }}</b> · {{ Catalog::rupees($o->total) }}
                                <span class="block text-xs text-muted-foreground">{{ $o->ref }} · {{ $o->razorpay_payment_id ?? ($o->payment_method->value === 'online' ? 'online' : 'counter') }}</span>
                            </span>
                            <form method="POST" action="{{ route('admin.orders.refunded', $o) }}">
                                @csrf
                                <x-admin.btn variant="outline">Mark refunded</x-admin.btn>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>
    </div>
</x-layouts.admin>
