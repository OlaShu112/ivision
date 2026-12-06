<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class MarketplaceMerchantStatusHistory extends Model
{
    protected $table =
        'marketplace_merchant_status_history';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = [
        'created_at' => 'datetime',
        'status_version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Merchant status history cannot be modified.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Merchant status history cannot be deleted.'
            );
        });
    }

    public function merchantProfile(): BelongsTo
    {
        return $this->belongsTo(
            MarketplaceMerchantProfile::class,
            'merchant_profile_id'
        );
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'performed_by'
        );
    }
}
