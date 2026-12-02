<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A pickup store. Id is a slug such as "siva-saloon". */
class Store extends Model
{
    use HasFactory;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'name', 'address', 'town', 'pincode', 'maps_url', 'active', 'archived', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'archived' => 'boolean', 'sort' => 'integer'];
    }

    /** Stores customers can order from, in display order. */
    public function scopeForWebsite(Builder $query): void
    {
        $query->where('active', true)->where('archived', false)->orderBy('sort')->orderBy('name');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class, 'location');
    }
}
