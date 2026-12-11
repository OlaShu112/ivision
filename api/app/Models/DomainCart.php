<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainCart extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(DomainCartItem::class);
    }
}
