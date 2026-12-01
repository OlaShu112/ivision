<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExchangeRate extends Model
{
    protected $fillable = [
        'base_currency_id',
        'target_currency_id',
        'rate',
        'provider',
        'source_reference',
        'is_manual',
        'effective_at',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'base_currency_id' => 'integer',
        'target_currency_id' => 'integer',
        'rate' => 'decimal:12',
        'is_manual' => 'boolean',
        'effective_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_by' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(
            Currency::class,
            'base_currency_id'
        );
    }

    public function targetCurrency(): BelongsTo
    {
        return $this->belongsTo(
            Currency::class,
            'target_currency_id'
        );
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function subscriptionPrices(): HasMany
    {
        return $this->hasMany(
            SubscriptionPlanPrice::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForPair(
        Builder $query,
        int $baseCurrencyId,
        int $targetCurrencyId
    ): Builder {
        return $query
            ->where('base_currency_id', $baseCurrencyId)
            ->where('target_currency_id', $targetCurrencyId);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        $now = now();

        $maximumAge = max(
            1,
            (int) config(
                'currencies.exchange_rates.maximum_age_hours',
                24
            )
        );

        return $query
            ->where('rate', '>', 0)
            ->whereColumn(
                'base_currency_id',
                '!=',
                'target_currency_id'
            )
            ->where('effective_at', '<=', $now)
            ->where(
                'effective_at',
                '>=',
                $now->copy()->subHours($maximumAge)
            )
            ->where(function (Builder $query) use ($now) {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            });
    }

    public function scopeLatestEffective(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('effective_at')
            ->orderByDesc('id');
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->where('is_manual', true);
    }

    public function scopeAutomatic(Builder $query): Builder
    {
        return $query->where('is_manual', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Exchange Rate Helpers
    |--------------------------------------------------------------------------
    */

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function isEffective(): bool
    {
        return $this->effective_at !== null
            && $this->effective_at->lessThanOrEqualTo(now());
    }

    public function isUsable(): bool
    {
        $maximumAge = max(
            1,
            (int) config(
                'currencies.exchange_rates.maximum_age_hours',
                24
            )
        );

        return $this->base_currency_id !== $this->target_currency_id
            && $this->rate > 0
            && $this->isEffective()
            && !$this->isExpired()
            && $this->effective_at->greaterThanOrEqualTo(
                now()->subHours($maximumAge)
            );
    }
}