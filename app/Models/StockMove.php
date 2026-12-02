<?php

namespace App\Models;

use App\Enums\StockMoveKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of stock history. Never edited or deleted. */
class StockMove extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kind' => StockMoveKind::class, 'qty' => 'integer'];
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(BoxSize::class, 'size_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'by_user');
    }
}
