<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainRegistrationAttempt extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'response_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'credential_version' => 'integer',
            'response_snapshot' => 'encrypted:array',
            'submitted_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(
            DomainOrderItem::class,
            'domain_order_item_id'
        );
    }

    public function credential()
    {
        return $this->belongsTo(
            DomainRegistrarCredential::class,
            'domain_registrar_credential_id'
        );
    }
}
