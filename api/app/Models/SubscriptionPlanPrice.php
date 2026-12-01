<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class SubscriptionPlanPrice extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CONVERTED = 'converted';

    public const SOURCES = [
        self::SOURCE_MANUAL,
        self::SOURCE_CONVERTED,
    ];

    protected $fillable = [
        'subscription_plan_id',
        'currency_id',
        'monthly_price_minor',
        'annual_price_minor',
        'pricing_source',
        'exchange_rate_id',
        'stripe_monthly_price_id',
        'stripe_annual_price_id',
        'livemode',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'subscription_plan_id' => 'integer',
        'currency_id' => 'integer',
        'monthly_price_minor' => 'integer',
        'annual_price_minor' => 'integer',
        'exchange_rate_id' => 'integer',
        'livemode' => 'boolean',
        'is_active' => 'boolean',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function exchangeRate(): BelongsTo
    {
        return $this->belongsTo(ExchangeRate::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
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

    public function scopeForCurrency(
        Builder $query,
        string $currencyCode
    ): Builder {
        return $query->whereHas(
            'currency',
            function (Builder $query) use ($currencyCode) {
                $query->where(
                    'code',
                    strtoupper(trim($currencyCode))
                );
            }
        );
    }

    public function scopeForEnvironment(
        Builder $query,
        bool $livemode
    ): Builder {
        return $query->where('livemode', $livemode);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('currency', function (Builder $query) {
                $query->active();
            })
            ->whereHas(
                'subscriptionPlan',
                function (Builder $query) {
                    $query->where('is_active', true);
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Helpers
    |--------------------------------------------------------------------------
    */

    public function priceFor(string $interval): int
    {
        return match ($interval) {
            'monthly' => $this->monthly_price_minor,
            'annual' => $this->annual_price_minor,

            default => throw new InvalidArgumentException(
                'Invalid billing interval.'
            ),
        };
    }

    public function stripePriceFor(
        string $interval
    ): ?string {
        return match ($interval) {
            'monthly' => $this->stripe_monthly_price_id,
            'annual' => $this->stripe_annual_price_id,

            default => throw new InvalidArgumentException(
                'Invalid billing interval.'
            ),
        };
    }

    public function getCurrencyCode(): ?string
    {
        return $this->currency?->code;
    }

    public function isManualPrice(): bool
    {
        return $this->pricing_source === self::SOURCE_MANUAL;
    }

    public function isConvertedPrice(): bool
    {
        return $this->pricing_source === self::SOURCE_CONVERTED;
    }

    public function isFree(string $interval): bool
    {
        return $this->priceFor($interval) === 0;
    }

    public function isAvailable(): bool
    {
        return $this->is_active
            && ($this->currency?->is_active ?? false)
            && ($this->subscriptionPlan?->is_active ?? false);
    }
}