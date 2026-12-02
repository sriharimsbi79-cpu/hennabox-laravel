<?php

namespace App\Services;

use App\Mail\OrderConfirmed;
use App\Mail\OrderReady;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails to customers about their order. Only signed-in customers have an
 * email address (guests give a phone number), so guest orders get none; their
 * ticket goes on WhatsApp as before.
 *
 * Emails are queued and sent by the scheduler (cron, every minute), so a slow
 * or broken mail server never slows down or breaks placing or moving an order.
 */
class OrderMailer
{
    /** Call when an order has been placed (Phase 2 order page). */
    public function placed(Order $order): void
    {
        $this->send($order, new OrderConfirmed($order));
    }

    /** Called when the store marks an order ready. */
    public function ready(Order $order): void
    {
        $this->send($order, new OrderReady($order));
    }

    private function send(Order $order, $mail): void
    {
        $email = $order->customer?->email;
        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->queue($mail);
        } catch (Throwable $e) {
            Log::warning("Could not queue email for order {$order->ref}: ".$e->getMessage());
        }
    }
}
