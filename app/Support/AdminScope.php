<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Which store the admin is looking at. A store admin always sees only their
 * own store. The owner sees all stores, or one store picked in the top bar
 * (remembered in the session).
 */
class AdminScope
{
    public const SESSION_KEY = 'admin_store';

    public function __construct(public readonly Admin $admin, public readonly string $store) {}

    public static function from(Request $request): self
    {
        $admin = $request->user()->admin;
        if (! $admin->isOwner()) {
            return new self($admin, $admin->store_id);
        }
        $pick = (string) $request->session()->get(self::SESSION_KEY, 'all');
        if ($pick !== 'all' && ! Store::query()->whereKey($pick)->where('archived', false)->exists()) {
            $pick = 'all';
        }

        return new self($admin, $pick);
    }

    public function isOwner(): bool
    {
        return $this->admin->isOwner();
    }

    public function all(): bool
    {
        return $this->store === 'all';
    }

    /** Orders of the store(s) being looked at. */
    public function orders(): Builder
    {
        return Order::query()->when(! $this->all(), fn (Builder $q) => $q->where('store_id', $this->store));
    }

    /** "All stores" or the store's name. */
    public function label(): string
    {
        return $this->all() ? 'All stores' : $this->storeName($this->store);
    }

    public function storeName(string $id): string
    {
        return $this->stores()->firstWhere('id', $id)?->name ?? $id;
    }

    /** Every store (archived included, so old orders keep their name). */
    public function stores(): Collection
    {
        return once(fn () => Store::query()->orderBy('sort')->orderBy('name')->get());
    }

    /** "main" or a store id → place name. */
    public function placeName(string $location): string
    {
        return $location === 'main' ? 'Main stock' : $this->storeName($location);
    }
}
