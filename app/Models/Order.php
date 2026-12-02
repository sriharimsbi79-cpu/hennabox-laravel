<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Who;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer's order. Prices are whole rupees; times are Asia/Kolkata.
 *
 * Orders are only created by the order service (Phase 2), which works out the
 * price, soak start, pickup and collect-by times on the server.
 */
class Order extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'who' => Who::class,
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'apply_service' => 'boolean',
            'grams' => 'integer',
            'soak_hours' => 'integer',
            'service_fee' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'soak_start' => 'datetime',
            'pickup_at' => 'datetime',
            'use_by' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function shade(): BelongsTo
    {
        return $this->belongsTo(Shade::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(BoxSize::class, 'size_id');
    }

    public function stockMoves(): HasMany
    {
        return $this->hasMany(StockMove::class);
    }

    /** New, soaking or ready. */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [OrderStatus::New, OrderStatus::Soaking, OrderStatus::Ready]);
    }

    /** Orders a store admin may see; the owner sees all. */
    public function scopeVisibleTo(Builder $query, Admin $admin): void
    {
        if (! $admin->isOwner()) {
            $query->where('store_id', $admin->store_id);
        }
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /** Online order not paid yet: it must not be soaked until the payment arrives. */
    public function awaitingPayment(): bool
    {
        return $this->payment_method === PaymentMethod::Online
            && $this->payment_status === PaymentStatus::Due
            && $this->status !== OrderStatus::Cancelled;
    }
}
