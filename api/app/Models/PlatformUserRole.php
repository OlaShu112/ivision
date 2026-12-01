<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformUserRole extends Model
{
    protected $table = 'platform_user_roles';

    protected $guarded = ['*'];

    protected $casts = [
        'assigned_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            PlatformRole::class,
            'role_id'
        );
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_by'
        );
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'revoked_by'
        );
    }

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query
            ->whereNull('revoked_at')
            ->where('assigned_at', '<=', now())
            ->where(function (Builder $query) {
                $query
                    ->whereNull('expires_at')
                    ->orWhere(
                        'expires_at',
                        '>',
                        now()
                    );
            })
            ->whereHas(
                'role',
                fn (Builder $query) => $query->active()
            );
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function isActive(): bool
    {
        return !$this->isRevoked()
            && !$this->isExpired()
            && $this->assigned_at !== null
            && $this->assigned_at->lessThanOrEqualTo(now())
            && $this->role?->isActive() === true;
    }
}