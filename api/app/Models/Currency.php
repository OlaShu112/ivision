<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    protected $fillable = [
        'code',
        'name',
        'symbol',
        'decimal_places',
        'locale',
        'is_active',
        'payments_enabled',
        'automatic_conversion_enabled',
        'sort_order',
    ];

    protected $casts = [
        'decimal_places' => 'integer',
        'is_active' => 'boolean',
        'payments_enabled' => 'boolean',
        'automatic_conversion_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function countries(): HasMany
    {
        return $this->hasMany(Country::class);
    }

    public function subscriptionPrices(): HasMany
    {
        return $this->hasMany(SubscriptionPlanPrice::class);
    }

    public function outgoingExchangeRates(): HasMany
    {
        return $this->hasMany(
            ExchangeRate::class,
            'base_currency_id'
        );
    }

    public function incomingExchangeRates(): HasMany
    {
        return $this->hasMany(
            ExchangeRate::class,
            'target_currency_id'
        );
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

    public function scopePaymentEnabled(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('payments_enabled', true);
    }

    public function scopeConversionEnabled(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('automatic_conversion_enabled', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Helpers
    |--------------------------------------------------------------------------
    */

    public function getMinorUnitFactor(): int
    {
        return 10 ** $this->decimal_places;
    }

    public function supportsPayments(): bool
    {
        return $this->is_active
            && $this->payments_enabled;
    }

    public function supportsAutomaticConversion(): bool
    {
        return $this->is_active
            && $this->automatic_conversion_enabled;
    }

    public function isDefaultCurrency(): bool
    {
        return strtoupper($this->code) === strtoupper(
            config('currencies.default', 'GBP')
        );
    }
}