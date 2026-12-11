<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainPayment extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'net_minor' => 'integer',
            'reconciled_at' => 'datetime',
            'settlement_snapshot' => 'array',

            'checkout_request' => 'array',
            'checkout_expires_at' => 'datetime',
            'checkout_created_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'fee_minor' => 'integer',
            'refunded_minor' => 'integer',

            'amount_minor' => 'integer',
            'settled_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(DomainOrder::class, 'domain_order_id');
    }
}
