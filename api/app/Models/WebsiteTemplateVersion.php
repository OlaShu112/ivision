<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteTemplateVersion extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_template_versions';

    /*
    |--------------------------------------------------------------------------
    | Version Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DEPRECATED = 'deprecated';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_DEPRECATED,
    ];

    /*
    |--------------------------------------------------------------------------
    | Supported Renderer Keys
    |--------------------------------------------------------------------------
    */

    public const RENDERER_CLASSIC = 'classic';

    public const RENDERER_LUXE = 'luxe';

    public const RENDERER_CORPORATE = 'corporate';

    public const RENDERER_SERVICES = 'services';

    public const RENDERER_STUDIO = 'studio';
   
    public const RENDERER_PORTFOLIO = 'portfolio';

    public const RENDERERS = [
        self::RENDERER_CLASSIC,
        self::RENDERER_LUXE,
        self::RENDERER_CORPORATE,
        self::RENDERER_SERVICES,
        self::RENDERER_STUDIO,
	self::RENDERER_PORTFOLIO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'website_template_id',
        'version',
        'renderer_key',
        'name',
        'description',
        'release_notes',
        'default_settings',
        'layout_configuration',
        'supported_sections',
        'supported_modules',
        'compatibility',
        'preview_image',
        'status',
        'is_current',
        'created_by',
        'published_by',
        'published_at',
        'deprecated_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'is_current' => false,
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'website_template_id' => 'integer',

        'default_settings' => 'array',
        'layout_configuration' => 'array',
        'supported_sections' => 'array',
        'supported_modules' => 'array',
        'compatibility' => 'array',

        'is_current' => 'boolean',

        'created_by' => 'integer',
        'published_by' => 'integer',

        'published_at' => 'datetime',
        'deprecated_at' => 'datetime',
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

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'published_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Relationships
    |--------------------------------------------------------------------------
    */

    public function purchases(): HasMany
    {
        return $this->hasMany(
            WebsiteTemplatePurchase::class,
            'website_template_version_id'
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
            'website_template_version_id'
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

    public function scopeForTemplate(
        Builder $query,
        int $templateId
    ): Builder {
        return $query->where(
            'website_template_id',
            $templateId
        );
    }

    public function scopeDraft(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_DRAFT
        );
    }

    public function scopePublished(
        Builder $query
    ): Builder {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNull('deprecated_at');
    }

    public function scopeDeprecated(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_DEPRECATED
        );
    }

    public function scopeCurrent(
        Builder $query
    ): Builder {
        return $query->where('is_current', true);
    }

    public function scopeForRenderer(
        Builder $query,
        string $rendererKey
    ): Builder {
        return $query->where(
            'renderer_key',
            $rendererKey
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

    public function scopeForSection(
        Builder $query,
        string $section
    ): Builder {
        return $query->where(
            function (Builder $builder) use ($section) {
                $builder
                    ->whereJsonContains(
                        'supported_sections',
                        $section
                    )
                    ->orWhereJsonContains(
                        'supported_sections',
                        'all'
                    );
            }
        );
    }

    public function scopeAvailable(
        Builder $query
    ): Builder {
        return $query
            ->published()
            ->whereIn('renderer_key', self::RENDERERS);
    }

    public function scopeLatestPublished(
        Builder $query
    ): Builder {
        return $query
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Version Status Helpers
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
            && $this->deprecated_at === null;
    }

    public function isDeprecated(): bool
    {
        return $this->status === self::STATUS_DEPRECATED
            || $this->deprecated_at !== null;
    }

    public function isCurrent(): bool
    {
        return (bool) $this->is_current;
    }

    /*
    |--------------------------------------------------------------------------
    | Renderer Helpers
    |--------------------------------------------------------------------------
    */

    public function hasSupportedRenderer(): bool
    {
        return in_array(
            $this->renderer_key,
            self::RENDERERS,
            true
        );
    }

    public function isClassic(): bool
    {
        return $this->renderer_key === self::RENDERER_CLASSIC;
    }

    public function isLuxe(): bool
    {
        return $this->renderer_key === self::RENDERER_LUXE;
    }

    public function isCorporate(): bool
    {
        return $this->renderer_key === self::RENDERER_CORPORATE;
    }

    public function isServices(): bool
    {
        return $this->renderer_key === self::RENDERER_SERVICES;
    }

    public function isStudio(): bool
    {
        return $this->renderer_key === self::RENDERER_STUDIO;
    }
    public function isPortfolio(): bool
    {
    return $this->renderer_key === self::RENDERER_PORTFOLIO;
    }

    /*
    |--------------------------------------------------------------------------
    | Version Availability
    |--------------------------------------------------------------------------
    */

    public function isAvailable(): bool
    {
        return $this->isPublished()
            && !$this->isDeprecated()
            && $this->hasSupportedRenderer();
    }

    public function isAvailableForNewAssignments(): bool
    {
        $template = $this->template;

        return $this->isAvailable()
            && $this->isCurrent()
            && $template !== null
            && $template->isActive()
            && $template->isPublished()
            && !$template->isArchived();
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Website Rendering
    |--------------------------------------------------------------------------
    |
    | Deprecated versions may continue serving existing published
    | websites. Deprecation must not automatically break a business
    | website or remove its existing design.
    |
    | Licence validation and tenant authorisation are handled
    | separately by the application service layer.
    |
    */

    public function canRenderExistingWebsite(): bool
    {
        return in_array(
            $this->status,
            [
                self::STATUS_PUBLISHED,
                self::STATUS_DEPRECATED,
            ],
            true
        )
            && $this->published_at !== null
            && $this->published_at->lte(now())
            && $this->hasSupportedRenderer();
    }

    /*
    |--------------------------------------------------------------------------
    | Supported Website Sections
    |--------------------------------------------------------------------------
    */

    public function supportsSection(
        string $section
    ): bool {
        $sections = $this->supported_sections ?? [];

        return in_array('all', $sections, true)
            || in_array($section, $sections, true);
    }

    public function getSupportedSections(): array
    {
        return $this->supported_sections ?? [];
    }

    /*
    |--------------------------------------------------------------------------
    | Supported Business Modules
    |--------------------------------------------------------------------------
    */

    public function supportsModule(
        string $module
    ): bool {
        $modules = $this->supported_modules ?? [];

        return in_array('all', $modules, true)
            || in_array($module, $modules, true);
    }

    public function getSupportedModules(): array
    {
        return $this->supported_modules ?? [];
    }

    /*
    |--------------------------------------------------------------------------
    | Default Website Settings
    |--------------------------------------------------------------------------
    */

    public function getDefaultSettings(): array
    {
        return $this->default_settings ?? [];
    }

    public function getDefaultSetting(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getDefaultSettings(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Layout Configuration
    |--------------------------------------------------------------------------
    */

    public function getLayoutConfiguration(): array
    {
        return $this->layout_configuration ?? [];
    }

    public function getLayoutSetting(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getLayoutConfiguration(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Compatibility Configuration
    |--------------------------------------------------------------------------
    */

    public function getCompatibility(): array
    {
        return $this->compatibility ?? [];
    }

    public function getCompatibilitySetting(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getCompatibility(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Version Comparison
    |--------------------------------------------------------------------------
    */

    public function isNewerThan(
        WebsiteTemplateVersion $otherVersion
    ): bool {
        if (
            $this->website_template_id
            !== $otherVersion->website_template_id
        ) {
            return false;
        }

        return version_compare(
            $this->version,
            $otherVersion->version,
            '>'
        );
    }

    public function isOlderThan(
        WebsiteTemplateVersion $otherVersion
    ): bool {
        if (
            $this->website_template_id
            !== $otherVersion->website_template_id
        ) {
            return false;
        }

        return version_compare(
            $this->version,
            $otherVersion->version,
            '<'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Usage Protection
    |--------------------------------------------------------------------------
    */

    public function hasPurchases(): bool
    {
        return $this->purchases()->exists();
    }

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
        return $this->hasPurchases()
            || $this->hasAssignments();
    }

    public function canBeDeleted(): bool
    {
        return $this->isDraft()
            && !$this->isCurrent()
            && !$this->isInUse();
    }
}