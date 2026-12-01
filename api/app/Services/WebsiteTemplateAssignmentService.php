<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplateVersion;
use App\Models\WebsiteTemplateLicense;
use App\Models\WebsiteTemplateAssignment;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebsiteTemplateAssignmentService
{
    /*
    |--------------------------------------------------------------------------
    | Assignment Environments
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
    | Administrative Permissions
    |--------------------------------------------------------------------------
    */

    public const PERMISSION_VIEW =
        'website_templates.assignments.view';

    /*
    |--------------------------------------------------------------------------
    | Configuration Limits
    |--------------------------------------------------------------------------
    */

    public const MAX_CONFIGURATION_BYTES = 262144;

    public const MAX_CONFIGURATION_DEPTH = 32;

    /*
    |--------------------------------------------------------------------------
    | Dependencies
    |--------------------------------------------------------------------------
    */

    public function __construct(
        protected WebsiteTemplateEntitlementService $entitlementService,
        protected WebsiteTemplateVersionService $versionService,
        protected WebsiteTemplateConfigurationService $configurationService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Environment
    |--------------------------------------------------------------------------
    */

    public function getPaymentMode(): bool
    {
        return $this->entitlementService
            ->getPaymentMode();
    }

    /*
    |--------------------------------------------------------------------------
    | Business Ownership
    |--------------------------------------------------------------------------
    */

    protected function ensureStoreOwnership(
        Store $store,
        User $user
    ): void {
        abort_unless(
            $store->exists
            && $user->exists
            && (int) $store->user_id === (int) $user->id,
            403,
            'You are not authorised to manage this business website.'
        );

        if ($store->status !== 'active') {
            throw ValidationException::withMessages([
                'store' =>
                    'The business must be active to manage website templates.',
            ]);
        }
    }

    protected function requireOwnedStore(
        int $storeId,
        User $user
    ): Store {
        $store = Store::query()
            ->findOrFail($storeId);

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        return $store;
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Authorisation
    |--------------------------------------------------------------------------
    */

    protected function authoriseAdministrator(
        User $administrator
    ): void {
        Gate::forUser($administrator)
            ->authorize(
                self::PERMISSION_VIEW
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Database Locking
    |--------------------------------------------------------------------------
    |
    | Template records must be locked before
    | business records and assignment records.
    |
    */

    protected function lockTemplate(
        int $templateId
    ): WebsiteTemplate {
        return WebsiteTemplate::query()
            ->whereKey($templateId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function lockStore(
        int $storeId,
        User $user
    ): Store {
        $store = Store::query()
            ->whereKey($storeId)
            ->lockForUpdate()
            ->firstOrFail();

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        return $store;
    }

    /*
    |--------------------------------------------------------------------------
    | Environment Validation
    |--------------------------------------------------------------------------
    */

    protected function validateEnvironment(
        string $environment
    ): string {
        if (
            !in_array(
                $environment,
                self::ENVIRONMENTS,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'environment' =>
                    'The selected website environment is invalid.',
            ]);
        }

        return $environment;
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Lookup
    |--------------------------------------------------------------------------
    */

    protected function findAssignment(
        int $storeId,
        string $environment,
        bool $lock = false
    ): ?WebsiteTemplateAssignment {
        $this->validateEnvironment(
            $environment
        );

        $query = WebsiteTemplateAssignment::query()
            ->where('store_id', $storeId)
            ->where('environment', $environment);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Environment Protection
    |--------------------------------------------------------------------------
    |
    | The current database supports one draft
    | and one published assignment per business.
    |
    | Test assignments must never overwrite
    | existing live assignments.
    |
    */

    protected function ensureAssignmentMode(
        WebsiteTemplateAssignment $assignment
    ): void {
        $license = $assignment->license;

        if (
            $license === null
            || (bool) $license->livemode
                !== $this->getPaymentMode()
        ) {
            throw ValidationException::withMessages([
                'assignment' =>
                    'The existing assignment belongs to another payment environment or requires reconciliation.',
            ]);
        }

        if (
            (int) $license->store_id
                !== (int) $assignment->store_id
            || (int) $license->website_template_id
                !== (int) $assignment->website_template_id
        ) {
            throw ValidationException::withMessages([
                'assignment' =>
                    'The assignment licence references are inconsistent.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Size Validation
    |--------------------------------------------------------------------------
    |
    | Structural validation is provided here.
    |
    | Renderer-specific configuration validation
    | will be implemented in the configuration service.
    |
    */

    protected function validateConfigurationStructure(
        array $configuration
    ): array {
        try {
            $encoded = json_encode(
                $configuration,
                JSON_THROW_ON_ERROR,
                self::MAX_CONFIGURATION_DEPTH
            );
        } catch (\JsonException $exception) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'The website configuration contains invalid data.',
            ]);
        }

        if (
            strlen($encoded)
                > self::MAX_CONFIGURATION_BYTES
        ) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'The website configuration exceeds the permitted size.',
            ]);
        }

        if (
            $configuration !== []
            && array_is_list($configuration)
        ) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'The website configuration must be a structured object.',
            ]);
        }

        return $configuration;
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Integration Protection
    |--------------------------------------------------------------------------
    |
    | Unvalidated seller configuration must not
    | be saved or rendered.
    |
    | This method will be connected to the dedicated
    | WebsiteTemplateConfigurationService.
    |
    */

    protected function validateRendererConfiguration(
        WebsiteTemplateVersion $version,
        array $configuration
    ): array {
        $configuration =
            $this->validateConfigurationStructure(
                $configuration
            );

        $validated = $this->configurationService
            ->validateForVersion(
                $version,
                $configuration
            );

        $this->buildValidatedConfiguration(
            $version,
            $validated
        );

        return $validated;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Version Resolution
    |--------------------------------------------------------------------------
    */

    protected function requireTemplateVersion(
        WebsiteTemplate $template,
        ?int $versionId = null
    ): WebsiteTemplateVersion {
        if ($versionId === null) {
            $version = $this->versionService
                ->getCurrentVersion($template->id);
        } else {
            $version = WebsiteTemplateVersion::query()
                ->where(
                    'website_template_id',
                    $template->id
                )
                ->find($versionId);
        }

        if ($version === null) {
            throw ValidationException::withMessages([
                'version' =>
                    'A valid website template version is required.',
            ]);
        }

        if (
            $version->status !== 'published'
            || $version->published_at === null
            || $version->published_at->isFuture()
            || $version->deprecated_at !== null
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'The selected template version is not available for new assignments.',
            ]);
        }

        if (
            !$this->versionService->isRendererReady(
                $version->renderer_key
            )
        ) {
            throw ValidationException::withMessages([
                'renderer' =>
                    'The selected website renderer is not ready.',
            ]);
        }

        return $version;
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Verification
    |--------------------------------------------------------------------------
    */

    protected function requireAssignmentLicense(
        Store $store,
        WebsiteTemplate $template,
        WebsiteTemplateVersion $version,
        User $user
    ): WebsiteTemplateLicense {
        $license = $this->entitlementService
            ->requireAssignmentLicense(
                $store->id,
                $template->id,
                $version->id,
                $user
            );

        $license = WebsiteTemplateLicense::query()
            ->whereKey($license->id)
            ->where('store_id', $store->id)
            ->where(
                'website_template_id',
                $template->id
            )
            ->where(
                'livemode',
                $this->getPaymentMode()
            )
            ->lockForUpdate()
            ->firstOrFail();

        if (
            !$license->meetsLocalUsageRequirements(
                $store->id,
                $template->id,
                $this->getPaymentMode(),
                now()
            )
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The website template licence is no longer valid.',
            ]);
        }

        return $license;
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Assignment
    |--------------------------------------------------------------------------
    |
    | Selecting a new template only modifies the
    | draft assignment.
    |
    | Existing published websites remain unchanged.
    |
    */

    public function selectTemplate(
        int $storeId,
        int $templateId,
        User $user,
        ?int $versionId = null
    ): WebsiteTemplateAssignment {
        return DB::transaction(
            function () use (
                $storeId,
                $templateId,
                $user,
                $versionId
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $store = $this->lockStore(
                    $storeId,
                    $user
                );

                $version = $this->requireTemplateVersion(
                    $template,
                    $versionId
                );

                $this->buildValidatedConfiguration(
                    $version,
                    []
                );

                $license = $this->requireAssignmentLicense(
                    $store,
                    $template,
                    $version,
                    $user
                );

                $draft = $this->findAssignment(
                    $storeId,
                    self::ENVIRONMENT_DRAFT,
                    true
                );

                $published = $this->findAssignment(
                    $storeId,
                    self::ENVIRONMENT_PUBLISHED,
                    true
                );

                if ($published !== null) {
                    $this->ensureAssignmentMode(
                        $published
                    );
                }

                if ($draft !== null) {
                    $this->ensureAssignmentMode(
                        $draft
                    );

                    if (
                        (int) $draft->website_template_id
                            === $templateId
                        && (int) $draft->website_template_version_id
                            === (int) $version->id
                    ) {
                        $this->buildValidatedConfiguration(
                            $version,
                            $draft->configuration ?? []
                        );

                        $draft->website_template_license_id =
                            $license->id;

                        $draft->save();

                        return $draft->refresh();
                    }

                    /*
                     * Prevent accidental loss of
                     * existing draft customisations.
                     */

                    if (!empty($draft->configuration)) {
                        throw ValidationException::withMessages([
                            'draft' =>
                                'Existing draft customisations require compatibility review before switching templates.',
                        ]);
                    }
                }

                if ($draft === null) {
                    $draft =
                        new WebsiteTemplateAssignment();
                }

                $draft->fill([
                    'store_id' =>
                        $storeId,

                    'website_template_id' =>
                        $template->id,

                    'website_template_version_id' =>
                        $version->id,

                    'website_template_license_id' =>
                        $license->id,

                    'environment' =>
                        self::ENVIRONMENT_DRAFT,

                    'configuration' =>
                        [],

                    'assigned_by' =>
                        $user->id,

                    'published_by' =>
                        null,

                    'assigned_at' =>
                        now(),

                    'published_at' =>
                        null,
                ]);

                $draft->save();

                return $draft->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Switching
    |--------------------------------------------------------------------------
    */

    public function switchTemplate(
        int $storeId,
        int $templateId,
        User $user,
        ?int $versionId = null
    ): WebsiteTemplateAssignment {
        return $this->selectTemplate(
            $storeId,
            $templateId,
            $user,
            $versionId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Configuration
    |--------------------------------------------------------------------------
    */

    public function updateDraftConfiguration(
        int $storeId,
        User $user,
        array $configuration,
        ?string $expectedFingerprint = null
    ): WebsiteTemplateAssignment {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $existing = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        if ($existing === null) {
            throw ValidationException::withMessages([
                'draft' =>
                    'Select a website template before updating its configuration.',
            ]);
        }

        return DB::transaction(
            function () use (
                $storeId,
                $user,
                $configuration,
                $existing,
                $expectedFingerprint
            ) {
                $template = $this->lockTemplate(
                    $existing->website_template_id
                );

                $store = $this->lockStore(
                    $storeId,
                    $user
                );

                $version = $this->requireTemplateVersion(
                    $template,
                    $existing->website_template_version_id
                );

                $license = $this->requireAssignmentLicense(
                    $store,
                    $template,
                    $version,
                    $user
                );

                $draft = $this->findAssignment(
                    $storeId,
                    self::ENVIRONMENT_DRAFT,
                    true
                );

                if (
                    $draft === null
                    || (int) $draft->id
                        !== (int) $existing->id
                    || (int) $draft->website_template_id
                        !== (int) $template->id
                    || (int) $draft->website_template_version_id
                        !== (int) $existing->website_template_version_id
                ) {
                    throw ValidationException::withMessages([
                        'draft' =>
                            'The draft has changed. Refresh the website editor.',
                    ]);
                }

                $this->ensureAssignmentMode(
                    $draft
                );

                $published = $this->findAssignment(
                    $storeId,
                    self::ENVIRONMENT_PUBLISHED,
                    true
                );

                if ($published !== null) {
                    $this->ensureAssignmentMode(
                        $published
                    );
                }

                $this->ensureDraftFingerprint(
                    $draft,
                    $expectedFingerprint
                );

                $validated =
                    $this->validateRendererConfiguration(
                        $version,
                        $configuration
                    );

                if (
                    $validated === []
                    && !empty($draft->configuration)
                ) {
                    throw ValidationException::withMessages([
                        'configuration' =>
                            'Existing customisations cannot be cleared through this operation.',
                    ]);
                }

                $draft->fill([
                    'configuration' =>
                        $validated,

                    'website_template_license_id' =>
                        $license->id,
                ]);

                $draft->save();

                return $draft->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Draft Assignment
    |--------------------------------------------------------------------------
    */

    public function getDraft(
        int $storeId,
        User $user
    ): ?array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $draft = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        if ($draft === null) {
            return null;
        }

        $this->ensureAssignmentMode(
            $draft
        );

        return $this->formatAssignment(
            $draft
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Published Assignment
    |--------------------------------------------------------------------------
    */

    public function getPublished(
        int $storeId,
        User $user
    ): ?array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $published = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_PUBLISHED
        );

        if ($published === null) {
            return null;
        }

        $this->ensureAssignmentMode(
            $published
        );

        return $this->formatAssignment(
            $published
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Preview Availability
    |--------------------------------------------------------------------------
    |
    | This returns preview information only.
    |
    | Rendering remains disabled until configuration
    | validation and renderer integration are complete.
    |
    */

    public function getPreview(
        int $storeId,
        User $user
    ): array {
        $store = $this->requireOwnedStore(
            $storeId,
            $user
        );

        $draft = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        if ($draft === null) {
            throw ValidationException::withMessages([
                'draft' =>
                    'No draft website template has been selected.',
            ]);
        }

        $this->ensureAssignmentMode(
            $draft
        );

        $template = WebsiteTemplate::query()
            ->findOrFail(
                $draft->website_template_id
            );

        $version = $this->requireTemplateVersion(
            $template,
            $draft->website_template_version_id
        );

        $license = $this->entitlementService
            ->requireAssignmentLicense(
                $store->id,
                $template->id,
                $version->id,
                $user
            );

        return [
            'store_id' =>
                $store->id,

            'assignment_id' =>
                $draft->id,

            'website_template_id' =>
                $template->id,

            'website_template_version_id' =>
                $version->id,

            'template_name' =>
                $template->name,

            'version' =>
                $version->version,

            'renderer_key' =>
                $version->renderer_key,

            'preview_image' =>
                $version->preview_image
                    ?? $template->preview_image,

            'license_reference' =>
                $license->reference,

            'environment' =>
                self::ENVIRONMENT_DRAFT,

            'livemode' =>
                (bool) $license->livemode,

            'preview_available' =>
                false,

            'configuration_validation_pending' =>
                false,

            'configuration_report' =>
                $this->buildAssignmentConfigurationReport(
                    $draft,
                    $version
                ),

            'interactive_preview_enabled' =>
                false,

            'media_ownership_verified' =>
                false,

            'module_entitlements_verified' =>
                false,

            'published_website_affected' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Unpublished Changes
    |--------------------------------------------------------------------------
    */

    protected function normaliseConfiguration(
        array $configuration
    ): array {
        if (!array_is_list($configuration)) {
            ksort($configuration);
        }

        foreach ($configuration as $key => $value) {
            if (is_array($value)) {
                $configuration[$key] =
                    $this->normaliseConfiguration(
                        $value
                    );
            }
        }

        return $configuration;
    }

    public function hasUnpublishedChanges(
        int $storeId,
        User $user
    ): bool {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $draft = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        if ($draft === null) {
            return false;
        }

        $this->ensureAssignmentMode(
            $draft
        );

        $published = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_PUBLISHED
        );

        if ($published === null) {
            return true;
        }

        $this->ensureAssignmentMode(
            $published
        );

        if (
            (int) $draft->website_template_id
                !== (int) $published->website_template_id
            || (int) $draft->website_template_version_id
                !== (int) $published->website_template_version_id
            || (int) $draft->website_template_license_id
                !== (int) $published->website_template_license_id
        ) {
            return true;
        }

        return $this->normaliseConfiguration(
            $draft->configuration ?? []
        ) !== $this->normaliseConfiguration(
            $published->configuration ?? []
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Upgrade Information
    |--------------------------------------------------------------------------
    */

    public function getAvailableUpgrade(
        int $storeId,
        User $user
    ): ?array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $assignment = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        ) ?? $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_PUBLISHED
        );

        if ($assignment === null) {
            return null;
        }

        $this->ensureAssignmentMode(
            $assignment
        );

        $upgrade = $this->versionService
            ->getAvailableUpgrade(
                $assignment->website_template_id,
                $assignment->website_template_version_id
            );

        if ($upgrade === null) {
            return null;
        }

        $eligible = $this->entitlementService
            ->canUpgradeTemplate(
                $storeId,
                $assignment->website_template_id,
                $assignment->website_template_version_id,
                $user
            );

        $sourceVersion = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $assignment->website_template_id
            )
            ->findOrFail(
                $assignment->website_template_version_id
            );

        $targetVersion = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $assignment->website_template_id
            )
            ->findOrFail(
                $upgrade['available_version_id']
            );

        $compatibility = $this->configurationService
            ->assessVersionCompatibility(
                $sourceVersion,
                $targetVersion,
                $assignment->configuration ?? []
            );

        return [
            'store_id' =>
                $storeId,

            'website_template_id' =>
                $assignment->website_template_id,

            'configuration_compatibility' =>
                $compatibility,

            'installed_version_id' =>
                $assignment->website_template_version_id,

            'upgrade' =>
                $upgrade,

            'license_eligible' =>
                $eligible,

            'can_upgrade' =>
                false,

            'compatibility_review_required' =>
                true,

            'automatic_publication' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Upgrade Draft Template
    |--------------------------------------------------------------------------
    |
    | Existing customisations must be migrated
    | and validated before applying an upgrade.
    |
    */

    public function upgradeTemplate(
        int $storeId,
        User $user
    ): WebsiteTemplateAssignment {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        throw ValidationException::withMessages([
            'upgrade' =>
                'Template upgrades require configuration compatibility integration.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Publication Availability
    |--------------------------------------------------------------------------
    */

    public function isPublicationEnabled(): bool
    {
        /*
         * Publication remains disabled until
         * renderer configuration, website builder
         * integration and production safeguards
         * have been completed.
         */

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Publication Readiness
    |--------------------------------------------------------------------------
    */

    public function getPublicationReadiness(
        int $storeId,
        User $user
    ): array {
        $store = $this->requireOwnedStore(
            $storeId,
            $user
        );

        $draft = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        $published = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_PUBLISHED
        );

        if ($draft !== null) {
            $this->ensureAssignmentMode(
                $draft
            );
        }

        if ($published !== null) {
            $this->ensureAssignmentMode(
                $published
            );
        }

        $licenseValid = false;

        $configurationReport = null;

        if ($draft !== null) {
            $version = WebsiteTemplateVersion::query()
                ->where(
                    'website_template_id',
                    $draft->website_template_id
                )
                ->findOrFail(
                    $draft->website_template_version_id
                );

            $configurationReport =
                $this->buildAssignmentConfigurationReport(
                    $draft,
                    $version
                );
        }

        if ($draft !== null) {
            try {
                $this->entitlementService
                    ->requireAssignmentLicense(
                        $storeId,
                        $draft->website_template_id,
                        $draft->website_template_version_id,
                        $user
                    );

                $licenseValid = true;
            } catch (ValidationException $exception) {
                $licenseValid = false;
            }
        }

        return [
            'store_id' =>
                $store->id,

            'has_draft' =>
                $draft !== null,

            'has_published_assignment' =>
                $published !== null,

            'has_unpublished_changes' =>
                $this->hasUnpublishedChanges(
                    $storeId,
                    $user
                ),

            'license_valid' =>
                $licenseValid,

            'configuration_validation_complete' =>
                $configurationReport['configuration_valid']
                    ?? false,

            'configuration_report' =>
                $configurationReport,

            'media_ownership_verified' =>
                false,

            'module_entitlements_verified' =>
                false,

            'frontend_security_verified' =>
                false,

            'configuration_history_complete' =>
                false,

            'renderer_integration_complete' =>
                false,

            'website_builder_integration_complete' =>
                false,

            'publication_enabled' =>
                $this->isPublicationEnabled(),

            'can_publish' =>
                false,

            'existing_website_preserved' =>
                true,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Publish Website Template
    |--------------------------------------------------------------------------
    |
    | Publication must eventually copy a validated
    | draft into the published assignment within
    | a database transaction.
    |
    | Existing store themes and website content
    | must never be overwritten automatically.
    |
    */

    public function publish(
        int $storeId,
        User $user
    ): WebsiteTemplateAssignment {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        throw ValidationException::withMessages([
            'publication' =>
                'Website template publication is awaiting renderer and configuration integration.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Restore Published Configuration
    |--------------------------------------------------------------------------
    |
    | Restoration requires explicit confirmation
    | and configuration compatibility validation.
    |
    */

    public function restorePublishedToDraft(
        int $storeId,
        User $user
    ): WebsiteTemplateAssignment {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        throw ValidationException::withMessages([
            'draft' =>
                'Restoring published configuration requires compatibility integration.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Discard Protection
    |--------------------------------------------------------------------------
    |
    | No draft records are deleted at this stage.
    |
    | A future confirmed discard operation must
    | preserve relevant configuration history.
    |
    */

    public function discardDraft(
        int $storeId,
        User $user
    ): void {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        throw ValidationException::withMessages([
            'draft' =>
                'Draft discard is awaiting configuration history integration.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Assignment Overview
    |--------------------------------------------------------------------------
    */

    public function getStoreAssignments(
        int $storeId,
        User $user
    ): array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        return [
            'store_id' =>
                $storeId,

            'draft' =>
                $this->getDraft(
                    $storeId,
                    $user
                ),

            'published' =>
                $this->getPublished(
                    $storeId,
                    $user
                ),

            'has_unpublished_changes' =>
                $this->hasUnpublishedChanges(
                    $storeId,
                    $user
                ),

            'publication_enabled' =>
                $this->isPublicationEnabled(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Seller-Safe Assignment Response
    |--------------------------------------------------------------------------
    */

    protected function formatAssignment(
        WebsiteTemplateAssignment $assignment
    ): array {
        $assignment->loadMissing([
            'template',
            'templateVersion',
            'license',
        ]);

        return [
            'id' =>
                $assignment->id,

            'store_id' =>
                $assignment->store_id,

            'website_template_id' =>
                $assignment->website_template_id,

            'website_template_version_id' =>
                $assignment->website_template_version_id,

            'environment' =>
                $assignment->environment,

            'template' => [
                'name' =>
                    $assignment->template?->name,

                'slug' =>
                    $assignment->template?->slug,

                'category' =>
                    $assignment->template?->category,

                'preview_image' =>
                    $assignment->template?->preview_image,
            ],

            'version' => [
                'number' =>
                    $assignment->templateVersion?->version,

                'renderer_key' =>
                    $assignment->templateVersion?->renderer_key,

                'is_current' =>
                    (bool) $assignment->templateVersion?->is_current,
            ],

            'license' =>
                $assignment->license !== null
                    ? $this->entitlementService
                        ->getSellerLicenseSummary(
                            $assignment->license
                        )
                    : null,

            'has_custom_configuration' =>
                !empty($assignment->configuration),

            'configuration_fingerprint' =>
                $this->getAssignmentFingerprint(
                    $assignment
                ),

            'assigned_at' =>
                $assignment->assigned_at?->toIso8601String(),

            'published_at' =>
                $assignment->published_at?->toIso8601String(),

            'created_at' =>
                $assignment->created_at?->toIso8601String(),

            'updated_at' =>
                $assignment->updated_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Assignment Listing
    |--------------------------------------------------------------------------
    */

    public function getAdministrativeAssignments(
        User $administrator,
        array $filters = []
    ): \Illuminate\Contracts\Pagination\LengthAwarePaginator {
        $this->authoriseAdministrator(
            $administrator
        );

        $filters = Validator::make(
            $filters,
            [
                'store_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'website_template_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'website_template_version_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'environment' => [
                    'nullable',
                    'in:draft,published',
                ],

                'livemode' => [
                    'nullable',
                    'boolean',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:100',
                ],
            ]
        )->validate();

        $query = WebsiteTemplateAssignment::query()
            ->with([
                'template',
                'templateVersion',
                'license',
            ]);

        foreach (
            [
                'store_id',
                'website_template_id',
                'website_template_version_id',
                'environment',
            ] as $field
        ) {
            if (isset($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        $livemode = isset($filters['livemode'])
            ? (bool) $filters['livemode']
            : $this->getPaymentMode();

        $query->whereHas(
            'license',
            function ($query) use ($livemode) {
                $query->where(
                    'livemode',
                    $livemode
                );
            }
        );

        return $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(
                $filters['per_page'] ?? 20
            )
            ->through(
                fn (
                    WebsiteTemplateAssignment $assignment
                ) => $this->formatAssignment(
                    $assignment
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Assignment Details
    |--------------------------------------------------------------------------
    */

    public function getAdministrativeAssignment(
        int $assignmentId,
        User $administrator
    ): array {
        $this->authoriseAdministrator(
            $administrator
        );

        $assignment =
            WebsiteTemplateAssignment::query()
                ->findOrFail($assignmentId);

        return array_merge(
            $this->formatAssignment(
                $assignment
            ),
            [
                'website_template_license_id' =>
                    $assignment->website_template_license_id,

                'assigned_by' =>
                    $assignment->assigned_by,

                'published_by' =>
                    $assignment->published_by,

                'configuration' =>
                    $assignment->configuration ?? [],
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Assignment Statistics
    |--------------------------------------------------------------------------
    */

    public function getAssignmentStatistics(
        User $administrator,
        bool $livemode,
        ?int $templateId = null
    ): array {
        $this->authoriseAdministrator(
            $administrator
        );

        $query = WebsiteTemplateAssignment::query()
            ->whereHas(
                'license',
                function ($query) use ($livemode) {
                    $query->where(
                        'livemode',
                        $livemode
                    );
                }
            );

        if ($templateId !== null) {
            $query->where(
                'website_template_id',
                $templateId
            );
        }

        return [
            'website_template_id' =>
                $templateId,

            'livemode' =>
                $livemode,

            'total_assignments' =>
                (clone $query)->count(),

            'draft_assignments' =>
                (clone $query)
                    ->where(
                        'environment',
                        self::ENVIRONMENT_DRAFT
                    )
                    ->count(),

            'published_assignments' =>
                (clone $query)
                    ->where(
                        'environment',
                        self::ENVIRONMENT_PUBLISHED
                    )
                    ->count(),

            'businesses_with_assignments' =>
                (clone $query)
                    ->distinct()
                    ->count('store_id'),

            'businesses_with_published_assignments' =>
                (clone $query)
                    ->where(
                        'environment',
                        self::ENVIRONMENT_PUBLISHED
                    )
                    ->distinct()
                    ->count('store_id'),

            'calculated_at' =>
                now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getIntegrationReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'business_ownership_validation_implemented' =>
                true,

            'tenant_isolation_implemented' =>
                true,

            'template_selection_implemented' =>
                true,

            'license_validation_implemented' =>
                true,

            'draft_assignment_implemented' =>
                true,

            'template_switching_implemented' =>
                true,

            'payment_environment_validation_implemented' =>
                true,

            'configuration_structure_validation_implemented' =>
                true,

            'renderer_configuration_validation_complete' =>
                false,

            'configuration_service_connected' =>
                true,

            'renderer_schema_validation_implemented' =>
                true,

            'effective_configuration_validation_implemented' =>
                true,

            'configuration_fingerprinting_implemented' =>
                true,

            'optimistic_concurrency_implemented' =>
                true,

            'configuration_reporting_implemented' =>
                true,

            'accessibility_reporting_implemented' =>
                true,

            'upgrade_compatibility_reporting_implemented' =>
                true,

            'media_ownership_validation_complete' =>
                false,

            'module_entitlement_validation_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'unpublished_change_detection_implemented' =>
                true,

            'preview_metadata_implemented' =>
                true,

            'interactive_preview_complete' =>
                false,

            'upgrade_eligibility_implemented' =>
                true,

            'configuration_migration_complete' =>
                false,

            'publication_enabled' =>
                false,

            'configuration_history_complete' =>
                false,

            'central_audit_integration_complete' =>
                false,

            'legacy_website_integration_complete' =>
                false,

            'existing_store_theme_modified' =>
                false,

            'production_ready' =>
                false,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Configuration Validation
    |--------------------------------------------------------------------------
    */

    protected function buildValidatedConfiguration(
        WebsiteTemplateVersion $version,
        array $configuration
    ): array {
        $this->validateConfigurationStructure(
            $configuration
        );

        $defaults = $this->configurationService
            ->getDefaultConfiguration(
                $version->renderer_key
            );

        $this->ensureConfigurationObjectShape(
            $defaults,
            $version->default_settings ?? []
        );

        $this->ensureConfigurationObjectShape(
            $defaults,
            $configuration
        );

        $this->configurationService
            ->validateVersionDefinition(
                $version
            );

        $effective = $this->configurationService
            ->buildVersionConfiguration(
                $version,
                $configuration
            );

        $this->ensureEffectiveConfigurationShape(
            $defaults,
            $effective
        );

        $this->validateConfigurationStructure(
            $effective
        );

        return $effective;
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Object Shape Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureConfigurationObjectShape(
        array $defaults,
        array $configuration,
        string $prefix = 'configuration'
    ): void {
        foreach ($configuration as $key => $value) {
            if (!array_key_exists($key, $defaults)) {
                continue;
            }

            $expected = $defaults[$key];

            if (
                !is_array($expected)
                || array_is_list($expected)
            ) {
                continue;
            }

            if (
                !is_array($value)
                || $value === []
                || array_is_list($value)
            ) {
                throw ValidationException::withMessages([
                    $prefix . '.' . $key =>
                        'This configuration group must be a non-empty object.',
                ]);
            }

            $this->ensureConfigurationObjectShape(
                $expected,
                $value,
                $prefix . '.' . $key
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Configuration Shape Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureEffectiveConfigurationShape(
        array $defaults,
        array $effective,
        string $prefix = 'configuration'
    ): void {
        foreach ($defaults as $key => $value) {
            if (!array_key_exists($key, $effective)) {
                throw ValidationException::withMessages([
                    $prefix . '.' . $key =>
                        'A required configuration property is missing.',
                ]);
            }

            if (
                is_array($value)
                && !array_is_list($value)
            ) {
                if (
                    !is_array($effective[$key])
                    || array_is_list($effective[$key])
                ) {
                    throw ValidationException::withMessages([
                        $prefix . '.' . $key =>
                            'The configuration group is invalid.',
                    ]);
                }

                $this->ensureEffectiveConfigurationShape(
                    $value,
                    $effective[$key],
                    $prefix . '.' . $key
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Configuration Fingerprint
    |--------------------------------------------------------------------------
    |
    | The fingerprint represents the assignment identity,
    | selected version, licence and stored configuration.
    |
    | It is a concurrency token, not an authentication token.
    |
    */

    protected function getAssignmentFingerprint(
        WebsiteTemplateAssignment $assignment
    ): string {
        return hash(
            'sha256',
            json_encode(
                [
                    'assignment_id' =>
                        (int) $assignment->id,

                    'store_id' =>
                        (int) $assignment->store_id,

                    'website_template_id' =>
                        (int) $assignment->website_template_id,

                    'website_template_version_id' =>
                        (int) $assignment->website_template_version_id,

                    'website_template_license_id' =>
                        (int) $assignment->website_template_license_id,

                    'environment' =>
                        $assignment->environment,

                    'configuration' =>
                        $this->normaliseConfiguration(
                            $assignment->configuration ?? []
                        ),
                ],
                JSON_THROW_ON_ERROR
                    | JSON_PRESERVE_ZERO_FRACTION
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Optimistic Concurrency Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureDraftFingerprint(
        WebsiteTemplateAssignment $assignment,
        ?string $expectedFingerprint
    ): void {
        if (
            $expectedFingerprint === null
            || preg_match(
                '/^[a-f0-9]{64}$/D',
                $expectedFingerprint
            ) !== 1
        ) {
            throw ValidationException::withMessages([
                'configuration_fingerprint' =>
                    'A valid draft configuration fingerprint is required.',
            ]);
        }

        $currentFingerprint =
            $this->getAssignmentFingerprint(
                $assignment
            );

        if (
            !hash_equals(
                $currentFingerprint,
                $expectedFingerprint
            )
        ) {
            throw ValidationException::withMessages([
                'configuration_fingerprint' =>
                    'The draft has changed. Refresh the editor before saving.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Assignment Configuration Report
    |--------------------------------------------------------------------------
    */

    protected function buildAssignmentConfigurationReport(
        WebsiteTemplateAssignment $assignment,
        WebsiteTemplateVersion $version
    ): array {
        try {
            if (
                (int) $version->id
                    !== (int) $assignment->website_template_version_id
                || (int) $version->website_template_id
                    !== (int) $assignment->website_template_id
            ) {
                throw ValidationException::withMessages([
                    'version' =>
                        'The assignment version references are inconsistent.',
                ]);
            }

            $effective =
                $this->buildValidatedConfiguration(
                    $version,
                    $assignment->configuration ?? []
                );

            $accessibility = $this->configurationService
                ->assessAccessibility(
                    $version->renderer_key,
                    $effective
                );

            return [
                'assignment_id' =>
                    $assignment->id,

                'store_id' =>
                    $assignment->store_id,

                'renderer_key' =>
                    $version->renderer_key,

                'configuration_valid' =>
                    true,

                'configuration_fingerprint' =>
                    $this->getAssignmentFingerprint(
                        $assignment
                    ),

                'effective_configuration_fingerprint' =>
                    $this->configurationService
                        ->getConfigurationFingerprint(
                            $effective
                        ),

                'accessibility' =>
                    $accessibility,

                'media_ownership_verified' =>
                    false,

                'module_entitlements_verified' =>
                    false,

                'renderer_security_verified' =>
                    false,

                'preview_available' =>
                    false,

                'publication_authorised' =>
                    false,

                'errors' =>
                    [],
            ];

        } catch (ValidationException $exception) {
            return [
                'assignment_id' =>
                    $assignment->id,

                'store_id' =>
                    $assignment->store_id,

                'renderer_key' =>
                    $version->renderer_key,

                'configuration_valid' =>
                    false,

                'preview_available' =>
                    false,

                'publication_authorised' =>
                    false,

                'errors' =>
                    $exception->errors(),
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Draft Configuration Report
    |--------------------------------------------------------------------------
    */

    public function getDraftConfigurationReport(
        int $storeId,
        User $user
    ): array {
        $store = $this->requireOwnedStore(
            $storeId,
            $user
        );

        $draft = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        if ($draft === null) {
            throw ValidationException::withMessages([
                'draft' =>
                    'No draft website template has been selected.',
            ]);
        }

        $this->ensureAssignmentMode(
            $draft
        );

        $template = WebsiteTemplate::query()
            ->findOrFail(
                $draft->website_template_id
            );

        $version = $this->requireTemplateVersion(
            $template,
            $draft->website_template_version_id
        );

        $this->entitlementService
            ->requireAssignmentLicense(
                $store->id,
                $template->id,
                $version->id,
                $user
            );

        return $this->buildAssignmentConfigurationReport(
            $draft,
            $version
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Configuration Editor Schema
    |--------------------------------------------------------------------------
    */

    public function getDraftEditorSchema(
        int $storeId,
        User $user
    ): array {
        $report = $this->getDraftConfigurationReport(
            $storeId,
            $user
        );

        if (!$report['configuration_valid']) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'The existing draft requires configuration review.',
            ]);
        }

        return [
            'store_id' =>
                $storeId,

            'renderer_key' =>
                $report['renderer_key'],

            'configuration_fingerprint' =>
                $report['configuration_fingerprint'],

            'schema' =>
                $this->configurationService
                    ->getEditorSchema(
                        $report['renderer_key']
                    ),

            'preview_available' =>
                false,

            'publication_enabled' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Read-Only Template Switch Compatibility
    |--------------------------------------------------------------------------
    |
    | This operation does not modify the draft or
    | automatically grant a licence.
    |
    */

    public function getTemplateSwitchReport(
        int $storeId,
        int $targetTemplateId,
        User $user,
        ?int $targetVersionId = null
    ): array {
        $store = $this->requireOwnedStore(
            $storeId,
            $user
        );

        $draft = $this->findAssignment(
            $storeId,
            self::ENVIRONMENT_DRAFT
        );

        if ($draft === null) {
            throw ValidationException::withMessages([
                'draft' =>
                    'An existing draft is required for compatibility assessment.',
            ]);
        }

        $this->ensureAssignmentMode(
            $draft
        );

        $source = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $draft->website_template_id
            )
            ->findOrFail(
                $draft->website_template_version_id
            );

        $this->entitlementService
            ->requireAssignmentLicense(
                $storeId,
                $draft->website_template_id,
                $source->id,
                $user
            );

        $targetTemplate = WebsiteTemplate::query()
            ->findOrFail(
                $targetTemplateId
            );

        $target = $this->requireTemplateVersion(
            $targetTemplate,
            $targetVersionId
        );

        $this->entitlementService
            ->requireAssignmentLicense(
                $storeId,
                $targetTemplateId,
                $target->id,
                $user
            );

        $this->buildValidatedConfiguration(
            $source,
            $draft->configuration ?? []
        );

        $this->buildValidatedConfiguration(
            $target,
            []
        );

        $compatibility =
            $this->configurationService
                ->assessTemplateSwitch(
                    $source,
                    $target,
                    $draft->configuration ?? []
                );

        return [
            'store_id' =>
                $store->id,

            'source_template_id' =>
                $draft->website_template_id,

            'target_template_id' =>
                $targetTemplateId,

            'source_version_id' =>
                $source->id,

            'target_version_id' =>
                $target->id,

            'compatibility' =>
                $compatibility,

            'configuration_fingerprint' =>
                $this->getAssignmentFingerprint(
                    $draft
                ),

            'automatic_switch_enabled' =>
                false,

            'manual_review_required' =>
                true,

            'published_website_affected' =>
                false,
        ];
    }

}
