<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class MarketplaceProductApprovalHistory extends Model
{
    protected $table =
        'marketplace_product_approval_history';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = [
        'approval_version' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Product approval history cannot be modified.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Product approval history cannot be deleted.'
            );
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'performed_by'
        );
    }
}
