@extends('mail.layout', ['preheader' => 'Order '.$order->ref.' · ready '.$order->pickup_at->format('D j M, g:i A')])
@section('body')
    <p style="margin:0 0 6px;font-size:12px;letter-spacing:0.18em;text-transform:uppercase;color:#b4065f;">Order received</p>
    <h1 style="margin:0;font-family:'Rozha One',Georgia,serif;font-size:28px;font-weight:normal;line-height:1.2;">Thank you, {{ $order->customer_name }}!</h1>
    <p style="margin:14px 0 0;">We will grind and soak your fresh henna. Your box will be ready for pickup at
        <b>{{ $order->pickup_at->format('D, j M, g:i A') }}</b>.</p>
    @include('mail.partials-order', ['order' => $order])
    @include('mail.partials-button', ['url' => route('track', ['ref' => $order->ref]), 'label' => 'Track your order'])
    <p style="margin:14px 0 0;font-size:13px;color:#724f5c;">Please collect it before {{ $order->use_by->format('D, j M, g:i A') }}. After that the henna is over-soaked.</p>
@endsection
