<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainCartItem extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'registration_years' => 'integer',
            'quoted_price_minor' => 'integer',
            'renewal_price_minor' => 'integer',
            'availability_checked_at' => 'datetime',
            'quote_expires_at' => 'datetime',
            'domain_promotion_id' => 'integer',
            'discount_minor' => 'integer',
            'tax_minor' => 'integer',
            'total_minor' => 'integer',
            'quote_snapshot' => 'array',

        ];
    }

    public function cart()
    {
        return $this->belongsTo(DomainCart::class, 'domain_cart_id');
    }

    public function extension()
    {
        return $this->belongsTo(DomainExtension::class, 'domain_extension_id');
    }

    public function price()
    {
        return $this->belongsTo(DomainPrice::class, 'domain_price_id');
    }
}
