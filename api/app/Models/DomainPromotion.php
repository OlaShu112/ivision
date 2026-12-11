<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainPromotion extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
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
