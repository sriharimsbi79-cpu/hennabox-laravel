<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "Ready to collect" with the collect-by time and directions. */
class OrderReady extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your henna is ready to collect ({$this->order->ref})");
    }

    public function content(): Content
    {
        $this->order->loadMissing('store');

        return new Content(view: 'mail.order-ready');
    }
}
