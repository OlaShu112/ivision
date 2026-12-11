<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainRefund extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'submitted_at' => 'datetime',
            'reconciled_at' => 'datetime',
            'succeeded_at' => 'datetime',
        ];
    }

    public function payment()
    {
        return $this->belongsTo(
            DomainPayment::class,
            'domain_payment_id'
        );
    }

    public function item()
    {
        return $this->belongsTo(
            DomainOrderItem::class,
            'domain_order_item_id'
        );
    }
}
