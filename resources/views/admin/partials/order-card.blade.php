{{-- One order with its buttons. Needs $o (with store), $now, $hexes. --}}
@use('App\Support\AdminReports')
@use('App\Support\Catalog')
@use('App\Support\Phone')
@use('App\Services\OrderWorkflow')
@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentMethod')
@use('App\Enums\PaymentStatus')
@php
    $statusTone = match ($o->status) {
        OrderStatus::New => 'accent',
        OrderStatus::Soaking => 'warn',
        OrderStatus::Ready => 'ok',
        OrderStatus::Collected => 'muted',
        OrderStatus::Cancelled => 'bad',
    };
    $pay = AdminReports::paymentBadge($o);
    $action = OrderWorkflow::ACTION[$o->status->value] ?? null;
    $waiting = $o->awaitingPayment();
    $flag = null;
    if ($o->status === OrderStatus::New && $now->gte($o->soak_start)) {
        $flag = 'Start soaking now';
    } elseif ($o->status === OrderStatus::Ready && $now->gt($o->use_by)) {
        $flag = 'Past collect-by time';
    }
    $canPay = $o->payment_method === PaymentMethod::Counter && $o->payment_status === PaymentStatus::Due && $o->isActive();
    $canRefund = $o->payment_status === PaymentStatus::RefundDue;
    $info = [
        'Shade' => null,
        'Box' => $o->size_id.' · '.$o->grams.' g',
        'Store' => $o->store->name,
        'Ordered' => AdminReports::when($o->created_at),
        'Start soaking ('.$o->soak_hours.' h)' => AdminReports::when($o->soak_start),
        'Ready for pickup' => AdminReports::when($o->pickup_at),
        'Collect by' => AdminReports::when($o->use_by),
        'Payment' => ($o->payment_method === PaymentMethod::Online ? 'Online' : 'At counter').($o->razorpay_payment_id ? ' · '.$o->razorpay_payment_id : ''),
    ];
@endphp
<li class="rounded-2xl border border-border bg-card p-4 md:p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="flex flex-wrap items-center gap-2">
                <b class="font-display text-lg font-normal">{{ $o->customer_name }}</b>
                <x-admin.badge :tone="$statusTone">{{ $o->status->label() }}</x-admin.badge>
                <x-admin.badge :tone="$pay['tone']">{{ $pay['text'] }}</x-admin.badge>
                @if ($o->apply_service)
                    <x-admin.badge tone="accent">In-store apply (+{{ Catalog::rupees($o->service_fee) }})</x-admin.badge>
                @endif
                @if ($o->coupon_code)
                    <x-admin.badge tone="ok">{{ $o->coupon_code }} (−{{ Catalog::rupees($o->discount) }})</x-admin.badge>
                @endif
                @if ($flag)
                    <x-admin.badge tone="solid-bad">{{ $flag }}</x-admin.badge>
                @endif
            </p>
            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                <span>{{ $o->ref }}</span>
                <span>{{ $o->who->value }}</span>
                <a href="tel:+91{{ $o->phone }}" class="inline-flex items-center gap-1 text-accent hover:underline"><x-icon name="phone" class="size-3.5" /> {{ Phone::pretty($o->phone) }}</a>
                <a href="https://wa.me/91{{ $o->phone }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-accent hover:underline"><x-icon name="message-circle" class="size-3.5" /> WhatsApp</a>
            </p>
        </div>
        <p class="font-display text-xl">{{ Catalog::rupees($o->total) }}</p>
    </div>

    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm md:grid-cols-4">
        @foreach ($info as $label => $value)
            <div>
                <dt class="text-[11px] uppercase tracking-wider text-muted-foreground">{{ $label }}</dt>
                <dd class="mt-0.5 [overflow-wrap:anywhere]">
                    @if ($label === 'Shade')
                        <span class="inline-flex items-center gap-2"><x-admin.swatch :hex="$hexes[$o->shade_id] ?? null" /> {{ $o->shade_id }}</span>
                    @else
                        {{ $value }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>

    @if ($action || $o->isActive() || $canRefund)
        <div class="mt-4 flex flex-wrap gap-2 border-t border-dashed border-border pt-4">
            @if ($action)
                <form method="POST" action="{{ route('admin.orders.advance', $o) }}">
                    @csrf
                    <x-admin.btn :disabled="$waiting">{{ $waiting ? 'Waiting for payment' : $action }}</x-admin.btn>
                </form>
            @endif
            @if ($canPay)
                <form method="POST" action="{{ route('admin.orders.paid', $o) }}">
                    @csrf
                    <x-admin.btn variant="outline">Mark paid</x-admin.btn>
                </form>
            @endif
            @if ($canRefund)
                <form method="POST" action="{{ route('admin.orders.refunded', $o) }}">
                    @csrf
                    <x-admin.btn variant="outline">Mark refunded</x-admin.btn>
                </form>
            @endif
            @if ($o->isActive())
                <form method="POST" action="{{ route('admin.orders.cancel', $o) }}"
                      onsubmit="return confirm(@js('Cancel order '.$o->ref.' for '.$o->customer_name.'?'))">
                    @csrf
                    <x-admin.btn variant="danger"><x-icon name="x" class="size-4" /> Cancel</x-admin.btn>
                </form>
            @endif
        </div>
    @endif
</li>
