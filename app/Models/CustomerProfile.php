<?php

namespace App\Models;

use App\Enums\Who;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'full_name', 'phone', 'gender'];

    protected function casts(): array
    {
        return ['gender' => Who::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
