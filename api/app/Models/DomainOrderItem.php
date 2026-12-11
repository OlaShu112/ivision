<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainOrderItem extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'pricing_snapshot' => 'array',
            'domain_promotion_id' => 'integer',
            'platform_tax_rate_id' => 'integer',
            'tax_rate_basis_points' => 'integer',
            'tax_inclusive' => 'boolean',
            'net_minor' => 'integer',
            'discount_minor' => 'integer',
            'tax_minor' => 'integer',
            'total_minor' => 'integer',
            'tax_snapshot' => 'array',
            'registration_years' => 'integer',
            'retail_price_minor' => 'integer',
            'renewal_price_minor' => 'integer',
            'registrar_cost_minor' => 'integer',
            'registered_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(DomainOrder::class, 'domain_order_id');
    }

    public function extension()
    {
        return $this->belongsTo(DomainExtension::class, 'domain_extension_id');
    }

    public function price()
    {
        return $this->belongsTo(DomainPrice::class, 'domain_price_id');
    }

    public function domain()
    {
        return $this->belongsTo(Domain::class);
    }
}
