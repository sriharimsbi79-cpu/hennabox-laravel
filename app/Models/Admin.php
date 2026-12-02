<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Makes a user an admin. No store = owner (all stores); a store = that store only. */
class Admin extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'store_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function isOwner(): bool
    {
        return $this->store_id === null;
    }

    /** Can this admin see orders and stock of the given place ("main" or a store id)? */
    public function canSee(string $location): bool
    {
        return $this->isOwner() || $this->store_id === $location;
    }
}
