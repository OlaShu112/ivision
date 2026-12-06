<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class InventoryMovement extends Model
{
    protected $guarded = ['*'];

    protected $casts = [
        'store_id' => 'integer',
        'product_variant_id' => 'integer',
        'user_id' => 'integer',
        'quantity_change' => 'integer',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Inventory movement records cannot be modified.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Inventory movement records cannot be deleted.'
            );
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(
            ProductVariant::class,
            'product_variant_id'
        );
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }
}
