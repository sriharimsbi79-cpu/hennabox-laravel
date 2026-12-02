<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Boxes of one size at one place: "main" stock or a store. */
class Stock extends Model
{
    public const MAIN = 'main';

    protected $table = 'stock';

    protected $fillable = ['location', 'size_id', 'qty', 'low_at'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'low_at' => 'integer'];
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(BoxSize::class, 'size_id');
    }

    public function isLow(): bool
    {
        return $this->qty <= $this->low_at;
    }

    /** "Main stock" or the store's name. */
    public function placeName(): string
    {
        if ($this->location === self::MAIN) {
            return 'Main stock';
        }

        return Store::query()->find($this->location)?->name ?? $this->location;
    }
}
