<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A henna colour. Id is its name, e.g. "Dark Brown". */
class Shade extends Model
{
    use HasFactory;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'note', 'hex', 'active', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'sort' => 'integer'];
    }

    public function scopeForWebsite(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort')->orderBy('id');
    }
}
