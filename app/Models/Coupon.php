<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A coupon code. The discount rules (minimum order, never more than the total)
 * are applied on the server when an order is placed (Phase 2).
 */
class Coupon extends Model
{
    use HasFactory;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['code', 'discount_type', 'discount_value', 'min_order', 'active'];

    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'integer',
            'min_order' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** Codes are stored in capitals and without spaces, so "save50 " finds SAVE50. */
    protected function code(): Attribute
    {
        return Attribute::set(fn (string $value) => strtoupper(trim($value)));
    }

    public static function findByCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::query()->where('active', true)->find($code);
    }
}
