<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlanTemplate extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'subscription_plan_templates';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'subscription_plan_id',
        'website_template_id',
        'is_included',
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
        'is_included' => true,
        'is_active' => false,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'subscription_plan_id' => 'integer',
        'website_template_id' => 'integer',

        'is_included' => 'boolean',
        'is_active' => 'boolean',

        'starts_at' => 'datetime',
        'ends_at' => 'datetime',

        'created_by' => 'integer',
        'updated_by' => 'integer',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Relationship
    |--------------------------------------------------------------------------
    */

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionPlan::class,
            'subscription_plan_id'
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
    | Template License Relationships
    |--------------------------------------------------------------------------
    */

    public function licenses(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplateLicense::class,
            'subscription_plan_template_id'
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

    public function scopeIncluded(
        Builder $query
    ): Builder {
        return $query->where('is_included', true);
    }

    public function scopeExcluded(
        Builder $query
    ): Builder {
        return $query->where('is_included', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Filtering
    |--------------------------------------------------------------------------
    */

    public function scopeForPlan(
        Builder $query,
        int $subscriptionPlanId
    ): Builder {
        return $query->where(
            'subscription_plan_id',
            $subscriptionPlanId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Filtering
    |--------------------------------------------------------------------------
    */

    public function scopeForTemplate(
        Builder $query,
        int $websiteTemplateId
    ): Builder {
        return $query->where(
            'website_template_id',
            $websiteTemplateId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Inclusion Period
    |--------------------------------------------------------------------------
    |
    | Start dates are inclusive.
    | End dates are exclusive.
    |
    | A null start date means there is no scheduled start.
    | A null end date means there is no scheduled expiry.
    |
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
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>',
                            $at
                        );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Scheduled Template Inclusion
    |--------------------------------------------------------------------------
    */

    public function scopeScheduled(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->active()
            ->included()
            ->whereNotNull('starts_at')
            ->where('starts_at', '>', $at);
    }

    /*
    |--------------------------------------------------------------------------
    | Expired Template Inclusion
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
    | Available Subscription Templates
    |--------------------------------------------------------------------------
    |
    | These scopes determine whether a template is currently
    | available as part of a subscription package.
    |
    | They do not independently grant access to a business.
    |
    */

    public function scopeAvailable(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->effective($at)
            ->included()
            ->whereHas(
                'subscriptionPlan',
                function (Builder $builder) {
                    $builder->where(
                        'is_active',
                        true
                    );
                }
            )
            ->whereHas(
                'template',
                function (Builder $builder) use ($at) {
                    $builder
                        ->where('is_active', true)
                        ->where('status', 'published')
                        ->whereNotNull('published_at')
                        ->where(
                            'published_at',
                            '<=',
                            $at
                        )
                        ->whereNull('archived_at')
                        ->whereHas(
                            'versions',
                            function (
                                Builder $versionQuery
                            ) use ($at) {
                                $versionQuery
                                    ->where(
                                        'is_current',
                                        true
                                    )
                                    ->where(
                                        'status',
                                        'published'
                                    )
                                    ->whereNotNull(
                                        'published_at'
                                    )
                                    ->where(
                                        'published_at',
                                        '<=',
                                        $at
                                    )
                                    ->whereNull(
                                        'deprecated_at'
                                    )
                                    ->whereIn(
                                        'renderer_key',
                                        WebsiteTemplateVersion::RENDERERS
                                    );
                            }
                        );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Inclusion Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isInactive(): bool
    {
        return !$this->isActive();
    }

    public function isIncluded(): bool
    {
        return (bool) $this->is_included;
    }

    public function isExcluded(): bool
    {
        return !$this->isIncluded();
    }

    /*
    |--------------------------------------------------------------------------
    | Inclusion Period Helpers
    |--------------------------------------------------------------------------
    */

    public function isScheduled(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->isActive()
            && $this->isIncluded()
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

    public function hasValidPeriod(): bool
    {
        if (
            $this->starts_at === null
            || $this->ends_at === null
        ) {
            return true;
        }

        return $this->ends_at->gt(
            $this->starts_at
        );
    }

    public function isEffective(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$this->isActive()
            || !$this->hasValidPeriod()
        ) {
            return false;
        }

        if (
            $this->starts_at !== null
            && $this->starts_at->gt($at)
        ) {
            return false;
        }

        if ($this->isExpired($at)) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Availability
    |--------------------------------------------------------------------------
    */

    public function hasActiveSubscriptionPlan(): bool
    {
        return $this->subscriptionPlan()
            ->where('is_active', true)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Availability
    |--------------------------------------------------------------------------
    */

    public function hasAvailableTemplate(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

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
    | Template Entitlement Availability
    |--------------------------------------------------------------------------
    |
    | This checks the subscription plan configuration.
    |
    | The entitlement service must separately verify:
    |
    | - The authenticated business owner.
    | - The business subscription.
    | - The subscription status.
    | - The subscription billing period.
    | - The payment environment.
    | - Existing template licenses.
    | - Business and template compatibility.
    |
    */

    public function isAvailable(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->isEffective($at)
            && $this->isIncluded()
            && $this->hasActiveSubscriptionPlan()
            && $this->hasAvailableTemplate($at);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Type Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsBusinessType(
        string $businessType
    ): bool {
        $template = $this->template;

        if ($template === null) {
            return false;
        }

        return $template->supportsBusinessType(
            $businessType
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Module Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsModule(
        string $module
    ): bool {
        $template = $this->template;

        if ($template === null) {
            return false;
        }

        return $template->supportsModule(
            $module
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Inclusion Status Description
    |--------------------------------------------------------------------------
    */

    public function getInclusionStatus(
        ?CarbonInterface $at = null
    ): string {
        $at ??= now();

        if (!$this->hasValidPeriod()) {
            return 'invalid_period';
        }

        if (!$this->isActive()) {
            return 'inactive';
        }

        if (!$this->isIncluded()) {
            return 'excluded';
        }

        if ($this->isExpired($at)) {
            return 'expired';
        }

        if ($this->isScheduled($at)) {
            return 'scheduled';
        }

        if (!$this->hasActiveSubscriptionPlan()) {
            return 'plan_unavailable';
        }

        if (!$this->hasAvailableTemplate($at)) {
            return 'template_unavailable';
        }

        return 'available';
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Entitlement Snapshot
    |--------------------------------------------------------------------------
    |
    | Provides configuration information that the entitlement
    | service may record when issuing a subscription-based
    | website template license.
    |
    */

    public function getEntitlementSnapshot(
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        if (!$this->isAvailable($at)) {
            throw new \LogicException(
                'The subscription template entitlement is unavailable.'
            );
        }

        return [
            'subscription_plan_template_id' =>
                $this->id,

            'subscription_plan_id' =>
                $this->subscription_plan_id,

            'website_template_id' =>
                $this->website_template_id,

            'source_type' => 'subscription',

            'is_included' =>
                $this->isIncluded(),

            'is_active' =>
                $this->isActive(),

            'starts_at' =>
                $this->starts_at?->toIso8601String(),

            'ends_at' =>
                $this->ends_at?->toIso8601String(),

            'captured_at' =>
                $at->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Historical License Protection
    |--------------------------------------------------------------------------
    |
    | Removing a template from a subscription package must
    | not automatically delete previously issued licenses.
    |
    | Existing license eligibility and expiry must be managed
    | through the dedicated entitlement service.
    |
    */

    public function hasLicenses(): bool
    {
        return $this->licenses()->exists();
    }

    public function isInUse(): bool
    {
        return $this->hasLicenses();
    }

    public function canBeDeleted(): bool
    {
        return !$this->isActive()
            && !$this->isInUse();
    }
}