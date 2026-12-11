<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainExtension extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'minimum_years' => 'integer',
            'maximum_years' => 'integer',
            'registration_enabled' => 'boolean',
            'renewal_enabled' => 'boolean',
            'transfer_enabled' => 'boolean',
            'privacy_supported' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'synchronised_at' => 'datetime',
        ];
    }

    public function registrar()
    {
        return $this->belongsTo(
            DomainRegistrar::class,
            'domain_registrar_id'
        );
    }

    public function prices()
    {
        return $this->hasMany(DomainPrice::class);
    }

    public function promotions()
    {
        return $this->hasMany(DomainPromotion::class);
    }
}
