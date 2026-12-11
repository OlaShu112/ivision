<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainOrder extends Model
{

    protected $hidden = [
        'billing_snapshot',
        'registrant_snapshot',
        'checkout_fingerprint',
        'pricing_snapshot',
        'tax_snapshot',
    ];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'billing_snapshot' => 'encrypted:array',
            'registrant_snapshot' => 'encrypted:array',
            'pricing_snapshot' => 'array',
            'quote_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'tax_snapshot' => 'array',
            'tax_calculated_at' => 'datetime',
            'subtotal_minor' => 'integer',
            'discount_minor' => 'integer',
            'tax_minor' => 'integer',
            'total_minor' => 'integer',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cart()
    {
        return $this->belongsTo(DomainCart::class, 'domain_cart_id');
    }

    public function contact()
    {
        return $this->belongsTo(DomainContact::class, 'domain_contact_id');
    }

    public function items()
    {
        return $this->hasMany(DomainOrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(DomainPayment::class);
    }
}
