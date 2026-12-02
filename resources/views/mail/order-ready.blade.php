@extends('mail.layout', ['preheader' => 'Collect before '.$order->use_by->format('D j M, g:i A')])
@section('body')
    <p style="margin:0 0 6px;font-size:12px;letter-spacing:0.18em;text-transform:uppercase;color:#b4065f;">Ready to collect</p>
    <h1 style="margin:0;font-family:'Rozha One',Georgia,serif;font-size:28px;font-weight:normal;line-height:1.2;">Your henna is ready</h1>
    <p style="margin:14px 0 0;">Your box is waiting at <b>{{ $order->store->name }}</b>. Please collect it before
        <b>{{ $order->use_by->format('D, j M, g:i A') }}</b>.</p>
    @include('mail.partials-order', ['order' => $order])
    @include('mail.partials-button', ['url' => \App\Support\TrackingText::mapsUrl($order), 'label' => 'Directions to the store'])
@endsection
