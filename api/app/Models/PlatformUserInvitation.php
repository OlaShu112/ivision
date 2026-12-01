<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformUserInvitation extends Model
{
    protected $table = 'platform_user_invitations';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REVOKED = 'revoked';

    public const STATUS_EXPIRED = 'expired';

    protected $guarded = ['*'];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'invited_by'
        );
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'revoked_by'
        );
    }

    public function scopePending(
        Builder $query
    ): Builder {
        return $query
            ->where(
                'status',
                self::STATUS_PENDING
            )
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where(
                'expires_at',
                '>',
                now()
            );
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null
            || $this->expires_at->lessThanOrEqualTo(now());
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->accepted_at === null
            && $this->revoked_at === null
            && !$this->isExpired();
    }
}