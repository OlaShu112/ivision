<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class WebsiteTemplatePriceHistory extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_template_price_histories';

    /*
    |--------------------------------------------------------------------------
    | Pricing History Actions
    |--------------------------------------------------------------------------
    */

    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_PRICE_CHANGED = 'price_changed';

    public const ACTION_SALE_PRICE_CHANGED = 'sale_price_changed';

    public const ACTION_SALE_STARTED = 'sale_started';

    public const ACTION_SALE_ENDED = 'sale_ended';

    public const ACTION_SALE_REMOVED = 'sale_removed';

    public const ACTION_ACTIVATED = 'activated';

    public const ACTION_DEACTIVATED = 'deactivated';

    public const ACTION_SCHEDULE_CHANGED = 'schedule_changed';

    public const ACTION_STRIPE_SYNCHRONISED = 'stripe_synchronised';

    public const ACTION_ARCHIVED = 'archived';

    public const ACTIONS = [
        self::ACTION_CREATED,
        self::ACTION_UPDATED,
        self::ACTION_PRICE_CHANGED,
        self::ACTION_SALE_PRICE_CHANGED,
        self::ACTION_SALE_STARTED,
        self::ACTION_SALE_ENDED,
        self::ACTION_SALE_REMOVED,
        self::ACTION_ACTIVATED,
        self::ACTION_DEACTIVATED,
        self::ACTION_SCHEDULE_CHANGED,
        self::ACTION_STRIPE_SYNCHRONISED,
        self::ACTION_ARCHIVED,
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'website_template_id',
        'website_template_price_id',

        'action',
        'currency',

        'previous_price_minor',
        'new_price_minor',

        'previous_sale_price_minor',
        'new_sale_price_minor',

        'previous_values',
        'new_values',

        'reason',
        'livemode',
        'changed_by',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'currency' => 'gbp',
        'livemode' => false,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'website_template_id' => 'integer',
        'website_template_price_id' => 'integer',

        'previous_price_minor' => 'integer',
        'new_price_minor' => 'integer',

        'previous_sale_price_minor' => 'integer',
        'new_sale_price_minor' => 'integer',

        'previous_values' => 'array',
        'new_values' => 'array',

        'livemode' => 'boolean',
        'changed_by' => 'integer',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Internal Audit Attributes
    |--------------------------------------------------------------------------
    |
    | Pricing history is intended for authorised platform
    | administrators and financial auditing.
    |
    */

    protected $hidden = [
        'previous_values',
        'new_values',
        'reason',
        'changed_by',
    ];

    /*
    |--------------------------------------------------------------------------
    | Audit Record Protection
    |--------------------------------------------------------------------------
    |
    | Pricing history records are append-only.
    |
    | Existing records must not be modified or deleted
    | through normal Eloquent model operations.
    |
    | Database-level permissions and application services
    | must provide additional protection against direct
    | database updates and bulk query operations.
    |
    */

    protected static function booted(): void
    {
        static::updating(
            function (WebsiteTemplatePriceHistory $history) {
                throw new LogicException(
                    'Website template pricing history records cannot be modified.'
                );
            }
        );

        static::deleting(
            function (WebsiteTemplatePriceHistory $history) {
                throw new LogicException(
                    'Website template pricing history records cannot be deleted.'
                );
            }
        );
    }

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
    | Website Template Price Relationship
    |--------------------------------------------------------------------------
    */

    public function price(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteTemplatePrice::class,
            'website_template_price_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Relationship
    |--------------------------------------------------------------------------
    */

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'changed_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForTemplate(
        Builder $query,
        int $templateId
    ): Builder {
        return $query->where(
            'website_template_id',
            $templateId
        );
    }

    public function scopeForPrice(
        Builder $query,
        int $priceId
    ): Builder {
        return $query->where(
            'website_template_price_id',
            $priceId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForAdministrator(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'changed_by',
            $userId
        );
    }

    public function scopeWithAdministrator(
        Builder $query
    ): Builder {
        return $query->whereNotNull(
            'changed_by'
        );
    }

    public function scopeWithoutAdministrator(
        Builder $query
    ): Builder {
        return $query->whereNull(
            'changed_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Action Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForAction(
        Builder $query,
        string $action
    ): Builder {
        return $query->where(
            'action',
            $action
        );
    }

    public function scopePriceChanges(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'action',
            [
                self::ACTION_CREATED,
                self::ACTION_PRICE_CHANGED,
                self::ACTION_UPDATED,
            ]
        );
    }

    public function scopeSaleChanges(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'action',
            [
                self::ACTION_SALE_PRICE_CHANGED,
                self::ACTION_SALE_STARTED,
                self::ACTION_SALE_ENDED,
                self::ACTION_SALE_REMOVED,
            ]
        );
    }

    public function scopeActivationChanges(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'action',
            [
                self::ACTION_ACTIVATED,
                self::ACTION_DEACTIVATED,
            ]
        );
    }

    public function scopeStripeChanges(
        Builder $query
    ): Builder {
        return $query->forAction(
            self::ACTION_STRIPE_SYNCHRONISED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForCurrency(
        Builder $query,
        string $currency
    ): Builder {
        return $query->where(
            'currency',
            strtolower(trim($currency))
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Environment Query Scopes
    |--------------------------------------------------------------------------
    */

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
        return $query->forMode(true);
    }

    public function scopeTest(
        Builder $query
    ): Builder {
        return $query->forMode(false);
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Date Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeRecordedBetween(
        Builder $query,
        CarbonInterface $from,
        CarbonInterface $to
    ): Builder {
        if ($to->lte($from)) {
            throw new \InvalidArgumentException(
                'The audit end date must be after the start date.'
            );
        }

        return $query
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to);
    }

    public function scopeRecordedSince(
        Builder $query,
        CarbonInterface $from
    ): Builder {
        return $query->where(
            'created_at',
            '>=',
            $from
        );
    }

    public function scopeRecordedBefore(
        Builder $query,
        CarbonInterface $to
    ): Builder {
        return $query->where(
            'created_at',
            '<',
            $to
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Price Increase and Decrease Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePriceIncreases(
        Builder $query
    ): Builder {
        return $query
            ->whereNotNull('previous_price_minor')
            ->whereNotNull('new_price_minor')
            ->whereColumn(
                'new_price_minor',
                '>',
                'previous_price_minor'
            );
    }

    public function scopePriceDecreases(
        Builder $query
    ): Builder {
        return $query
            ->whereNotNull('previous_price_minor')
            ->whereNotNull('new_price_minor')
            ->whereColumn(
                'new_price_minor',
                '<',
                'previous_price_minor'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Ordering
    |--------------------------------------------------------------------------
    */

    public function scopeLatestChanges(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeOldestChanges(
        Builder $query
    ): Builder {
        return $query
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Action Helpers
    |--------------------------------------------------------------------------
    */

    public function hasValidAction(): bool
    {
        return in_array(
            $this->action,
            self::ACTIONS,
            true
        );
    }

    public function isCreation(): bool
    {
        return $this->action
            === self::ACTION_CREATED;
    }

    public function isUpdate(): bool
    {
        return $this->action
            === self::ACTION_UPDATED;
    }

    public function isActivation(): bool
    {
        return $this->action
            === self::ACTION_ACTIVATED;
    }

    public function isDeactivation(): bool
    {
        return $this->action
            === self::ACTION_DEACTIVATED;
    }

    public function isScheduleChange(): bool
    {
        return $this->action
            === self::ACTION_SCHEDULE_CHANGED;
    }

    public function isStripeSynchronisation(): bool
    {
        return $this->action
            === self::ACTION_STRIPE_SYNCHRONISED;
    }

    public function isArchive(): bool
    {
        return $this->action
            === self::ACTION_ARCHIVED;
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Environment Helpers
    |--------------------------------------------------------------------------
    */

    public function isLive(): bool
    {
        return (bool) $this->livemode;
    }

    public function isTest(): bool
    {
        return !$this->isLive();
    }

    public function matchesMode(
        bool $livemode
    ): bool {
        return $this->livemode === $livemode;
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Helpers
    |--------------------------------------------------------------------------
    */

    public function getCurrencyCode(): string
    {
        return strtoupper(
            $this->currency
        );
    }

    public function hasValidCurrencyFormat(): bool
    {
        return is_string($this->currency)
            && preg_match(
                '/^[a-z]{3}$/i',
                $this->currency
            ) === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Monetary Value Validation
    |--------------------------------------------------------------------------
    */

    public function hasValidMonetaryValues(): bool
    {
        $amounts = [
            $this->previous_price_minor,
            $this->new_price_minor,
            $this->previous_sale_price_minor,
            $this->new_sale_price_minor,
        ];

        foreach ($amounts as $amount) {
            if ($amount !== null && $amount < 0) {
                return false;
            }
        }

        if (
            $this->previous_sale_price_minor !== null
            && (
                $this->previous_price_minor === null
                || $this->previous_sale_price_minor
                    >= $this->previous_price_minor
            )
        ) {
            return false;
        }

        if (
            $this->new_sale_price_minor !== null
            && (
                $this->new_price_minor === null
                || $this->new_sale_price_minor
                    >= $this->new_price_minor
            )
        ) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Regular Price Change Helpers
    |--------------------------------------------------------------------------
    */

    public function hasPreviousPrice(): bool
    {
        return $this->previous_price_minor !== null;
    }

    public function hasNewPrice(): bool
    {
        return $this->new_price_minor !== null;
    }

    public function hasPriceChanged(): bool
    {
        return $this->previous_price_minor
            !== $this->new_price_minor;
    }

    public function isPriceIncrease(): bool
    {
        return $this->hasPreviousPrice()
            && $this->hasNewPrice()
            && $this->new_price_minor
                > $this->previous_price_minor;
    }

    public function isPriceDecrease(): bool
    {
        return $this->hasPreviousPrice()
            && $this->hasNewPrice()
            && $this->new_price_minor
                < $this->previous_price_minor;
    }

    public function getPriceDifferenceMinor(): ?int
    {
        if (
            !$this->hasPreviousPrice()
            || !$this->hasNewPrice()
        ) {
            return null;
        }

        return $this->new_price_minor
            - $this->previous_price_minor;
    }

    public function getPriceChangePercentage(): ?float
    {
        if (
            !$this->hasPreviousPrice()
            || !$this->hasNewPrice()
            || $this->previous_price_minor <= 0
        ) {
            return null;
        }

        return round(
            (
                $this->getPriceDifferenceMinor()
                / $this->previous_price_minor
            ) * 100,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Free and Premium Pricing Changes
    |--------------------------------------------------------------------------
    */

    public function changedFromFreeToPremium(): bool
    {
        return $this->previous_price_minor === 0
            && $this->new_price_minor !== null
            && $this->new_price_minor > 0;
    }

    public function changedFromPremiumToFree(): bool
    {
        return $this->previous_price_minor !== null
            && $this->previous_price_minor > 0
            && $this->new_price_minor === 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Promotional Price Change Helpers
    |--------------------------------------------------------------------------
    */

    public function hadSalePrice(): bool
    {
        return $this->previous_sale_price_minor
            !== null;
    }

    public function hasNewSalePrice(): bool
    {
        return $this->new_sale_price_minor
            !== null;
    }

    public function hasSalePriceChanged(): bool
    {
        return $this->previous_sale_price_minor
            !== $this->new_sale_price_minor;
    }

    public function wasSalePriceAdded(): bool
    {
        return !$this->hadSalePrice()
            && $this->hasNewSalePrice();
    }

    public function wasSalePriceRemoved(): bool
    {
        return $this->hadSalePrice()
            && !$this->hasNewSalePrice();
    }

    public function isSalePriceIncrease(): bool
    {
        return $this->hadSalePrice()
            && $this->hasNewSalePrice()
            && $this->new_sale_price_minor
                > $this->previous_sale_price_minor;
    }

    public function isSalePriceDecrease(): bool
    {
        return $this->hadSalePrice()
            && $this->hasNewSalePrice()
            && $this->new_sale_price_minor
                < $this->previous_sale_price_minor;
    }

    public function getSalePriceDifferenceMinor(): ?int
    {
        if (
            !$this->hadSalePrice()
            || !$this->hasNewSalePrice()
        ) {
            return null;
        }

        return $this->new_sale_price_minor
            - $this->previous_sale_price_minor;
    }

    public function getSalePriceChangePercentage(): ?float
    {
        if (
            !$this->hadSalePrice()
            || !$this->hasNewSalePrice()
            || $this->previous_sale_price_minor <= 0
        ) {
            return null;
        }

        return round(
            (
                $this->getSalePriceDifferenceMinor()
                / $this->previous_sale_price_minor
            ) * 100,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Previous Promotional Discount
    |--------------------------------------------------------------------------
    */

    public function getPreviousDiscountMinor(): ?int
    {
        if (
            !$this->hasPreviousPrice()
            || !$this->hadSalePrice()
        ) {
            return null;
        }

        return max(
            0,
            $this->previous_price_minor
            - $this->previous_sale_price_minor
        );
    }

    /*
    |--------------------------------------------------------------------------
    | New Promotional Discount
    |--------------------------------------------------------------------------
    */

    public function getNewDiscountMinor(): ?int
    {
        if (
            !$this->hasNewPrice()
            || !$this->hasNewSalePrice()
        ) {
            return null;
        }

        return max(
            0,
            $this->new_price_minor
            - $this->new_sale_price_minor
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Formatting
    |--------------------------------------------------------------------------
    |
    | Reuses the currency formatting implementation
    | from WebsiteTemplatePrice.
    |
    | The historical currency is used instead of the
    | current price record's currency.
    |
    */

    protected function formatAmount(
        ?int $amountMinor
    ): ?string {
        if ($amountMinor === null) {
            return null;
        }

        $formatter = new WebsiteTemplatePrice([
            'currency' => $this->currency,
        ]);

        return $formatter->formatAmount(
            $amountMinor
        );
    }

    public function getFormattedPreviousPrice(): ?string
    {
        return $this->formatAmount(
            $this->previous_price_minor
        );
    }

    public function getFormattedNewPrice(): ?string
    {
        return $this->formatAmount(
            $this->new_price_minor
        );
    }

    public function getFormattedPreviousSalePrice(): ?string
    {
        return $this->formatAmount(
            $this->previous_sale_price_minor
        );
    }

    public function getFormattedNewSalePrice(): ?string
    {
        return $this->formatAmount(
            $this->new_sale_price_minor
        );
    }

    public function getFormattedPriceDifference(): ?string
    {
        $difference = $this->getPriceDifferenceMinor();

        if ($difference === null) {
            return null;
        }

        $formatted = $this->formatAmount(
            abs($difference)
        );

        return match (true) {
            $difference > 0 => '+' . $formatted,
            $difference < 0 => '-' . $formatted,
            default => $formatted,
        };
    }

    public function getFormattedSalePriceDifference(): ?string
    {
        $difference = $this->getSalePriceDifferenceMinor();

        if ($difference === null) {
            return null;
        }

        $formatted = $this->formatAmount(
            abs($difference)
        );

        return match (true) {
            $difference > 0 => '+' . $formatted,
            $difference < 0 => '-' . $formatted,
            default => $formatted,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Previous Configuration Snapshot
    |--------------------------------------------------------------------------
    */

    public function getPreviousValues(): array
    {
        return $this->previous_values ?? [];
    }

    public function getPreviousValue(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getPreviousValues(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | New Configuration Snapshot
    |--------------------------------------------------------------------------
    */

    public function getNewValues(): array
    {
        return $this->new_values ?? [];
    }

    public function getNewValue(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getNewValues(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Change Comparison
    |--------------------------------------------------------------------------
    */

    public function hasConfigurationChanged(): bool
    {
        return $this->getPreviousValues()
            !== $this->getNewValues();
    }

    public function hasValueChanged(
        string $key
    ): bool {
        $missing = new \stdClass();

        return $this->getPreviousValue(
            $key,
            $missing
        ) !== $this->getNewValue(
            $key,
            $missing
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Changed Configuration Fields
    |--------------------------------------------------------------------------
    |
    | Returns changed top-level fields.
    | Nested values are retained as complete values.
    |
    */

    public function getChangedFields(): array
    {
        $previous = $this->getPreviousValues();
        $current = $this->getNewValues();

        $keys = array_unique(
            array_merge(
                array_keys($previous),
                array_keys($current)
            )
        );

        $changes = [];

        foreach ($keys as $key) {
            $hadPrevious = array_key_exists(
                $key,
                $previous
            );

            $hasCurrent = array_key_exists(
                $key,
                $current
            );

            $oldValue = $previous[$key] ?? null;
            $newValue = $current[$key] ?? null;

            if (
                $hadPrevious !== $hasCurrent
                || $oldValue !== $newValue
            ) {
                $changes[$key] = [
                    'previous' => $oldValue,
                    'new' => $newValue,
                    'previous_exists' => $hadPrevious,
                    'new_exists' => $hasCurrent,
                ];
            }
        }

        return $changes;
    }

    /*
    |--------------------------------------------------------------------------
    | Change Reason Helpers
    |--------------------------------------------------------------------------
    */

    public function hasReason(): bool
    {
        return filled($this->reason);
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Attribution
    |--------------------------------------------------------------------------
    */

    public function hasAdministrator(): bool
    {
        return $this->changed_by !== null;
    }

    public function wasChangedBy(
        int $userId
    ): bool {
        return $this->changed_by === $userId;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Reference Consistency
    |--------------------------------------------------------------------------
    |
    | A history record may exist without an individual
    | price reference, as permitted by the migration.
    |
    | If a price reference exists, it must belong to
    | the same template, currency and payment mode.
    |
    */

    public function hasConsistentPriceReference(): bool
    {
        if ($this->website_template_price_id === null) {
            return true;
        }

        return $this->price()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->where(
                'currency',
                $this->currency
            )
            ->where(
                'livemode',
                $this->livemode
            )
            ->exists();
    }

    public function hasConsistentReferences(): bool
    {
        return $this->website_template_id !== null
            && $this->website_template_id > 0
            && $this->template()->exists()
            && $this->hasConsistentPriceReference();
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Record Validation
    |--------------------------------------------------------------------------
    |
    | The pricing service must call these checks before
    | inserting an audit record.
    |
    | Administrator authorisation and snapshot accuracy
    | must be verified separately.
    |
    */

    public function meetsLocalAuditRequirements(): bool
    {
        return $this->hasValidAction()
            && $this->hasValidCurrencyFormat()
            && $this->hasValidMonetaryValues()
            && $this->hasConsistentReferences();
    }

    /*
    |--------------------------------------------------------------------------
    | Human-Readable Action Labels
    |--------------------------------------------------------------------------
    */

    public function getActionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_CREATED =>
                'Pricing record created',

            self::ACTION_UPDATED =>
                'Pricing configuration updated',

            self::ACTION_PRICE_CHANGED =>
                'Regular price changed',

            self::ACTION_SALE_PRICE_CHANGED =>
                'Promotional price changed',

            self::ACTION_SALE_STARTED =>
                'Promotion started',

            self::ACTION_SALE_ENDED =>
                'Promotion ended',

            self::ACTION_SALE_REMOVED =>
                'Promotional price removed',

            self::ACTION_ACTIVATED =>
                'Pricing activated',

            self::ACTION_DEACTIVATED =>
                'Pricing deactivated',

            self::ACTION_SCHEDULE_CHANGED =>
                'Pricing schedule changed',

            self::ACTION_STRIPE_SYNCHRONISED =>
                'Stripe pricing synchronised',

            self::ACTION_ARCHIVED =>
                'Pricing archived',

            default =>
                'Unknown pricing action',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Price Change Direction
    |--------------------------------------------------------------------------
    */

    public function getPriceChangeDirection(): string
    {
        if (
            !$this->hasPreviousPrice()
            && $this->hasNewPrice()
        ) {
            return 'created';
        }

        if (
            $this->hasPreviousPrice()
            && !$this->hasNewPrice()
        ) {
            return 'removed';
        }

        if ($this->isPriceIncrease()) {
            return 'increase';
        }

        if ($this->isPriceDecrease()) {
            return 'decrease';
        }

        return 'unchanged';
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Audit Summary
    |--------------------------------------------------------------------------
    |
    | Intended for authorised administrative services.
    | Do not expose this directly through public APIs.
    |
    */

    public function getAuditSummary(): array
    {
        return [
            'website_template_price_history_id' =>
                $this->id,

            'website_template_id' =>
                $this->website_template_id,

            'website_template_price_id' =>
                $this->website_template_price_id,

            'action' =>
                $this->action,

            'action_label' =>
                $this->getActionLabel(),

            'currency' =>
                $this->currency,

            'previous_price_minor' =>
                $this->previous_price_minor,

            'new_price_minor' =>
                $this->new_price_minor,

            'previous_sale_price_minor' =>
                $this->previous_sale_price_minor,

            'new_sale_price_minor' =>
                $this->new_sale_price_minor,

            'formatted_previous_price' =>
                $this->getFormattedPreviousPrice(),

            'formatted_new_price' =>
                $this->getFormattedNewPrice(),

            'formatted_previous_sale_price' =>
                $this->getFormattedPreviousSalePrice(),

            'formatted_new_sale_price' =>
                $this->getFormattedNewSalePrice(),

            'price_difference_minor' =>
                $this->getPriceDifferenceMinor(),

            'price_change_percentage' =>
                $this->getPriceChangePercentage(),

            'price_change_direction' =>
                $this->getPriceChangeDirection(),

            'sale_price_difference_minor' =>
                $this->getSalePriceDifferenceMinor(),

            'sale_price_change_percentage' =>
                $this->getSalePriceChangePercentage(),

            'changed_fields' =>
                $this->getChangedFields(),

            'reason' =>
                $this->reason,

            'livemode' =>
                $this->livemode,

            'changed_by' =>
                $this->changed_by,

            'recorded_at' =>
                $this->created_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Record Modification Protection
    |--------------------------------------------------------------------------
    */

    public function canBeModified(): bool
    {
        return false;
    }

    public function canBeDeleted(): bool
    {
        return false;
    }
}