<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WebsiteTemplate extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_templates';

    /*
    |--------------------------------------------------------------------------
    | Template Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_ARCHIVED,
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'name',
        'slug',
        'category',
        'short_description',
        'description',
        'preview_image',
        'thumbnail_image',
        'demo_url',
        'features',
        'supported_modules',
        'supported_business_types',
        'status',
        'is_active',
        'is_featured',
        'is_default',
        'is_public',
        'sort_order',
        'created_by',
        'updated_by',
        'published_at',
        'archived_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'is_active' => false,
        'is_featured' => false,
        'is_default' => false,
        'is_public' => false,
        'sort_order' => 0,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'features' => 'array',
        'supported_modules' => 'array',
        'supported_business_types' => 'array',

        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_default' => 'boolean',
        'is_public' => 'boolean',

        'sort_order' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',

        'published_at' => 'datetime',
        'archived_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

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
    | Template Version Relationships
    |--------------------------------------------------------------------------
    */

    public function versions(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplateVersion::class,
            'website_template_id'
        );
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(
            WebsiteTemplateVersion::class,
            'website_template_id'
        )
            ->where('is_current', true)
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Template Pricing Relationships
    |--------------------------------------------------------------------------
    */

    public function prices(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplatePrice::class,
            'website_template_id'
        );
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplatePriceHistory::class,
            'website_template_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Relationships
    |--------------------------------------------------------------------------
    */

    public function subscriptionPlanTemplates(): HasMany
    {
        return $this->hasMany(
            SubscriptionPlanTemplate::class,
            'website_template_id'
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
            'website_template_id'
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
            'website_template_id'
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
            'website_template_id'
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
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_DRAFT
        );
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_ARCHIVED
        );
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopePubliclyVisible(
        Builder $query
    ): Builder {
        return $query->where('is_public', true);
    }

    public function scopeDefaultTemplate(
        Builder $query
    ): Builder {
        return $query->where('is_default', true);
    }

    public function scopeCategory(
        Builder $query,
        string $category
    ): Builder {
        return $query->where('category', $category);
    }

    public function scopeForBusinessType(
        Builder $query,
        string $businessType
    ): Builder {
        return $query->where(
            function (Builder $builder) use ($businessType) {
                $builder
                    ->whereNull('supported_business_types')
                    ->orWhereJsonContains(
                        'supported_business_types',
                        $businessType
                    )
                    ->orWhereJsonContains(
                        'supported_business_types',
                        'all'
                    );
            }
        );
    }

    public function scopeForModule(
        Builder $query,
        string $module
    ): Builder {
        return $query->where(
            function (Builder $builder) use ($module) {
                $builder
                    ->whereJsonContains(
                        'supported_modules',
                        $module
                    )
                    ->orWhereJsonContains(
                        'supported_modules',
                        'all'
                    );
            }
        );
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Public Template Catalogue
    |--------------------------------------------------------------------------
    */

    public function scopeCatalogue(Builder $query): Builder
    {
        return $query
            ->active()
            ->published()
            ->publiclyVisible()
            ->whereHas('currentVersion')
            ->ordered();
    }

    /*
    |--------------------------------------------------------------------------
    | Template Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->lte(now())
            && $this->archived_at === null;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED
            || $this->archived_at !== null;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isFeatured(): bool
    {
        return (bool) $this->is_featured;
    }

    public function isDefault(): bool
    {
        return (bool) $this->is_default;
    }

    public function isPublic(): bool
    {
        return (bool) $this->is_public;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Availability
    |--------------------------------------------------------------------------
    */

    public function isAvailable(): bool
    {
        return $this->isActive()
            && $this->isPublished()
            && !$this->isArchived()
            && $this->currentVersion()->exists();
    }

    public function isCatalogueVisible(): bool
    {
        return $this->isAvailable()
            && $this->isPublic();
    }

    /*
    |--------------------------------------------------------------------------
    | Business Type Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsBusinessType(
        string $businessType
    ): bool {
        $supportedTypes = $this->supported_business_types;

        if ($supportedTypes === null) {
            return true;
        }

        return in_array('all', $supportedTypes, true)
            || in_array(
                $businessType,
                $supportedTypes,
                true
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Module Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsModule(string $module): bool
    {
        $supportedModules = $this->supported_modules ?? [];

        return in_array('all', $supportedModules, true)
            || in_array(
                $module,
                $supportedModules,
                true
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Feature Helpers
    |--------------------------------------------------------------------------
    */

    public function hasFeature(string $feature): bool
    {
        return in_array(
            $feature,
            $this->features ?? [],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Website Usage
    |--------------------------------------------------------------------------
    */

    public function hasPublishedWebsites(): bool
    {
        return $this->publishedAssignments()->exists();
    }

    public function hasPurchases(): bool
    {
        return $this->purchases()->exists();
    }

    public function hasLicenses(): bool
    {
        return $this->licenses()->exists();
    }

    public function hasAssignments(): bool
    {
        return $this->assignments()->exists();
    }
}