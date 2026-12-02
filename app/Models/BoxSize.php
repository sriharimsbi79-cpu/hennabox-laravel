<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A box size. Id is its name, e.g. "Medium". Price is in rupees. */
class BoxSize extends Model
{
    use HasFactory;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'description', 'grams', 'price', 'active', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'grams' => 'integer', 'price' => 'integer', 'sort' => 'integer'];
    }

    public function scopeForWebsite(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort')->orderBy('grams');
    }
}
