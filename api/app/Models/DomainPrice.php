<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainPrice extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'registration_years' => 'integer',
            'registrar_cost_minor' => 'integer',
            'retail_price_minor' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cost_verified_at' => 'datetime',
            'exchange_rate' => 'decimal:8',
            'converted_cost_minor' => 'integer',
            'exchange_rate_verified_at' => 'datetime',
            'exchange_rate_verified_by' => 'integer',
            'currency_conversion_snapshot' => 'array',

        ];
    }

    public function extension()
    {
        return $this->belongsTo(
            DomainExtension::class,
            'domain_extension_id'
        );
    }
}
