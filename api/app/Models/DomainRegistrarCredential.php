<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainRegistrarCredential extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'api_username',
        'api_key',
        'account_username',
        'client_ip',
    ];

    protected function casts(): array
    {
        return [
            'api_username' => 'encrypted',
            'api_key' => 'encrypted',
            'account_username' => 'encrypted',
            'is_active' => 'boolean',
            'credential_version' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function registrar()
    {
        return $this->belongsTo(
            DomainRegistrar::class,
            'domain_registrar_id'
        );
    }
}
