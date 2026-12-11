<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreStripeCredential extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'publishable_key',
        'secret_key',
        'webhook_secret',
    ];

    protected $casts = [
        'publishable_key' => 'encrypted',
        'secret_key' => 'encrypted',
        'webhook_secret' => 'encrypted',
        'is_active' => 'boolean',
        'credential_version' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
