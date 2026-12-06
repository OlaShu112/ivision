<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MarketplaceMerchantVerification extends Model
{
    public const STATUSES = [
        'pending',
        'approved',
        'rejected',
        'cancelled',
    ];

    protected $fillable = [
        'merchant_profile_id',
        'submitted_information',
        'evidence_references',
    ];

    protected $hidden = [
        'submitted_information',
        'evidence_references',
        'review_notes',
        'rejection_reason',
    ];

    protected $casts = [
        'submitted_information' => 'array',
        'evidence_references' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (
            MarketplaceMerchantVerification $verification
        ) {
            if (!$verification->reference) {
                $verification->reference =
                    'VER-' . Str::upper(
                        (string) Str::ulid()
                    );
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function merchantProfile(): BelongsTo
    {
        return $this->belongsTo(
            MarketplaceMerchantProfile::class,
            'merchant_profile_id'
        );
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'submitted_by'
        );
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'pending'
        );
    }

    public function scopeApproved(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'approved'
        );
    }

    public function scopeRejected(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'rejected'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verification State
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
