<?php

namespace App\Services;

use App\Enums\StockMoveKind;
use App\Exceptions\ActionRefused;
use App\Models\BoxSize;
use App\Models\Order;
use App\Models\Stock;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Box stock. Every change is one database transaction that updates the count
 * and writes a line of history, like the old stock_* database functions.
 *
 * - add:    new boxes arrive at main stock (owner)
 * - send:   main stock → a store; main must have enough (owner)
 * - adjust: an admin counted the boxes; the count is set to the real number
 * - use:    one box is used at the store when an order starts soaking. This is
 *           never blocked: a count below zero shows "count is off" in red.
 */
class StockService
{
    public const MAX_QTY = 10000;

    public function add(string $sizeId, int $qty, ?string $note, ?User $by): void
    {
        $this->checkQty($qty);
        $this->checkSize($sizeId);

        DB::transaction(function () use ($sizeId, $qty, $note, $by) {
            $row = $this->row(Stock::MAIN, $sizeId);
            $row->increment('qty', $qty);
            $this->log(StockMoveKind::Add, $sizeId, $qty, null, Stock::MAIN, $note, $by);
        });
    }

    public function send(string $sizeId, string $storeId, int $qty, ?string $note, ?User $by): void
    {
        $this->checkQty($qty);
        $this->checkSize($sizeId);
        $store = Store::query()->whereKey($storeId)->where('archived', false)->first()
            ?? throw new ActionRefused('Choose a store.');

        DB::transaction(function () use ($sizeId, $store, $qty, $note, $by) {
            $main = $this->row(Stock::MAIN, $sizeId);
            if ($main->qty < $qty) {
                throw new ActionRefused("Main stock has only {$main->qty} {$sizeId} ".($main->qty === 1 ? 'box' : 'boxes').'.');
            }
            $main->decrement('qty', $qty);
            $this->row($store->id, $sizeId)->increment('qty', $qty);
            $this->log(StockMoveKind::Send, $sizeId, $qty, Stock::MAIN, $store->id, $note, $by);
        });
    }

    /** Set the count to what was really counted. History records the difference. */
    public function adjust(string $location, string $sizeId, int $realCount, ?string $note, ?User $by): void
    {
        if ($realCount < 0 || $realCount > self::MAX_QTY) {
            throw new ActionRefused('Enter the real count (0 or more).');
        }
        $this->checkSize($sizeId);
        $this->checkLocation($location);

        DB::transaction(function () use ($location, $sizeId, $realCount, $note, $by) {
            $row = $this->row($location, $sizeId);
            $diff = $realCount - $row->qty;
            $row->update(['qty' => $realCount]);
            if ($diff !== 0) {
                $this->log(StockMoveKind::Adjust, $sizeId, $diff, null, $location, $note, $by);
            }
        });
    }

    public function setLow(string $location, string $sizeId, int $lowAt): void
    {
        if ($lowAt < 0 || $lowAt > self::MAX_QTY) {
            throw new ActionRefused('Enter the warning level (0 or more).');
        }
        $this->checkSize($sizeId);
        $this->checkLocation($location);

        DB::transaction(fn () => $this->row($location, $sizeId)->update(['low_at' => $lowAt]));
    }

    /** One box used at the order's store. Call inside the order's transaction. */
    public function useForOrder(Order $order, ?User $by): void
    {
        $this->row($order->store_id, $order->size_id)->decrement('qty');
        StockMove::create([
            'kind' => StockMoveKind::Use, 'size_id' => $order->size_id, 'qty' => 1,
            'from_location' => $order->store_id, 'to_location' => null,
            'order_id' => $order->id, 'note' => null, 'by_user' => $by?->id,
        ]);
    }

    /** The stock row, locked for this transaction; created at 0 if it was never counted. */
    private function row(string $location, string $sizeId): Stock
    {
        $row = Stock::query()->where('location', $location)->where('size_id', $sizeId)->lockForUpdate()->first();
        if ($row) {
            return $row;
        }
        Stock::query()->insertOrIgnore(['location' => $location, 'size_id' => $sizeId, 'qty' => 0, 'low_at' => 10, 'created_at' => now(), 'updated_at' => now()]);

        return Stock::query()->where('location', $location)->where('size_id', $sizeId)->lockForUpdate()->firstOrFail();
    }

    private function log(StockMoveKind $kind, string $sizeId, int $qty, ?string $from, ?string $to, ?string $note, ?User $by): void
    {
        $note = trim((string) $note);
        StockMove::create([
            'kind' => $kind, 'size_id' => $sizeId, 'qty' => $qty,
            'from_location' => $from, 'to_location' => $to,
            'note' => $note === '' ? null : mb_substr($note, 0, 200), 'by_user' => $by?->id,
        ]);
    }

    private function checkQty(int $qty): void
    {
        if ($qty < 1 || $qty > self::MAX_QTY) {
            throw new ActionRefused('Enter how many boxes (1 or more).');
        }
    }

    private function checkSize(string $sizeId): void
    {
        if (! BoxSize::query()->whereKey($sizeId)->exists()) {
            throw new ActionRefused('Choose a box size.');
        }
    }

    private function checkLocation(string $location): void
    {
        if ($location !== Stock::MAIN && ! Store::query()->whereKey($location)->where('archived', false)->exists()) {
            throw new ActionRefused('Choose where the boxes are.');
        }
    }
}
