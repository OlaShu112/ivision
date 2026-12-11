<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainPaymentWebhookEvent extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'livemode' => 'boolean',
            'attempts' => 'integer',
            'processed_at' => 'datetime',
        ];
    }
}
