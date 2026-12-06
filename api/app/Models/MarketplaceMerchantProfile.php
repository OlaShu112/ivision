<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class MarketplaceMerchantProfile extends Model
{
    public const STATUSES = [
        'active',
        'suspended',
    ];

    public const VERIFICATION_STATUSES = [
        'unverified',
        'pending',
        'verified',
        'rejected',
    ];

    protected $fillable = [
        'user_id',
        'legal_business_name',
        'business_registration_number',
        'business_email',
        'business_phone',
        'country_code',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'suspended_at' => 'datetime',
        'reactivated_at' => 'datetime',
        'status_version' => 'integer',
        'verification_version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (
            MarketplaceMerchantProfile $profile
        ) {
            if (!$profile->merchant_reference) {
                $profile->merchant_reference =
                    'MRC-' . Str::upper(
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function storefront(): HasOne
    {
        return $this->hasOne(
            Store::class,
            'user_id',
            'user_id'
        )->where('is_main', false);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(
            MarketplaceMerchantVerification::class,
            'merchant_profile_id'
        );
    }

    public function latestVerification(): HasOne
    {
        return $this->hasOne(
            MarketplaceMerchantVerification::class,
            'merchant_profile_id'
        )->latestOfMany();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(
            MarketplaceMerchantStatusHistory::class,
            'merchant_profile_id'
        );
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'verified_by'
        );
    }

    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'suspended_by'
        );
    }

    public function reactivatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reactivated_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'active'
        );
    }

    public function scopeSuspended(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'suspended'
        );
    }

    public function scopeVerified(
        Builder $query
    ): Builder {
        return $query->where(
            'verification_status',
            'verified'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant State
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isVerified(): bool
    {
        return $this->verification_status
            === 'verified';
    }

    public function isPendingVerification(): bool
    {
        return $this->verification_status
            === 'pending';
    }
}
