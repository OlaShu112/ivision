<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteTemplateLicense extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_template_licenses';

    /*
    |--------------------------------------------------------------------------
    | License Sources
    |--------------------------------------------------------------------------
    */

    public const SOURCE_LEGACY = 'legacy';

    public const SOURCE_FREE = 'free';

    public const SOURCE_PURCHASE = 'purchase';

    public const SOURCE_SUBSCRIPTION = 'subscription';

    public const SOURCE_ADMINISTRATOR = 'administrator';

    public const SOURCES = [
        self::SOURCE_LEGACY,
        self::SOURCE_FREE,
        self::SOURCE_PURCHASE,
        self::SOURCE_SUBSCRIPTION,
        self::SOURCE_ADMINISTRATOR,
    ];

    /*
    |--------------------------------------------------------------------------
    | License Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REVOKED = 'revoked';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_SUSPENDED,
        self::STATUS_EXPIRED,
        self::STATUS_REVOKED,
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'store_id',
        'website_template_id',
        'website_template_purchase_id',
        'store_subscription_id',
        'subscription_plan_template_id',

        'reference',
        'source_key',
        'source_type',

        'status',
        'livemode',
        'includes_updates',

        'granted_at',
        'starts_at',
        'expires_at',
        'suspended_at',
        'revoked_at',

        'revocation_reason',

        'granted_by',
        'revoked_by',

        'metadata',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'livemode' => false,
        'includes_updates' => true,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'store_id' => 'integer',
        'website_template_id' => 'integer',
        'website_template_purchase_id' => 'integer',
        'store_subscription_id' => 'integer',
        'subscription_plan_template_id' => 'integer',

        'livemode' => 'boolean',
        'includes_updates' => 'boolean',

        'granted_by' => 'integer',
        'revoked_by' => 'integer',

        'metadata' => 'array',

        'granted_at' => 'datetime',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'suspended_at' => 'datetime',
        'revoked_at' => 'datetime',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Sensitive Internal Attributes
    |--------------------------------------------------------------------------
    */

    protected $hidden = [
        'source_key',
        'metadata',
        'revocation_reason',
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
    | Website Template Purchase Relationship
    |--------------------------------------------------------------------------
    */

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteTemplatePurchase::class,
            'website_template_purchase_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Subscription Relationship
    |--------------------------------------------------------------------------
    */

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            StoreSubscription::class,
            'store_subscription_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Template Relationship
    |--------------------------------------------------------------------------
    */

    public function subscriptionPlanTemplate(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionPlanTemplate::class,
            'subscription_plan_template_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Relationships
    |--------------------------------------------------------------------------
    */

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'granted_by'
        );
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'revoked_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Assignment Relationships
    |--------------------------------------------------------------------------
    */

    public function assignments(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplateAssignment::class,
            'website_template_license_id'
        );
    }

    public function draftAssignments(): HasMany
    {
        return $this->assignments()
            ->where('environment', 'draft');
    }

    public function publishedAssignments(): HasMany
    {
        return $this->assignments()
            ->where('environment', 'published');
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

    public function scopeForPurchase(
        Builder $query,
        int $purchaseId
    ): Builder {
        return $query->where(
            'website_template_purchase_id',
            $purchaseId
        );
    }

    public function scopeForSubscription(
        Builder $query,
        int $subscriptionId
    ): Builder {
        return $query->where(
            'store_subscription_id',
            $subscriptionId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | License Source Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForSource(
        Builder $query,
        string $source
    ): Builder {
        return $query->where(
            'source_type',
            $source
        );
    }

    public function scopeLegacy(
        Builder $query
    ): Builder {
        return $query->forSource(
            self::SOURCE_LEGACY
        );
    }

    public function scopeFree(
        Builder $query
    ): Builder {
        return $query->forSource(
            self::SOURCE_FREE
        );
    }

    public function scopePurchased(
        Builder $query
    ): Builder {
        return $query->forSource(
            self::SOURCE_PURCHASE
        );
    }

    public function scopeSubscriptionBased(
        Builder $query
    ): Builder {
        return $query->forSource(
            self::SOURCE_SUBSCRIPTION
        );
    }

    public function scopeAdministratorGranted(
        Builder $query
    ): Builder {
        return $query->forSource(
            self::SOURCE_ADMINISTRATOR
        );
    }

    /*
    |--------------------------------------------------------------------------
    | License Status Query Scopes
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

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_ACTIVE
        );
    }

    public function scopeSuspended(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_SUSPENDED
        );
    }

    public function scopeExpired(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_EXPIRED
        );
    }

    public function scopeRevoked(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_REVOKED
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

    /*
    |--------------------------------------------------------------------------
    | License Reference Query Scopes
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

    public function scopeForSourceKey(
        Builder $query,
        string $sourceKey
    ): Builder {
        return $query->where(
            'source_key',
            $sourceKey
        );
    }

    /*
    |--------------------------------------------------------------------------
    | License Update Entitlement
    |--------------------------------------------------------------------------
    */

    public function scopeWithUpdates(
        Builder $query
    ): Builder {
        return $query->where(
            'includes_updates',
            true
        );
    }

    public function scopeWithoutUpdates(
        Builder $query
    ): Builder {
        return $query->where(
            'includes_updates',
            false
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Permanent and Time-Limited Licenses
    |--------------------------------------------------------------------------
    */

    public function scopePermanent(
        Builder $query
    ): Builder {
        return $query->whereNull(
            'expires_at'
        );
    }

    public function scopeTimeLimited(
        Builder $query
    ): Builder {
        return $query->whereNotNull(
            'expires_at'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Effective License Period
    |--------------------------------------------------------------------------
    |
    | This scope checks local license status and dates only.
    | Source-specific entitlement verification is performed
    | separately by the application service.
    |
    */

    public function scopeEffective(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->active()
            ->whereIn(
                'source_type',
                self::SOURCES
            )
            ->whereNotNull('granted_at')
            ->where('granted_at', '<=', $at)
            ->whereNull('suspended_at')
            ->whereNull('revoked_at')
            ->where(
                function (Builder $builder) use ($at) {
                    $builder
                        ->whereNull('starts_at')
                        ->orWhere(
                            'starts_at',
                            '<=',
                            $at
                        );
                }
            )
            ->where(
                function (Builder $builder) use ($at) {
                    $builder
                        ->whereNull('expires_at')
                        ->orWhere(
                            'expires_at',
                            '>',
                            $at
                        );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Locally Available Licenses
    |--------------------------------------------------------------------------
    */

    public function scopeAvailable(
        Builder $query,
        int $storeId,
        int $templateId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): Builder {
        return $query
            ->forStore($storeId)
            ->forTemplate($templateId)
            ->forMode($livemode)
            ->effective($at);
    }

    /*
    |--------------------------------------------------------------------------
    | Scheduled Licenses
    |--------------------------------------------------------------------------
    */

    public function scopeScheduled(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->active()
            ->whereNull('suspended_at')
            ->whereNull('revoked_at')
            ->whereNotNull('starts_at')
            ->where('starts_at', '>', $at);
    }

    /*
    |--------------------------------------------------------------------------
    | Licenses Due for Expiry
    |--------------------------------------------------------------------------
    */

    public function scopeDueForExpiry(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->whereIn(
                'status',
                [
                    self::STATUS_ACTIVE,
                    self::STATUS_SUSPENDED,
                ]
            )
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $at);
    }

    /*
    |--------------------------------------------------------------------------
    | Licenses Expiring Soon
    |--------------------------------------------------------------------------
    */

    public function scopeExpiringSoon(
        Builder $query,
        int $days = 30,
        ?CarbonInterface $at = null
    ): Builder {
        if ($days < 0) {
            throw new \InvalidArgumentException(
                'The expiry period cannot be negative.'
            );
        }

        $at ??= now();

        $until = $at->copy()->addDays($days);

        return $query
            ->effective($at)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', $at)
            ->where('expires_at', '<=', $until);
    }

    /*
    |--------------------------------------------------------------------------
    | License Ordering
    |--------------------------------------------------------------------------
    */

    public function scopeLatestGranted(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('granted_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | License Source Helpers
    |--------------------------------------------------------------------------
    */

    public function isLegacy(): bool
    {
        return $this->source_type
            === self::SOURCE_LEGACY;
    }

    public function isFree(): bool
    {
        return $this->source_type
            === self::SOURCE_FREE;
    }

    public function isPurchased(): bool
    {
        return $this->source_type
            === self::SOURCE_PURCHASE;
    }

    public function isSubscriptionBased(): bool
    {
        return $this->source_type
            === self::SOURCE_SUBSCRIPTION;
    }

    public function isAdministratorGranted(): bool
    {
        return $this->source_type
            === self::SOURCE_ADMINISTRATOR;
    }

    public function hasValidSource(): bool
    {
        return in_array(
            $this->source_type,
            self::SOURCES,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | License Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status
            === self::STATUS_PENDING;
    }

    public function isActive(): bool
    {
        return $this->status
            === self::STATUS_ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status
            === self::STATUS_SUSPENDED
            || $this->suspended_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->status
            === self::STATUS_REVOKED
            || $this->revoked_at !== null;
    }

    public function hasValidStatus(): bool
    {
        return in_array(
            $this->status,
            self::STATUSES,
            true
        );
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
    | Update Entitlement Helpers
    |--------------------------------------------------------------------------
    */

    public function includesUpdates(): bool
    {
        return (bool) $this->includes_updates;
    }

    /*
    |--------------------------------------------------------------------------
    | License Period Helpers
    |--------------------------------------------------------------------------
    */

    public function isPermanent(): bool
    {
        return $this->expires_at === null;
    }

    public function isTimeLimited(): bool
    {
        return $this->expires_at !== null;
    }

    public function hasValidPeriod(): bool
    {
        if (
            $this->starts_at !== null
            && $this->expires_at !== null
            && $this->expires_at->lte(
                $this->starts_at
            )
        ) {
            return false;
        }

        if (
            $this->granted_at !== null
            && $this->expires_at !== null
            && $this->expires_at->lte(
                $this->granted_at
            )
        ) {
            return false;
        }

        return true;
    }

    public function isScheduled(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->isActive()
            && !$this->isSuspended()
            && !$this->isRevoked()
            && $this->starts_at !== null
            && $this->starts_at->gt($at);
    }

    public function isExpired(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->status
            === self::STATUS_EXPIRED
            || (
                $this->expires_at !== null
                && $this->expires_at->lte($at)
            );
    }

    public function hasBeenGranted(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->granted_at !== null
            && $this->granted_at->lte($at);
    }

    /*
    |--------------------------------------------------------------------------
    | Effective License Validation
    |--------------------------------------------------------------------------
    |
    | A locally effective license is not sufficient proof
    | of payment, subscription eligibility or authorisation.
    |
    */

    public function isEffective(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$this->isActive()
            || !$this->hasValidSource()
            || !$this->hasValidPeriod()
            || !$this->hasBeenGranted($at)
            || $this->isSuspended()
            || $this->isRevoked()
            || $this->isExpired($at)
        ) {
            return false;
        }

        if (
            $this->starts_at !== null
            && $this->starts_at->gt($at)
        ) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Remaining License Period
    |--------------------------------------------------------------------------
    */

    public function getRemainingDays(
        ?CarbonInterface $at = null
    ): ?int {
        $at ??= now();

        if ($this->expires_at === null) {
            return null;
        }

        if ($this->expires_at->lte($at)) {
            return 0;
        }

        return (int) ceil(
            $at->diffInSeconds(
                $this->expires_at
            ) / 86400
        );
    }

    public function isExpiringSoon(
        int $days = 30,
        ?CarbonInterface $at = null
    ): bool {
        if ($days < 0) {
            throw new \InvalidArgumentException(
                'The expiry period cannot be negative.'
            );
        }

        $at ??= now();

        return $this->isEffective($at)
            && $this->expires_at !== null
            && $this->expires_at->lte(
                $at->copy()->addDays($days)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Ownership Helpers
    |--------------------------------------------------------------------------
    |
    | Ownership checks must be combined with authenticated
    | user authorisation in the application service.
    |
    */

    public function belongsToStore(
        int $storeId
    ): bool {
        return $this->store_id === $storeId;
    }

    public function belongsToTemplate(
        int $templateId
    ): bool {
        return $this->website_template_id
            === $templateId;
    }

    /*
    |--------------------------------------------------------------------------
    | Source Reference Helpers
    |--------------------------------------------------------------------------
    */

    public function hasPurchaseReference(): bool
    {
        return $this->website_template_purchase_id
            !== null;
    }

    public function hasSubscriptionReference(): bool
    {
        return $this->store_subscription_id
            !== null;
    }

    public function hasSubscriptionPlanTemplateReference(): bool
    {
        return $this->subscription_plan_template_id
            !== null;
    }

    public function hasReference(): bool
    {
        return filled($this->reference);
    }

    public function hasSourceKey(): bool
    {
        return filled($this->source_key);
    }

    /*
    |--------------------------------------------------------------------------
    | License Source Structure Validation
    |--------------------------------------------------------------------------
    |
    | Each license source must have the appropriate
    | supporting references.
    |
    */

    public function hasValidSourceReferences(): bool
    {
        return match ($this->source_type) {
            self::SOURCE_PURCHASE =>
                $this->hasPurchaseReference()
                && !$this->hasSubscriptionReference()
                && !$this->hasSubscriptionPlanTemplateReference(),

            self::SOURCE_SUBSCRIPTION =>
                !$this->hasPurchaseReference()
                && $this->hasSubscriptionReference()
                && $this->hasSubscriptionPlanTemplateReference(),

            self::SOURCE_LEGACY,
            self::SOURCE_FREE,
            self::SOURCE_ADMINISTRATOR =>
                !$this->hasPurchaseReference()
                && !$this->hasSubscriptionReference()
                && !$this->hasSubscriptionPlanTemplateReference(),

            default => false,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Relationship Consistency
    |--------------------------------------------------------------------------
    |
    | A purchase-based license must belong to the same
    | business, template and payment environment.
    |
    */

    public function hasConsistentPurchase(): bool
    {
        if (!$this->isPurchased()) {
            return !$this->hasPurchaseReference();
        }

        if (!$this->hasPurchaseReference()) {
            return false;
        }

        return $this->purchase()
            ->where('store_id', $this->store_id)
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->where(
                'livemode',
                $this->livemode
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Relationship Consistency
    |--------------------------------------------------------------------------
    |
    | Subscription status, renewal periods and payment
    | environment must be checked by the entitlement service.
    |
    */

    public function hasConsistentSubscription(): bool
    {
        if (!$this->isSubscriptionBased()) {
            return !$this->hasSubscriptionReference()
                && !$this->hasSubscriptionPlanTemplateReference();
        }

        if (
            !$this->hasSubscriptionReference()
            || !$this->hasSubscriptionPlanTemplateReference()
        ) {
            return false;
        }

        $subscription = $this->subscription()
            ->where('store_id', $this->store_id)
            ->first();

        if ($subscription === null) {
            return false;
        }

        return $this->subscriptionPlanTemplate()
            ->where(
                'subscription_plan_id',
                $subscription->subscription_plan_id
            )
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | License Relationship Consistency
    |--------------------------------------------------------------------------
    */

    public function hasConsistentSource(): bool
    {
        return $this->hasValidSource()
            && $this->hasValidSourceReferences()
            && $this->hasConsistentPurchase()
            && $this->hasConsistentSubscription();
    }

    /*
    |--------------------------------------------------------------------------
    | Local License Eligibility
    |--------------------------------------------------------------------------
    |
    | This method must never be used as the sole
    | authorisation check for template access.
    |
    | The entitlement service must verify the original
    | source and authenticated business ownership.
    |
    */

    public function meetsLocalUsageRequirements(
        int $storeId,
        int $templateId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->exists
            && $this->belongsToStore($storeId)
            && $this->belongsToTemplate($templateId)
            && $this->matchesMode($livemode)
            && $this->hasReference()
            && $this->hasSourceKey()
            && $this->isEffective($at)
            && $this->hasConsistentSource();
    }

    /*
    |--------------------------------------------------------------------------
    | New Website Assignment Eligibility
    |--------------------------------------------------------------------------
    */

    public function meetsLocalAssignmentRequirements(
        int $storeId,
        int $templateId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$this->meetsLocalUsageRequirements(
                $storeId,
                $templateId,
                $livemode,
                $at
            )
        ) {
            return false;
        }

        return $this->template()
            ->where('is_active', true)
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereNull('archived_at')
            ->whereHas(
                'versions',
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->where('is_current', true)
                        ->where('status', 'published')
                        ->whereNotNull('published_at')
                        ->where(
                            'published_at',
                            '<=',
                            $at
                        )
                        ->whereNull('deprecated_at')
                        ->whereIn(
                            'renderer_key',
                            WebsiteTemplateVersion::RENDERERS
                        );
                }
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Website Version Upgrade Eligibility
    |--------------------------------------------------------------------------
    |
    | Existing version entitlements and purchased version
    | restrictions must also be checked by the service.
    |
    */

    public function meetsLocalUpgradeRequirements(
        WebsiteTemplateVersion $version,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $version->exists
            && $this->includesUpdates()
            && $this->meetsLocalUsageRequirements(
                (int) $this->store_id,
                (int) $version->website_template_id,
                $livemode,
                $at
            )
            && $version->isCurrent()
            && $version->status
                === WebsiteTemplateVersion::STATUS_PUBLISHED
            && $version->published_at !== null
            && $version->published_at->lte($at)
            && $version->deprecated_at === null
            && $version->hasSupportedRenderer()
            && $this->template()
                ->where('is_active', true)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $at)
                ->whereNull('archived_at')
                ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | License Status Description
    |--------------------------------------------------------------------------
    */

    public function getEffectiveStatus(
        ?CarbonInterface $at = null
    ): string {
        $at ??= now();

        if ($this->isRevoked()) {
            return self::STATUS_REVOKED;
        }

        if (
            !$this->hasValidSource()
            || !$this->hasValidStatus()
            || !$this->hasValidPeriod()
        ) {
            return 'invalid';
        }

        if ($this->isExpired($at)) {
            return self::STATUS_EXPIRED;
        }

        if ($this->isSuspended()) {
            return self::STATUS_SUSPENDED;
        }

        if (
            $this->isPending()
            || !$this->hasBeenGranted($at)
        ) {
            return self::STATUS_PENDING;
        }

        if ($this->isScheduled($at)) {
            return 'scheduled';
        }

        if ($this->isEffective($at)) {
            return self::STATUS_ACTIVE;
        }

        return 'unavailable';
    }

    /*
    |--------------------------------------------------------------------------
    | License Source Description
    |--------------------------------------------------------------------------
    */

    public function getSourceLabel(): string
    {
        return match ($this->source_type) {
            self::SOURCE_LEGACY =>
                'Existing website entitlement',

            self::SOURCE_FREE =>
                'Free website template',

            self::SOURCE_PURCHASE =>
                'Purchased website template',

            self::SOURCE_SUBSCRIPTION =>
                'Included in subscription',

            self::SOURCE_ADMINISTRATOR =>
                'Administrator-granted license',

            default =>
                'Unknown license source',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | License Metadata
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
    | License Snapshot
    |--------------------------------------------------------------------------
    */

    public function getLicenseSnapshot(
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        return [
            'website_template_license_id' =>
                $this->id,

            'store_id' =>
                $this->store_id,

            'website_template_id' =>
                $this->website_template_id,

            'website_template_purchase_id' =>
                $this->website_template_purchase_id,

            'store_subscription_id' =>
                $this->store_subscription_id,

            'subscription_plan_template_id' =>
                $this->subscription_plan_template_id,

            'reference' =>
                $this->reference,

            'source_type' =>
                $this->source_type,

            'status' =>
                $this->status,

            'effective_status' =>
                $this->getEffectiveStatus($at),

            'livemode' =>
                $this->livemode,

            'includes_updates' =>
                $this->includesUpdates(),

            'is_permanent' =>
                $this->isPermanent(),

            'granted_at' =>
                $this->granted_at?->toIso8601String(),

            'starts_at' =>
                $this->starts_at?->toIso8601String(),

            'expires_at' =>
                $this->expires_at?->toIso8601String(),

            'suspended_at' =>
                $this->suspended_at?->toIso8601String(),

            'revoked_at' =>
                $this->revoked_at?->toIso8601String(),

            'captured_at' =>
                $at->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | License Lifecycle Eligibility
    |--------------------------------------------------------------------------
    |
    | These helpers do not perform status changes.
    | All changes must be authorised, transactional and
    | recorded through the entitlement service.
    |
    */

    public function meetsLocalActivationRequirements(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->exists
            && $this->isPending()
            && !$this->isRevoked()
            && !$this->isSuspended()
            && !$this->isExpired($at)
            && $this->hasValidPeriod()
            && $this->hasReference()
            && $this->hasSourceKey()
            && $this->hasConsistentSource();
    }

    public function meetsLocalSuspensionRequirements(): bool
    {
        return $this->exists
            && $this->isActive()
            && !$this->isSuspended()
            && !$this->isRevoked()
            && !$this->isExpired();
    }

    public function meetsLocalReactivationRequirements(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->exists
            && $this->status === self::STATUS_SUSPENDED
            && !$this->isRevoked()
            && !$this->isExpired($at)
            && $this->hasValidPeriod()
            && $this->hasBeenGranted($at)
            && $this->hasConsistentSource();
    }

    public function meetsLocalRevocationRequirements(): bool
    {
        return $this->exists
            && $this->hasValidStatus()
            && !$this->isRevoked();
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Website Protection
    |--------------------------------------------------------------------------
    */

    public function hasAssignments(): bool
    {
        return $this->assignments()->exists();
    }

    public function hasDraftWebsites(): bool
    {
        return $this->draftAssignments()->exists();
    }

    public function hasPublishedWebsites(): bool
    {
        return $this->publishedAssignments()->exists();
    }

    public function isInUse(): bool
    {
        return $this->hasAssignments();
    }

    /*
    |--------------------------------------------------------------------------
    | Historical License Protection
    |--------------------------------------------------------------------------
    |
    | License records must be retained for entitlement
    | history, financial auditing and website protection.
    |
    | The application service must enforce this restriction.
    |
    */

    public function canBeDeleted(): bool
    {
        return false;
    }
}