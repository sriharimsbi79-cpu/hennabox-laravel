{{-- Order details table for emails. Needs $order (with store). --}}
@php
    $when = fn ($t) => $t->format('D, j M, g:i A');
    $rows = [
        'Reference' => $order->ref,
        'Shade' => $order->shade_id,
        'Box' => $order->size_id.' · '.$order->grams.' g',
        'Soak time' => $order->soak_hours.' hours',
        'Ready for pickup' => $when($order->pickup_at),
        'Collect by' => $when($order->use_by),
        'Store' => $order->store->name.', '.$order->store->address.', '.$order->store->town,
        'Total' => \App\Support\Catalog::rupees($order->total).' · '.\App\Support\TrackingText::payment($order),
    ];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;border-top:1px solid #e4dacb;font-size:14px;">
    @foreach ($rows as $k => $v)
        <tr>
            <td style="padding:9px 10px 9px 0;border-bottom:1px solid #e4dacb;color:#724f5c;white-space:nowrap;vertical-align:top;">{{ $k }}</td>
            <td style="padding:9px 0;border-bottom:1px solid #e4dacb;text-align:right;">{{ $v }}</td>
        </tr>
    @endforeach
</table>
