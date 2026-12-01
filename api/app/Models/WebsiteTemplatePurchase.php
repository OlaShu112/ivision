<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteTemplatePurchase extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_template_purchases';

    /*
    |--------------------------------------------------------------------------
    | Purchase Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_PARTIALLY_REFUNDED,
        self::STATUS_REFUNDED,
    ];

    /*
    |--------------------------------------------------------------------------
    | Payment Providers
    |--------------------------------------------------------------------------
    */

    public const PROVIDER_STRIPE = 'stripe';

    public const PROVIDERS = [
        self::PROVIDER_STRIPE,
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'store_id',
        'website_template_id',
        'website_template_version_id',
        'website_template_price_id',
        'platform_invoice_id',
        'purchased_by',

        'reference',
        'idempotency_key',

        'provider',
        'stripe_customer_id',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'stripe_charge_id',

        'currency',
        'subtotal_minor',
        'discount_minor',
        'tax_minor',
        'total_minor',
        'amount_paid_minor',
        'fee_minor',
        'refunded_minor',

        'status',
        'payment_method',
        'livemode',

        'pricing_snapshot',
        'metadata',
        'failure_reason',

        'paid_at',
        'failed_at',
        'cancelled_at',
        'refunded_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'provider' => self::PROVIDER_STRIPE,
        'currency' => 'gbp',

        'discount_minor' => 0,
        'tax_minor' => 0,
        'amount_paid_minor' => 0,
        'fee_minor' => 0,
        'refunded_minor' => 0,

        'status' => self::STATUS_PENDING,
        'livemode' => false,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'store_id' => 'integer',
        'website_template_id' => 'integer',
        'website_template_version_id' => 'integer',
        'website_template_price_id' => 'integer',
        'platform_invoice_id' => 'integer',
        'purchased_by' => 'integer',

        'subtotal_minor' => 'integer',
        'discount_minor' => 'integer',
        'tax_minor' => 'integer',
        'total_minor' => 'integer',
        'amount_paid_minor' => 'integer',
        'fee_minor' => 'integer',
        'refunded_minor' => 'integer',

        'livemode' => 'boolean',

        'pricing_snapshot' => 'array',
        'metadata' => 'array',

        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Sensitive Internal Attributes
    |--------------------------------------------------------------------------
    |
    | Public API responses should use dedicated API resources
    | with explicitly permitted fields.
    |
    */

    protected $hidden = [
        'idempotency_key',
        'stripe_customer_id',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'stripe_charge_id',
        'pricing_snapshot',
        'metadata',
        'failure_reason',
    ];

    /*
    |--------------------------------------------------------------------------
    | Business Relationship
    |--------------------------------------------------------------------------
    */

    public function store(): BelongsTo
    {
        return $this->belongsTo(
            Store::class,
            'store_id'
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
    | Website Template Version Relationship
    |--------------------------------------------------------------------------
    */

    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteTemplateVersion::class,
            'website_template_version_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Price Relationship
    |--------------------------------------------------------------------------
    */

    public function templatePrice(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteTemplatePrice::class,
            'website_template_price_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Platform Invoice Relationship
    |--------------------------------------------------------------------------
    */

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(
            PlatformInvoice::class,
            'platform_invoice_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchasing User Relationship
    |--------------------------------------------------------------------------
    */

    public function purchaser(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'purchased_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Template License Relationships
    |--------------------------------------------------------------------------
    */

    public function licenses(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplateLicense::class,
            'website_template_purchase_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForStore(
        Builder $query,
        int $storeId
    ): Builder {
        return $query->where(
            'store_id',
            $storeId
        );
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

    public function scopeForVersion(
        Builder $query,
        int $versionId
    ): Builder {
        return $query->where(
            'website_template_version_id',
            $versionId
        );
    }

    public function scopeForPurchaser(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'purchased_by',
            $userId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Status Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_PENDING
        );
    }

    public function scopeProcessing(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_PROCESSING
        );
    }

    public function scopePaid(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_PAID
        );
    }

    public function scopeFailed(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_FAILED
        );
    }

    public function scopeCancelled(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_CANCELLED
        );
    }

    public function scopePartiallyRefunded(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_PARTIALLY_REFUNDED
        );
    }

    public function scopeRefunded(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_REFUNDED
        );
    }

    public function scopeAwaitingPayment(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'status',
            [
                self::STATUS_PENDING,
                self::STATUS_PROCESSING,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Completed Payment Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePaymentReceived(
        Builder $query
    ): Builder {
        return $query
            ->whereIn(
                'status',
                [
                    self::STATUS_PAID,
                    self::STATUS_PARTIALLY_REFUNDED,
                    self::STATUS_REFUNDED,
                ]
            )
            ->whereNotNull('paid_at')
            ->where('paid_at', '<=', now())
            ->whereColumn(
                'amount_paid_minor',
                '>=',
                'total_minor'
            )
            ->where('amount_paid_minor', '>', 0);
    }

    public function scopeWithRefunds(
        Builder $query
    ): Builder {
        return $query->where(
            'refunded_minor',
            '>',
            0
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
        return $query->where(
            'livemode',
            true
        );
    }

    public function scopeTest(
        Builder $query
    ): Builder {
        return $query->where(
            'livemode',
            false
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

    public function scopeForProvider(
        Builder $query,
        string $provider
    ): Builder {
        return $query->where(
            'provider',
            $provider
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Reference Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForReference(
        Builder $query,
        string $reference
    ): Builder {
        return $query->where(
            'reference',
            $reference
        );
    }

    public function scopeForIdempotencyKey(
        Builder $query,
        string $idempotencyKey
    ): Builder {
        return $query->where(
            'idempotency_key',
            $idempotencyKey
        );
    }

    public function scopeForCheckoutSession(
        Builder $query,
        string $sessionId
    ): Builder {
        return $query->where(
            'stripe_checkout_session_id',
            $sessionId
        );
    }

    public function scopeForPaymentIntent(
        Builder $query,
        string $paymentIntentId
    ): Builder {
        return $query->where(
            'stripe_payment_intent_id',
            $paymentIntentId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Ordering
    |--------------------------------------------------------------------------
    */

    public function scopeLatestPurchases(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isPartiallyRefunded(): bool
    {
        return $this->status
            === self::STATUS_PARTIALLY_REFUNDED;
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->isPending()
            || $this->isProcessing();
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

    public function usesStripe(): bool
    {
        return $this->provider === self::PROVIDER_STRIPE;
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Amount Validation
    |--------------------------------------------------------------------------
    |
    | These calculations assume that tax_minor represents
    | tax added to the discounted subtotal.
    |
    | The financial service must calculate and validate all
    | amounts before creating the purchase.
    |
    */

    public function hasValidFinancialAmounts(): bool
    {
        $amounts = [
            $this->subtotal_minor,
            $this->discount_minor,
            $this->tax_minor,
            $this->total_minor,
            $this->amount_paid_minor,
            $this->fee_minor,
            $this->refunded_minor,
        ];

        foreach ($amounts as $amount) {
            if ($amount === null || $amount < 0) {
                return false;
            }
        }

        if (
            $this->discount_minor
            > $this->subtotal_minor
        ) {
            return false;
        }

        if (
            $this->refunded_minor
            > $this->amount_paid_minor
        ) {
            return false;
        }

        if (
            $this->amount_paid_minor
            > $this->total_minor
        ) {
            return false;
        }

        return $this->total_minor
            === $this->getCalculatedTotalMinor();
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Calculations
    |--------------------------------------------------------------------------
    */

    public function getDiscountedSubtotalMinor(): int
    {
        return max(
            0,
            (int) $this->subtotal_minor
            - (int) $this->discount_minor
        );
    }

    public function getCalculatedTotalMinor(): int
    {
        return $this->getDiscountedSubtotalMinor()
            + (int) $this->tax_minor;
    }

    public function getOutstandingAmountMinor(): int
    {
        return max(
            0,
            (int) $this->total_minor
            - (int) $this->amount_paid_minor
        );
    }

    public function getRefundableAmountMinor(): int
    {
        return max(
            0,
            (int) $this->amount_paid_minor
            - (int) $this->refunded_minor
        );
    }

    public function getNetCollectedAmountMinor(): int
    {
        return (int) $this->amount_paid_minor
            - (int) $this->refunded_minor;
    }

    public function getNetProceedsMinor(): int
    {
        return $this->getNetCollectedAmountMinor()
            - (int) $this->fee_minor;
    }

    public function getDiscountPercentage(): float
    {
        if ($this->subtotal_minor <= 0) {
            return 0.0;
        }

        return round(
            (
                $this->discount_minor
                / $this->subtotal_minor
            ) * 100,
            2
        );
    }

    public function getRefundPercentage(): float
    {
        if ($this->amount_paid_minor <= 0) {
            return 0.0;
        }

        return round(
            (
                $this->refunded_minor
                / $this->amount_paid_minor
            ) * 100,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Completion Helpers
    |--------------------------------------------------------------------------
    |
    | These helpers inspect locally recorded payment data.
    | They do not independently verify payments with Stripe.
    |
    */

    public function hasReceivedPayment(): bool
    {
        return in_array(
            $this->status,
            [
                self::STATUS_PAID,
                self::STATUS_PARTIALLY_REFUNDED,
                self::STATUS_REFUNDED,
            ],
            true
        )
            && $this->paid_at !== null
            && $this->paid_at->lte(now())
            && $this->amount_paid_minor > 0
            && $this->amount_paid_minor
                >= $this->total_minor
            && $this->hasValidFinancialAmounts();
    }

    public function isFullyPaid(): bool
    {
        return $this->isPaid()
            && $this->hasReceivedPayment()
            && $this->getOutstandingAmountMinor() === 0
            && $this->refunded_minor === 0;
    }

    public function hasRefunds(): bool
    {
        return $this->refunded_minor > 0;
    }

    public function isFullyRefunded(): bool
    {
        return $this->hasReceivedPayment()
            && $this->amount_paid_minor > 0
            && $this->refunded_minor
                === $this->amount_paid_minor;
    }

    public function hasPartialRefund(): bool
    {
        return $this->hasReceivedPayment()
            && $this->refunded_minor > 0
            && $this->refunded_minor
                < $this->amount_paid_minor;
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Reference Helpers
    |--------------------------------------------------------------------------
    */

    public function hasStripeCustomer(): bool
    {
        return filled(
            $this->stripe_customer_id
        );
    }

    public function hasCheckoutSession(): bool
    {
        return filled(
            $this->stripe_checkout_session_id
        );
    }

    public function hasPaymentIntent(): bool
    {
        return filled(
            $this->stripe_payment_intent_id
        );
    }

    public function hasStripeCharge(): bool
    {
        return filled(
            $this->stripe_charge_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Reference Helpers
    |--------------------------------------------------------------------------
    */

    public function hasReference(): bool
    {
        return filled(
            $this->reference
        );
    }

    public function hasIdempotencyKey(): bool
    {
        return filled(
            $this->idempotency_key
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Helpers
    |--------------------------------------------------------------------------
    */

    public function hasInvoice(): bool
    {
        return $this->platform_invoice_id !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Snapshot Helpers
    |--------------------------------------------------------------------------
    */

    public function hasPricingSnapshot(): bool
    {
        return is_array($this->pricing_snapshot)
            && !empty($this->pricing_snapshot);
    }

    public function getPricingSnapshot(): array
    {
        return $this->pricing_snapshot ?? [];
    }

    public function getPricingSnapshotValue(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getPricingSnapshot(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Metadata Helpers
    |--------------------------------------------------------------------------
    */

    public function getMetadata(): array
    {
        return $this->metadata ?? [];
    }

    public function getMetadataValue(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getMetadata(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Ownership Helpers
    |--------------------------------------------------------------------------
    |
    | These checks do not replace authentication, policies
    | or tenant-level authorisation.
    |
    */

    public function belongsToStore(
        int $storeId
    ): bool {
        return $this->store_id === $storeId;
    }

    public function belongsToPurchaser(
        int $userId
    ): bool {
        return $this->purchased_by === $userId;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Relationship Consistency
    |--------------------------------------------------------------------------
    */

    public function hasConsistentTemplateReferences(): bool
    {
        if (
            $this->website_template_id === null
            || $this->website_template_version_id === null
            || $this->website_template_price_id === null
        ) {
            return false;
        }

        $versionMatches = $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->exists();

        $priceMatches = $this->templatePrice()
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

        return $versionMatches
            && $priceMatches;
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Relationship Consistency
    |--------------------------------------------------------------------------
    */

    public function hasConsistentInvoice(): bool
    {
        if (!$this->hasInvoice()) {
            return true;
        }

        return $this->invoice()
            ->where(
                'store_id',
                $this->store_id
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

    /*
    |--------------------------------------------------------------------------
    | Template License Helpers
    |--------------------------------------------------------------------------
    */

    public function hasLicenses(): bool
    {
        return $this->licenses()->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Preliminary License Eligibility
    |--------------------------------------------------------------------------
    |
    | A true result does not authorise license issuance.
    |
    | The entitlement service must verify the payment with
    | Stripe, validate the business and payment environment,
    | and prevent duplicate license issuance transactionally.
    |
    */

    public function meetsLocalLicenseRequirements(
        bool $expectedLivemode
    ): bool {
        return $this->exists
            && $this->livemode === $expectedLivemode
            && $this->usesStripe()
            && $this->isFullyPaid()
            && $this->hasPaymentIntent()
            && $this->hasPricingSnapshot()
            && $this->hasConsistentTemplateReferences()
            && $this->hasConsistentInvoice()
            && !$this->hasLicenses();
    }

    /*
    |--------------------------------------------------------------------------
    | Refund Eligibility
    |--------------------------------------------------------------------------
    |
    | Refunds must be authorised and processed through the
    | dedicated payment service. This method only checks
    | preliminary local eligibility.
    |
    */

    public function meetsLocalRefundRequirements(
        int $amountMinor,
        bool $expectedLivemode
    ): bool {
        return $this->exists
            && $this->livemode === $expectedLivemode
            && $this->usesStripe()
            && $this->hasReceivedPayment()
            && !$this->isFullyRefunded()
            && $this->hasPaymentIntent()
            && $amountMinor > 0
            && $amountMinor
                <= $this->getRefundableAmountMinor();
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Cancellation Eligibility
    |--------------------------------------------------------------------------
    |
    | The payment service must also confirm that any Stripe
    | Checkout Session has expired or been safely cancelled.
    |
    */

    public function meetsLocalCancellationRequirements(): bool
    {
        return $this->exists
            && $this->isPending()
            && $this->amount_paid_minor === 0
            && $this->paid_at === null
            && !$this->hasInvoice()
            && !$this->hasLicenses();
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Record Protection
    |--------------------------------------------------------------------------
    |
    | Purchase records are retained for auditing, financial
    | reconciliation and historical reporting.
    |
    | Application services must enforce this restriction.
    |
    */

    public function canBeDeleted(): bool
    {
        return false;
    }
}