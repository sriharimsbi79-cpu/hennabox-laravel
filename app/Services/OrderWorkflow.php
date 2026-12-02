<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\ActionRefused;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Moving an order along, as the store does it:
 * new → soaking → ready → collected, or cancelled while still active.
 *
 * Rules (from the old app's admin pages and database rules):
 * - Only the next step is allowed; no going back.
 * - An unpaid online order cannot start soaking.
 * - Starting to soak uses one box of that size from the store's stock.
 * - Cancelling: money already paid becomes "refund due"; money not yet
 *   paid becomes "no payment". A box already soaked is not returned to stock.
 * - Counter orders are marked paid by the store; refunds are marked done by hand.
 * - Marking ready emails a signed-in customer (new; the old app sent no emails).
 */
class OrderWorkflow
{
    public const NEXT = [
        'new' => OrderStatus::Soaking,
        'soaking' => OrderStatus::Ready,
        'ready' => OrderStatus::Collected,
    ];

    public const ACTION = [
        'new' => 'Start soaking',
        'soaking' => 'Mark ready',
        'ready' => 'Mark collected',
    ];

    public const DONE = [
        'soaking' => 'Soaking started. One box used from stock.',
        'ready' => 'Marked ready for pickup.',
        'collected' => 'Marked collected.',
    ];

    public function __construct(private StockService $stock, private OrderMailer $mailer) {}

    /** Move to the next step. Returns the message to show. */
    public function advance(Order $order, ?User $by): string
    {
        return DB::transaction(function () use ($order, $by) {
            $o = $this->locked($order);
            $next = self::NEXT[$o->status->value] ?? throw new ActionRefused("This order is already {$o->status->label()}.");

            if ($next === OrderStatus::Soaking) {
                if ($o->awaitingPayment()) {
                    throw new ActionRefused('Waiting for payment. Start soaking after the customer pays online.');
                }
                $this->stock->useForOrder($o, $by);
            }

            $o->update(['status' => $next]);
            $order->setRawAttributes($o->getAttributes(), true);

            if ($next === OrderStatus::Ready) {
                $this->mailer->ready($o); // signed-in customers get a "ready to collect" email
            }

            return self::DONE[$next->value];
        });
    }

    /** Start soaking every order in the list that is waiting to soak. Returns how many started. */
    public function startAll(iterable $orders, ?User $by): int
    {
        $n = 0;
        foreach ($orders as $order) {
            if ($order->status === OrderStatus::New && ! $order->awaitingPayment()) {
                $this->advance($order, $by);
                $n++;
            }
        }

        return $n;
    }

    public function cancel(Order $order): string
    {
        return DB::transaction(function () use ($order) {
            $o = $this->locked($order);
            if (! $o->isActive()) {
                throw new ActionRefused("This order is already {$o->status->label()}.");
            }
            $o->update([
                'status' => OrderStatus::Cancelled,
                'payment_status' => $o->payment_status === PaymentStatus::Paid ? PaymentStatus::RefundDue : PaymentStatus::Void,
            ]);
            $order->setRawAttributes($o->getAttributes(), true);

            return $o->payment_status === PaymentStatus::RefundDue
                ? 'Order cancelled. Refund the customer, then mark it refunded on Payments.'
                : 'Order cancelled.';
        });
    }

    /** Counter payment received. */
    public function markPaid(Order $order): string
    {
        return DB::transaction(function () use ($order) {
            $o = $this->locked($order);
            if ($o->payment_method !== PaymentMethod::Counter || $o->payment_status !== PaymentStatus::Due || $o->status === OrderStatus::Cancelled) {
                throw new ActionRefused('Only an unpaid counter order can be marked paid.');
            }
            $o->update(['payment_status' => PaymentStatus::Paid]);
            $order->setRawAttributes($o->getAttributes(), true);

            return 'Payment recorded.';
        });
    }

    public function markRefunded(Order $order): string
    {
        return DB::transaction(function () use ($order) {
            $o = $this->locked($order);
            if ($o->payment_status !== PaymentStatus::RefundDue) {
                throw new ActionRefused('Only an order with a refund due can be marked refunded.');
            }
            $o->update(['payment_status' => PaymentStatus::Refunded]);
            $order->setRawAttributes($o->getAttributes(), true);

            return 'Marked refunded.';
        });
    }

    private function locked(Order $order): Order
    {
        return Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
    }
}
