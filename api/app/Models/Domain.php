<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'auto_renew' => 'boolean',
            'privacy_enabled' => 'boolean',
            'registered_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_synchronised_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function registrar()
    {
        return $this->belongsTo(
            DomainRegistrar::class,
            'domain_registrar_id'
        );
    }

    public function extension()
    {
        return $this->belongsTo(
            DomainExtension::class,
            'domain_extension_id'
        );
    }

    public function contact()
    {
        return $this->belongsTo(
            DomainContact::class,
            'domain_contact_id'
        );
    }
}
