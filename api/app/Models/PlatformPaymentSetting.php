<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformPaymentSetting extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'publishable_key',
        'secret_key',
        'webhook_secret',
        'subscription_webhook_secret',
    ];

    protected $casts = [
        'publishable_key' => 'encrypted',
        'secret_key' => 'encrypted',
        'webhook_secret' => 'encrypted',
        'subscription_webhook_secret' => 'encrypted',
        'webhook_verified_at' => 'datetime',
        'subscription_webhook_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'credential_version' => 'integer',
        'verified_at' => 'datetime',
        'credentials_rotated_at' => 'datetime',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }
}
