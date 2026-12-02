<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Finding a customer's orders. A customer must give the order's reference
 * AND the phone number used for it (like the old track_order function),
 * unless the order is saved to their signed-in account.
 */
class OrderLookup
{
    public function find(string $ref, string $phone): ?Order
    {
        return Order::query()->with('store')->where('ref', $ref)->where('phone', $phone)->first();
    }

    /** The order, if this signed-in customer owns it. */
    public function findForUser(string $ref, User $user): ?Order
    {
        return Order::query()->with('store')->where('ref', $ref)->where('customer_id', $user->id)->first();
    }

    /** Orders from a list of references that were placed with this phone (old track_orders). */
    public function findMany(array $refs, string $phone): Collection
    {
        if ($refs === []) {
            return collect();
        }

        return Order::query()->with('store')
            ->whereIn('ref', array_slice($refs, 0, 20))
            ->where('phone', $phone)
            ->latest()
            ->get();
    }

    /** Orders saved to the account, newest first (old my_orders, limit 30). */
    public function forUser(User $user, int $limit = 30): Collection
    {
        return Order::query()->with('store')->where('customer_id', $user->id)->latest()->limit($limit)->get();
    }

    /**
     * Add guest orders to the account (old claim_orders): only orders from
     * the list that were placed with this phone and belong to nobody yet.
     * Returns how many were added.
     */
    public function claim(User $user, array $refs, ?string $phone): int
    {
        if ($refs === [] || $phone === null) {
            return 0;
        }

        return Order::query()
            ->whereIn('ref', array_slice($refs, 0, 20))
            ->where('phone', $phone)
            ->whereNull('customer_id')
            ->update(['customer_id' => $user->id]);
    }
}
