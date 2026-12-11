<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainRegistrar extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    public function credentials()
    {
        return $this->hasMany(DomainRegistrarCredential::class);
    }

    public function extensions()
    {
        return $this->hasMany(DomainExtension::class);
    }
}
