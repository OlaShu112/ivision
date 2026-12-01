<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Country extends Model
{
    protected $fillable = [
        'code',
        'name',
        'currency_id',
        'region',
        'locale',
        'is_active',
        'registration_enabled',
        'payments_enabled',
    ];

    protected $casts = [
        'currency_id' => 'integer',
        'is_active' => 'boolean',
        'registration_enabled' => 'boolean',
        'payments_enabled' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRegistrationEnabled(
        Builder $query
    ): Builder {
        return $query
            ->where('is_active', true)
            ->where('registration_enabled', true);
    }

    public function scopePaymentEnabled(
        Builder $query
    ): Builder {
        return $query
            ->where('is_active', true)
            ->where('payments_enabled', true)
            ->whereHas('currency', function (Builder $currency) {
                $currency->paymentEnabled();
            });
    }

    public function scopeInRegion(
        Builder $query,
        string $region
    ): Builder {
        return $query->where('region', $region);
    }

    /*
    |--------------------------------------------------------------------------
    | Market Helpers
    |--------------------------------------------------------------------------
    */

    public function supportsRegistration(): bool
    {
        return $this->is_active
            && $this->registration_enabled;
    }

    public function supportsPayments(): bool
    {
        return $this->is_active
            && $this->payments_enabled
            && ($this->currency?->supportsPayments() ?? false);
    }

    public function getCurrencyCode(): ?string
    {
        return $this->currency?->code;
    }
}