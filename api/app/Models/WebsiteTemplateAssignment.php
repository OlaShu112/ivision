<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteTemplateAssignment extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    */

    protected $table = 'website_template_assignments';

    /*
    |--------------------------------------------------------------------------
    | Website Environments
    |--------------------------------------------------------------------------
    */

    public const ENVIRONMENT_DRAFT = 'draft';

    public const ENVIRONMENT_PUBLISHED = 'published';

    public const ENVIRONMENTS = [
        self::ENVIRONMENT_DRAFT,
        self::ENVIRONMENT_PUBLISHED,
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
        'website_template_license_id',

        'environment',
        'configuration',

        'assigned_by',
        'published_by',

        'assigned_at',
        'published_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default Attributes
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'environment' => self::ENVIRONMENT_DRAFT,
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
        'website_template_license_id' => 'integer',

        'configuration' => 'array',

        'assigned_by' => 'integer',
        'published_by' => 'integer',

        'assigned_at' => 'datetime',
        'published_at' => 'datetime',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Internal Attributes
    |--------------------------------------------------------------------------
    |
    | Public website responses must use dedicated API
    | resources that expose only approved configuration.
    |
    */

    protected $hidden = [
        'configuration',
        'assigned_by',
        'published_by',
        'website_template_license_id',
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
    | Website Template License Relationship
    |--------------------------------------------------------------------------
    */

    public function license(): BelongsTo
    {
        return $this->belongsTo(
            WebsiteTemplateLicense::class,
            'website_template_license_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Assigning User Relationship
    |--------------------------------------------------------------------------
    */

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Publishing User Relationship
    |--------------------------------------------------------------------------
    */

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'published_by'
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

    public function scopeForLicense(
        Builder $query,
        int $licenseId
    ): Builder {
        return $query->where(
            'website_template_license_id',
            $licenseId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Environment Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForEnvironment(
        Builder $query,
        string $environment
    ): Builder {
        return $query->where(
            'environment',
            $environment
        );
    }

    public function scopeDraft(
        Builder $query
    ): Builder {
        return $query->forEnvironment(
            self::ENVIRONMENT_DRAFT
        );
    }

    public function scopePublished(
        Builder $query
    ): Builder {
        return $query->forEnvironment(
            self::ENVIRONMENT_PUBLISHED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Date Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeAssigned(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->whereNotNull('assigned_at')
            ->where('assigned_at', '<=', $at);
    }

    public function scopeCurrentlyPublished(
        Builder $query,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->published()
            ->assigned($at)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereColumn(
                'published_at',
                '>=',
                'assigned_at'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Environment Query Scope
    |--------------------------------------------------------------------------
    |
    | Assignment payment mode is inherited from the
    | associated website template license.
    |
    */

    public function scopeForMode(
        Builder $query,
        bool $livemode
    ): Builder {
        return $query->whereHas(
            'license',
            function (
                Builder $licenseQuery
            ) use ($livemode) {
                $licenseQuery->where(
                    'livemode',
                    $livemode
                );
            }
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
    | Locally Effective License Query Scope
    |--------------------------------------------------------------------------
    |
    | This checks local license dates and status only.
    | It does not independently authorise website access.
    |
    */

    public function scopeWithEffectiveLicense(
        Builder $query,
        bool $livemode,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return $query->whereHas(
            'license',
            function (
                Builder $licenseQuery
            ) use ($livemode, $at) {
                $licenseQuery
                    ->forMode($livemode)
                    ->effective($at)
                    ->whereColumn(
                        'website_template_licenses.store_id',
                        'website_template_assignments.store_id'
                    )
                    ->whereColumn(
                        'website_template_licenses.website_template_id',
                        'website_template_assignments.website_template_id'
                    );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Ordering
    |--------------------------------------------------------------------------
    */

    public function scopeLatestAssigned(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('assigned_at')
            ->orderByDesc('id');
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
    | Website Environment Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->environment
            === self::ENVIRONMENT_DRAFT;
    }

    public function isPublished(): bool
    {
        return $this->environment
            === self::ENVIRONMENT_PUBLISHED;
    }

    public function hasValidEnvironment(): bool
    {
        return in_array(
            $this->environment,
            self::ENVIRONMENTS,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Date Helpers
    |--------------------------------------------------------------------------
    */

    public function hasBeenAssigned(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->assigned_at !== null
            && $this->assigned_at->lte($at);
    }

    public function hasBeenPublished(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->isPublished()
            && $this->published_at !== null
            && $this->published_at->lte($at)
            && $this->hasBeenAssigned($at)
            && $this->published_at->gte(
                $this->assigned_at
            );
    }

    public function hasValidPublicationDates(): bool
    {
        if (!$this->hasValidEnvironment()) {
            return false;
        }

        if ($this->assigned_at === null) {
            return false;
        }

        if ($this->isDraft()) {
            return $this->published_at === null
                && $this->published_by === null;
        }

        return $this->published_at !== null
            && $this->published_at->gte(
                $this->assigned_at
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Ownership Helpers
    |--------------------------------------------------------------------------
    |
    | These checks do not replace authenticated user
    | authorisation or tenant isolation.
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

    public function belongsToVersion(
        int $versionId
    ): bool {
        return $this->website_template_version_id
            === $versionId;
    }

    public function belongsToLicense(
        int $licenseId
    ): bool {
        return $this->website_template_license_id
            === $licenseId;
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Reference Validation
    |--------------------------------------------------------------------------
    */

    public function hasRequiredReferences(): bool
    {
        return $this->store_id !== null
            && $this->store_id > 0

            && $this->website_template_id !== null
            && $this->website_template_id > 0

            && $this->website_template_version_id !== null
            && $this->website_template_version_id > 0

            && $this->website_template_license_id !== null
            && $this->website_template_license_id > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Version Consistency
    |--------------------------------------------------------------------------
    |
    | The selected version must belong to the selected
    | website template.
    |
    */

    public function hasConsistentTemplateVersion(): bool
    {
        if (!$this->hasRequiredReferences()) {
            return false;
        }

        return $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Template License Consistency
    |--------------------------------------------------------------------------
    |
    | The license must belong to the same business
    | and the same website template.
    |
    */

    public function hasConsistentLicense(): bool
    {
        if (!$this->hasRequiredReferences()) {
            return false;
        }

        return $this->license()
            ->where(
                'store_id',
                $this->store_id
            )
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Complete Assignment Consistency
    |--------------------------------------------------------------------------
    */

    public function hasConsistentReferences(): bool
    {
        return $this->hasRequiredReferences()
            && $this->store()->exists()
            && $this->template()->exists()
            && $this->hasConsistentTemplateVersion()
            && $this->hasConsistentLicense();
    }

    /*
    |--------------------------------------------------------------------------
    | License Environment Helpers
    |--------------------------------------------------------------------------
    */

    public function matchesMode(
        bool $livemode
    ): bool {
        return $this->license()
            ->where('livemode', $livemode)
            ->where('store_id', $this->store_id)
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Local License Eligibility
    |--------------------------------------------------------------------------
    |
    | Source-specific payment and subscription validation
    | must be performed by the entitlement service.
    |
    */

    public function hasLocallyEffectiveLicense(
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (!$this->hasRequiredReferences()) {
            return false;
        }

        $license = $this->license()->first();

        if ($license === null) {
            return false;
        }

        return $license->meetsLocalUsageRequirements(
            $this->store_id,
            $this->website_template_id,
            $livemode,
            $at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Availability
    |--------------------------------------------------------------------------
    */

    public function hasAvailableTemplate(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->template()
            ->where('is_active', true)
            ->where(
                'status',
                WebsiteTemplate::STATUS_PUBLISHED
            )
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereNull('archived_at')
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Selected Version Availability
    |--------------------------------------------------------------------------
    |
    | Used for new draft assignments and publication.
    |
    */

    public function hasAvailableVersion(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->where(
                'status',
                WebsiteTemplateVersion::STATUS_PUBLISHED
            )
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereNull('deprecated_at')
            ->whereIn(
                'renderer_key',
                WebsiteTemplateVersion::RENDERERS
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Current Version Helpers
    |--------------------------------------------------------------------------
    */

    public function usesCurrentVersion(): bool
    {
        return $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->where('is_current', true)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Website Rendering
    |--------------------------------------------------------------------------
    |
    | Existing published websites may continue using an
    | older or deprecated version.
    |
    | Template deprecation alone must not automatically
    | remove a business website.
    |
    */

    public function hasRenderableVersion(
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->whereIn(
                'status',
                [
                    WebsiteTemplateVersion::STATUS_PUBLISHED,
                    WebsiteTemplateVersion::STATUS_DEPRECATED,
                ]
            )
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereIn(
                'renderer_key',
                WebsiteTemplateVersion::RENDERERS
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Renderer Information
    |--------------------------------------------------------------------------
    */

    public function getRendererKey(): ?string
    {
        $version = $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->first();

        if (
            $version === null
            || !$version->hasSupportedRenderer()
        ) {
            return null;
        }

        return $version->renderer_key;
    }

    public function hasSupportedRenderer(): bool
    {
        return $this->getRendererKey() !== null;
    }

    public function getVersionNumber(): ?string
    {
        return $this->templateVersion()
            ->where(
                'website_template_id',
                $this->website_template_id
            )
            ->value('version');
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

        return $template !== null
            && $template->supportsBusinessType(
                $businessType
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Supported Business Modules
    |--------------------------------------------------------------------------
    |
    | Both the master template and selected version
    | must support the requested module.
    |
    */

    public function supportsModule(
        string $module
    ): bool {
        $template = $this->template;
        $version = $this->templateVersion;

        return $template !== null
            && $version !== null
            && $version->website_template_id
                === $this->website_template_id
            && $template->supportsModule($module)
            && $version->supportsModule($module);
    }

    /*
    |--------------------------------------------------------------------------
    | Supported Website Sections
    |--------------------------------------------------------------------------
    */

    public function supportsSection(
        string $section
    ): bool {
        $version = $this->templateVersion;

        return $version !== null
            && $version->website_template_id
                === $this->website_template_id
            && $version->supportsSection($section);
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Configuration
    |--------------------------------------------------------------------------
    |
    | Stores template-specific configuration only.
    |
    | Existing store_themes settings, products, orders,
    | customers, pages and media remain independent.
    |
    */

    public function getConfiguration(): array
    {
        return $this->configuration ?? [];
    }

    public function hasConfiguration(): bool
    {
        return !empty(
            $this->getConfiguration()
        );
    }

    public function getConfigurationValue(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getConfiguration(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Version Default Settings
    |--------------------------------------------------------------------------
    */

    public function getVersionDefaultSettings(): array
    {
        $version = $this->templateVersion;

        if (
            $version === null
            || $version->website_template_id
                !== $this->website_template_id
        ) {
            return [];
        }

        return $version->getDefaultSettings();
    }

    /*
    |--------------------------------------------------------------------------
    | Template Layout Configuration
    |--------------------------------------------------------------------------
    */

    public function getVersionLayoutConfiguration(): array
    {
        $version = $this->templateVersion;

        if (
            $version === null
            || $version->website_template_id
                !== $this->website_template_id
        ) {
            return [];
        }

        return $version->getLayoutConfiguration();
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Merging
    |--------------------------------------------------------------------------
    |
    | Associative configuration objects are merged.
    | Sequential arrays are replaced rather than merged
    | by numeric position.
    |
    | This prevents removed navigation items or sections
    | from being unintentionally restored.
    |
    */

    protected function mergeConfiguration(
        array $defaults,
        array $overrides
    ): array {
        foreach ($overrides as $key => $value) {
            if (
                is_array($value)
                && isset($defaults[$key])
                && is_array($defaults[$key])
                && !array_is_list($value)
                && !array_is_list($defaults[$key])
            ) {
                $defaults[$key] =
                    $this->mergeConfiguration(
                        $defaults[$key],
                        $value
                    );

                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Template Configuration
    |--------------------------------------------------------------------------
    |
    | Returns template defaults with assignment-specific
    | overrides applied.
    |
    | This does not update or replace store_themes.
    | Configuration must be validated before rendering.
    |
    */

    public function getEffectiveConfiguration(): array
    {
        return $this->mergeConfiguration(
            $this->getVersionDefaultSettings(),
            $this->getConfiguration()
        );
    }

    public function getEffectiveConfigurationValue(
        string $key,
        mixed $default = null
    ): mixed {
        return data_get(
            $this->getEffectiveConfiguration(),
            $key,
            $default
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Local Draft Preview Eligibility
    |--------------------------------------------------------------------------
    |
    | The application service must additionally verify
    | authenticated ownership, source entitlement and
    | version-specific licensing.
    |
    */

    public function meetsLocalPreviewRequirements(
        int $storeId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->exists
            && $this->isDraft()
            && $this->belongsToStore($storeId)
            && $this->hasValidPublicationDates()
            && $this->hasBeenAssigned($at)
            && $this->hasConsistentReferences()
            && $this->hasAvailableTemplate($at)
            && $this->hasAvailableVersion($at)
            && $this->hasLocallyEffectiveLicense(
                $livemode,
                $at
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Local Publication Eligibility
    |--------------------------------------------------------------------------
    |
    | Publication must be performed transactionally
    | by the dedicated website assignment service.
    |
    | This method does not publish the website.
    |
    */

    public function meetsLocalPublicationRequirements(
        int $storeId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->meetsLocalPreviewRequirements(
            $storeId,
            $livemode,
            $at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Local Published Website Rendering Eligibility
    |--------------------------------------------------------------------------
    |
    | Archived templates and deprecated versions may
    | remain assigned to existing published websites.
    |
    | The entitlement service must determine whether
    | the underlying license remains authorised.
    |
    */

    public function meetsLocalRenderingRequirements(
        int $storeId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return $this->exists
            && $this->isPublished()
            && $this->belongsToStore($storeId)
            && $this->hasValidPublicationDates()
            && $this->hasBeenPublished($at)
            && $this->hasConsistentReferences()
            && $this->hasRenderableVersion($at)
            && $this->hasLocallyEffectiveLicense(
                $livemode,
                $at
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Comparison
    |--------------------------------------------------------------------------
    */

    public function usesSameTemplateAs(
        WebsiteTemplateAssignment $assignment
    ): bool {
        return $this->store_id !== null
            && $this->website_template_id !== null
            && $this->store_id === $assignment->store_id
            && $this->website_template_id
                === $assignment->website_template_id;
    }

    public function usesSameVersionAs(
        WebsiteTemplateAssignment $assignment
    ): bool {
        return $this->usesSameTemplateAs($assignment)
            && $this->website_template_version_id !== null
            && $this->website_template_version_id
                === $assignment->website_template_version_id;
    }

    public function usesSameLicenseAs(
        WebsiteTemplateAssignment $assignment
    ): bool {
        return $this->store_id !== null
            && $this->store_id === $assignment->store_id
            && $this->website_template_license_id !== null
            && $this->website_template_license_id
                === $assignment->website_template_license_id;
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Configuration Comparison
    |--------------------------------------------------------------------------
    */

    public function hasConfigurationChangesComparedTo(
        WebsiteTemplateAssignment $assignment
    ): bool {
        if (
            $this->store_id === null
            || $this->store_id !== $assignment->store_id
        ) {
            throw new \InvalidArgumentException(
                'Cannot compare assignments belonging to different businesses.'
            );
        }

        return $this->getConfiguration()
            !== $assignment->getConfiguration();
    }

    /*
    |--------------------------------------------------------------------------
    | Unpublished Template Changes
    |--------------------------------------------------------------------------
    */

    public function hasUnpublishedChanges(): bool
    {
        if (
            !$this->exists
            || !$this->isDraft()
            || $this->store_id === null
        ) {
            return false;
        }

        $publishedAssignment = self::query()
            ->forStore($this->store_id)
            ->published()
            ->first();

        if ($publishedAssignment === null) {
            return true;
        }

        return !$this->usesSameTemplateAs(
            $publishedAssignment
        )
            || !$this->usesSameVersionAs(
                $publishedAssignment
            )
            || !$this->usesSameLicenseAs(
                $publishedAssignment
            )
            || $this->hasConfigurationChangesComparedTo(
                $publishedAssignment
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Version Upgrade Availability
    |--------------------------------------------------------------------------
    |
    | This is a preliminary local check only.
    | The entitlement service must validate the target
    | version before an upgrade can be performed.
    |
    */

    public function hasAvailableUpgrade(
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$this->exists
            || !$this->hasConsistentReferences()
        ) {
            return false;
        }

        $license = $this->license()->first();
        $currentVersion = $this->templateVersion()->first();

        if (
            $license === null
            || $currentVersion === null
        ) {
            return false;
        }

        $targetVersion = WebsiteTemplateVersion::query()
            ->forTemplate($this->website_template_id)
            ->current()
            ->where(
                'status',
                WebsiteTemplateVersion::STATUS_PUBLISHED
            )
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereNull('deprecated_at')
            ->whereIn(
                'renderer_key',
                WebsiteTemplateVersion::RENDERERS
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        if ($targetVersion === null) {
            return false;
        }

        return $targetVersion->isNewerThan(
            $currentVersion
        )
            && $license->meetsLocalUpgradeRequirements(
                $targetVersion,
                $livemode,
                $at
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Snapshot
    |--------------------------------------------------------------------------
    |
    | Intended for internal audit records.
    | Do not expose this directly through public APIs.
    |
    */

    public function getAssignmentSnapshot(): array
    {
        return [
            'website_template_assignment_id' =>
                $this->id,

            'store_id' =>
                $this->store_id,

            'website_template_id' =>
                $this->website_template_id,

            'website_template_version_id' =>
                $this->website_template_version_id,

            'website_template_license_id' =>
                $this->website_template_license_id,

            'environment' =>
                $this->environment,

            'renderer_key' =>
                $this->getRendererKey(),

            'version' =>
                $this->getVersionNumber(),

            'configuration' =>
                $this->getConfiguration(),

            'assigned_by' =>
                $this->assigned_by,

            'published_by' =>
                $this->published_by,

            'assigned_at' =>
                $this->assigned_at?->toIso8601String(),

            'published_at' =>
                $this->published_at?->toIso8601String(),

            'captured_at' =>
                now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Assignment Protection
    |--------------------------------------------------------------------------
    |
    | Draft assignments may be discarded through an
    | authorised application service.
    |
    | Discarding a draft must not delete website content,
    | template licenses or the published assignment.
    |
    */

    public function canBeDiscarded(): bool
    {
        return $this->exists
            && $this->isDraft();
    }

    /*
    |--------------------------------------------------------------------------
    | Published Website Protection
    |--------------------------------------------------------------------------
    |
    | Published assignments must not be directly deleted.
    | Template switching and website unpublishing must
    | be handled through dedicated application services.
    |
    */

    public function canBeDeleted(): bool
    {
        return $this->canBeDiscarded();
    }
}