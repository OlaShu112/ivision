<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteTemplatePrice extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_template_prices';

    /*
    |--------------------------------------------------------------------------
    | Pricing Types
    |--------------------------------------------------------------------------
    */

    public const TYPE_ONE_TIME = 'one_time';

    public const PRICING_TYPES = [
        self::TYPE_ONE_TIME,
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'website_template_id',
        'name',
        'pricing_type',
        'currency',
        'price_minor',
        'sale_price_minor',
        'sale_starts_at',
        'sale_ends_at',
        'stripe_product_id',
        'stripe_price_id',
        'stripe_sale_price_id',
        'livemode',
        'is_active',
        'starts_at',
        'ends_at',
        'created_by',
        'updated_by',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'pricing_type' => self::TYPE_ONE_TIME,
        'currency' => 'gbp',
        'livemode' => false,
        'is_active' => false,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'website_template_id' => 'integer',

        'price_minor' => 'integer',
        'sale_price_minor' => 'integer',

        'livemode' => 'boolean',
        'is_active' => 'boolean',

        'created_by' => 'integer',
        'updated_by' => 'integer',

        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',

        'starts_at' => 'datetime',
        'ends_at' => 'datetime',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Website Template Relationship
    |--------------------------------------------------------------------------
    */

    public function template(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteTemplate::class,
            'website_template_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Relationships
    |--------------------------------------------------------------------------
    */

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
    | Template Purchase Relationships
    |--------------------------------------------------------------------------
    */

    public function purchases(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplatePurchase::class,
            'website_template_price_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing History Relationships
    |--------------------------------------------------------------------------
    */

    public function histories(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplatePriceHistory::class,
            'website_template_price_id'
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
        return $query->where('is_active', true);
    }

    public function scopeInactive(
        Builder $query
    ): Builder {
        return $query->where('is_active', false);
    }

    public function scopeForTemplate(
        Builder $query,
        int $templateId
    ): Builder {
        return $query->where(
            'website_template_id',
            $templateId
        );
    }

    public function scopeForCurrency(
        Builder $query,
        string $currency
    ): Builder {
        return $query->where(
            'currency',
            strtolower(trim($currency))
        );
    }

    public function scopeForMode(
        Builder $query,
        bool $livemode
    ): Builder {
        return $query->where(
            'livemode',
            $livemode
        );
    }

    public function scopeLive(
        Builder $query
    ): Builder {
        return $query->where('livemode', true);
    }

    public function scopeTest(
        Builder $query
    ): Builder {
        return $query->where('livemode', false);
    }

    public function scopeOneTime(
        Builder $query
    ): Builder {
        return $query->where(
            'pricing_type',
            self::TYPE_ONE_TIME
        );
    }

    public function scopeFree(
        Builder $query
    ): Builder {
        return $query->where('price_minor', 0);
    }

    public function scopePremium(
        Builder $query
    ): Builder {
        return $query->where('price_minor', '>', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Pricing Period
    |--------------------------------------------------------------------------
    */

    public function scopeEffective(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->active()
            ->where(
                function (Builder $builder) use ($at) {
                    $builder
                        ->whereNull('starts_at')
                        ->orWhere('starts_at', '<=', $at);
                }
            )
            ->where(
                function (Builder $builder) use ($at) {
                    $builder
                        ->whereNull('ends_at')
                        ->orWhere('ends_at', '>', $at);
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Scheduled Pricing
    |--------------------------------------------------------------------------
    */

    public function scopeScheduled(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->active()
            ->whereNotNull('starts_at')
            ->where('starts_at', '>', $at);
    }

    /*
    |--------------------------------------------------------------------------
    | Expired Pricing
    |--------------------------------------------------------------------------
    */

    public function scopeExpired(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $at);
    }

    /*
    |--------------------------------------------------------------------------
    | Promotional Pricing
    |--------------------------------------------------------------------------
    */

    public function scopeOnSale(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->effective($at)
            ->whereNotNull('sale_price_minor')
            ->where('sale_price_minor', '>=', 0)
            ->whereColumn(
                'sale_price_minor',
                '<',
                'price_minor'
            )
            ->where(
                function (Builder $builder) use ($at) {
                    $builder
                        ->whereNull('sale_starts_at')
                        ->orWhere(
                            'sale_starts_at',
                            '<=',
                            $at
                        );
                }
            )
            ->where(
                function (Builder $builder) use ($at) {
                    $builder
                        ->whereNull('sale_ends_at')
                        ->orWhere(
                            'sale_ends_at',
                            '>',
                            $at
                        );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Available Pricing
    |--------------------------------------------------------------------------
    */

    public function scopeAvailable(
        Builder $query,
        string $currency,
        bool $livemode,
        ?CarbonInterface $at = null
    ): Builder {
        return $query
            ->effective($at)
            ->forCurrency($currency)
            ->forMode($livemode)
            ->oneTime();
    }

    public function scopeLatestEffective(
        Builder $query
    ): Builder {
        return $query
            ->orderByRaw(
                'CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END'
            )
            ->orderByDesc('starts_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isLive(): bool
    {
        return (bool) $this->livemode;
    }

    public function isTest(): bool
    {
        return !$this->isLive();
    }

    public function isOneTime(): bool
    {
        return $this->pricing_type === self::TYPE_ONE_TIME;
    }

    public function isFree(): bool
    {
        return $this->price_minor === 0;
    }

    public function isPremium(): bool
    {
        return $this->price_minor !== null
            && $this->price_minor > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Period Helpers
    |--------------------------------------------------------------------------
    */

    public function isScheduled(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->isActive()
            && $this->starts_at !== null
            && $this->starts_at->gt($at);
    }

    public function isExpired(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->ends_at !== null
            && $this->ends_at->lte($at);
    }

    public function isEffective(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (!$this->isActive()) {
            return false;
        }

        if (
            $this->starts_at !== null
            && $this->starts_at->gt($at)
        ) {
            return false;
        }

        if (
            $this->ends_at !== null
            && $this->ends_at->lte($at)
        ) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Promotional Price Helpers
    |--------------------------------------------------------------------------
    */

    public function hasSalePrice(): bool
    {
        return $this->price_minor !== null
            && $this->sale_price_minor !== null
            && $this->sale_price_minor >= 0
            && $this->sale_price_minor < $this->price_minor;
    }

    public function isSaleScheduled(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->hasSalePrice()
            && $this->sale_starts_at !== null
            && $this->sale_starts_at->gt($at);
    }

    public function isSaleExpired(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->sale_ends_at !== null
            && $this->sale_ends_at->lte($at);
    }

    public function isOnSale(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$this->isEffective($at)
            || !$this->hasSalePrice()
        ) {
            return false;
        }

        if (
            $this->sale_starts_at !== null
            && $this->sale_starts_at->gt($at)
        ) {
            return false;
        }

        if ($this->isSaleExpired($at)) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Monetary Values
    |--------------------------------------------------------------------------
    |
    | All monetary values are stored in minor currency units.
    |
    | GBP 29.99 = 2999
    | GBP 19.99 = 1999
    |
    */

    public function getEffectivePriceMinor(
        ?CarbonInterface $at = null
    ): int {
        if ($this->price_minor === null) {
            throw new \LogicException(
                'The website template price has not been configured.'
            );
        }

        if ($this->isOnSale($at)) {
            return $this->sale_price_minor;
        }

        return $this->price_minor;
    }

    public function getDiscountMinor(
        ?CarbonInterface $at = null
    ): int {
        if (!$this->isOnSale($at)) {
            return 0;
        }

        return max(
            0,
            $this->price_minor - $this->sale_price_minor
        );
    }

    public function getDiscountPercentage(
        ?CarbonInterface $at = null
    ): float {
        if (
            !$this->isOnSale($at)
            || $this->price_minor <= 0
        ) {
            return 0.0;
        }

        return round(
            (
                $this->getDiscountMinor($at)
                / $this->price_minor
            ) * 100,
            2
        );
    }

    public function isEffectivelyFree(
        ?CarbonInterface $at = null
    ): bool {
        return $this->isEffective($at)
            && $this->getEffectivePriceMinor($at) === 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Formatting
    |--------------------------------------------------------------------------
    |
    | Formatting supports currencies with different minor-unit
    | precision. Payment-provider currency rules must also be
    | validated by the payment service.
    |
    */

    public function getCurrencyCode(): string
    {
        return strtoupper($this->currency);
    }

    public function formatAmount(
        int $amountMinor
    ): string {
        $currency = $this->getCurrencyCode();

        $zeroDecimalCurrencies = [
            'BIF',
            'CLP',
            'DJF',
            'GNF',
            'JPY',
            'KMF',
            'KRW',
            'PYG',
            'RWF',
            'UGX',
            'VND',
            'VUV',
            'XAF',
            'XOF',
            'XPF',
        ];

        $threeDecimalCurrencies = [
            'BHD',
            'IQD',
            'JOD',
            'KWD',
            'LYD',
            'OMR',
            'TND',
        ];

        $fourDecimalCurrencies = [
            'CLF',
            'UYW',
        ];

        $decimals = match (true) {
            in_array(
                $currency,
                $zeroDecimalCurrencies,
                true
            ) => 0,

            in_array(
                $currency,
                $threeDecimalCurrencies,
                true
            ) => 3,

            in_array(
                $currency,
                $fourDecimalCurrencies,
                true
            ) => 4,

            default => 2,
        };

        $amount = $amountMinor / (10 ** $decimals);

        $formatted = number_format(
            $amount,
            $decimals,
            '.',
            ','
        );

        return match ($currency) {
            'GBP' => '£' . $formatted,
            'USD' => '$' . $formatted,
            'EUR' => '€' . $formatted,
            'NGN' => '₦' . $formatted,
            default => $currency . ' ' . $formatted,
        };
    }

    public function getFormattedPrice(): string
    {
        if ($this->price_minor === null) {
            throw new \LogicException(
                'The website template price has not been configured.'
            );
        }

        return $this->formatAmount(
            $this->price_minor
        );
    }

    public function getFormattedSalePrice(): ?string
    {
        if ($this->sale_price_minor === null) {
            return null;
        }

        return $this->formatAmount(
            $this->sale_price_minor
        );
    }

    public function getFormattedEffectivePrice(
        ?CarbonInterface $at = null
    ): string {
        return $this->formatAmount(
            $this->getEffectivePriceMinor($at)
        );
    }

    public function getFormattedDiscount(
        ?CarbonInterface $at = null
    ): string {
        return $this->formatAmount(
            $this->getDiscountMinor($at)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Pricing References
    |--------------------------------------------------------------------------
    */

    public function hasStripeProduct(): bool
    {
        return filled($this->stripe_product_id);
    }

    public function hasStripePrice(): bool
    {
        return filled($this->stripe_price_id);
    }

    public function hasStripeSalePrice(): bool
    {
        return filled($this->stripe_sale_price_id);
    }

    public function getEffectiveStripePriceId(
        ?CarbonInterface $at = null
    ): ?string {
        if (!$this->isEffective($at)) {
            return null;
        }

        if ($this->isEffectivelyFree($at)) {
            return null;
        }

        if ($this->isOnSale($at)) {
            return $this->hasStripeSalePrice()
                ? $this->stripe_sale_price_id
                : null;
        }

        return $this->hasStripePrice()
            ? $this->stripe_price_id
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout Readiness
    |--------------------------------------------------------------------------
    |
    | These helpers check local pricing configuration only.
    | The payment service must independently verify Stripe
    | amounts, currency, payment mode and price availability.
    |
    */

    public function isConfiguredForStripeCheckout(
        ?CarbonInterface $at = null
    ): bool {
        return $this->isEffective($at)
            && $this->isOneTime()
            && $this->getEffectivePriceMinor($at) > 0
            && $this->hasStripeProduct()
            && filled(
                $this->getEffectiveStripePriceId($at)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Snapshot
    |--------------------------------------------------------------------------
    |
    | The purchase service will store a snapshot of the price
    | at the time of purchase so future pricing changes do
    | not alter historical financial records.
    |
    */

    public function getPricingSnapshot(
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        if (!$this->isEffective($at)) {
            throw new \LogicException(
                'Cannot create a purchase snapshot for an inactive price.'
            );
        }

        return [
            'website_template_price_id' => $this->id,
            'website_template_id' => $this->website_template_id,

            'name' => $this->name,
            'pricing_type' => $this->pricing_type,
            'currency' => $this->currency,

            'price_minor' => $this->price_minor,
            'sale_price_minor' => $this->sale_price_minor,

            'effective_price_minor' =>
                $this->getEffectivePriceMinor($at),

            'discount_minor' =>
                $this->getDiscountMinor($at),

            'discount_percentage' =>
                $this->getDiscountPercentage($at),

            'is_on_sale' => $this->isOnSale($at),
            'is_free' => $this->isEffectivelyFree($at),

            'stripe_product_id' =>
                $this->stripe_product_id,

            'stripe_price_id' =>
                $this->getEffectiveStripePriceId($at),

            'livemode' => $this->livemode,

            'starts_at' =>
                $this->starts_at?->toIso8601String(),

            'ends_at' =>
                $this->ends_at?->toIso8601String(),

            'sale_starts_at' =>
                $this->sale_starts_at?->toIso8601String(),

            'sale_ends_at' =>
                $this->sale_ends_at?->toIso8601String(),

            'captured_at' => $at->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Historical Record Protection
    |--------------------------------------------------------------------------
    */

    public function hasPurchases(): bool
    {
        return $this->purchases()->exists();
    }

    public function hasPricingHistory(): bool
    {
        return $this->histories()->exists();
    }

    public function isInUse(): bool
    {
        return $this->hasPurchases()
            || $this->hasPricingHistory();
    }

    public function canBeDeleted(): bool
    {
        return !$this->isActive()
            && !$this->isInUse();
    }
}