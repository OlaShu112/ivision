<?php

namespace App\Services;

use App\Models\User;
use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplateVersion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebsiteTemplateVersionService
{
    /*
    |--------------------------------------------------------------------------
    | Configuration Service Integration
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private readonly WebsiteTemplateConfigurationService $configurationService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Permissions
    |--------------------------------------------------------------------------
    |
    | These permissions must be registered through the
    | IVISION platform authorisation layer before the
    | corresponding administrative operations are enabled.
    |
    */

    public const PERMISSION_VIEW =
        'website_templates.view';

    public const PERMISSION_MANAGE =
        'website_templates.versions.manage';

    public const PERMISSION_PUBLISH =
        'website_templates.versions.publish';

    /*
    |--------------------------------------------------------------------------
    | Pagination Configuration
    |--------------------------------------------------------------------------
    */

    public const DEFAULT_PER_PAGE = 20;

    public const MAX_PER_PAGE = 100;

    /*
    |--------------------------------------------------------------------------
    | Semantic Version Configuration
    |--------------------------------------------------------------------------
    */

    public const INITIAL_VERSION = '1.0.0';

    public const VERSION_INCREMENT_MAJOR = 'major';

    public const VERSION_INCREMENT_MINOR = 'minor';

    public const VERSION_INCREMENT_PATCH = 'patch';

    public const VERSION_INCREMENT_TYPES = [
        self::VERSION_INCREMENT_MAJOR,
        self::VERSION_INCREMENT_MINOR,
        self::VERSION_INCREMENT_PATCH,
    ];

    /*
    |--------------------------------------------------------------------------
    | Authorisation
    |--------------------------------------------------------------------------
    |
    | Authorisation is enforced within the service.
    |
    | Controllers must also enforce authentication
    | and the appropriate administrative middleware.
    |
    */

    protected function authorise(
        User $administrator,
        string $permission
    ): void {
        Gate::forUser($administrator)
            ->authorize($permission);
    }

    /*
    |--------------------------------------------------------------------------
    | Semantic Version Validation
    |--------------------------------------------------------------------------
    |
    | Supported format:
    |
    | 1.0.0
    | 1.1.0
    | 2.0.0
    |
    | Pre-release and build metadata are not currently
    | supported by the official template catalogue.
    |
    */

    public function isValidVersionNumber(
        string $version
    ): bool {
        return preg_match(
            '/^(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})$/D',
            $version
        ) === 1;
    }

    protected function validateVersionNumber(
        string $version
    ): void {
        if (!$this->isValidVersionNumber($version)) {
            throw ValidationException::withMessages([
                'version' =>
                    'The version must use the format major.minor.patch, for example 1.0.0.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Version Number Comparison
    |--------------------------------------------------------------------------
    */

    public function compareVersions(
        string $firstVersion,
        string $secondVersion
    ): int {
        $this->validateVersionNumber(
            $firstVersion
        );

        $this->validateVersionNumber(
            $secondVersion
        );

        return version_compare(
            $firstVersion,
            $secondVersion
        );
    }

    public function isNewerVersion(
        string $candidate,
        string $existing
    ): bool {
        return $this->compareVersions(
            $candidate,
            $existing
        ) > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Next Semantic Version
    |--------------------------------------------------------------------------
    */

    public function incrementVersion(
        string $version,
        string $increment = self::VERSION_INCREMENT_PATCH
    ): string {
        $this->validateVersionNumber(
            $version
        );

        if (
            !in_array(
                $increment,
                self::VERSION_INCREMENT_TYPES,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'increment' =>
                    'The version increment must be major, minor or patch.',
            ]);
        }

        [$major, $minor, $patch] = array_map(
            'intval',
            explode('.', $version)
        );

        switch ($increment) {
            case self::VERSION_INCREMENT_MAJOR:
                $major++;
                $minor = 0;
                $patch = 0;
                break;

            case self::VERSION_INCREMENT_MINOR:
                $minor++;
                $patch = 0;
                break;

            case self::VERSION_INCREMENT_PATCH:
                $patch++;
                break;
        }

        $nextVersion =
            $major . '.' . $minor . '.' . $patch;

        $this->validateVersionNumber(
            $nextVersion
        );

        return $nextVersion;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Version Input Validation
    |--------------------------------------------------------------------------
    |
    | Lifecycle fields are deliberately excluded.
    |
    | Status, current version flags, administrator
    | identifiers and publication dates must be managed
    | internally by the service.
    |
    */

    protected function validateVersionData(
        array $data,
        bool $updating = false
    ): array {
        $required = $updating
            ? 'sometimes'
            : 'required';

        return Validator::make(
            $data,
            [
                'version' => [
                    $required,
                    'required',
                    'string',
                    'max:30',
                    function (
                        $attribute,
                        $value,
                        $fail
                    ) {
                        if (
                            !is_string($value)
                            || !$this->isValidVersionNumber(
                                $value
                            )
                        ) {
                            $fail(
                                'The version must use semantic versioning, for example 1.0.0.'
                            );
                        }
                    },
                ],

                'renderer_key' => [
                    $required,
                    'required',
                    'string',
                    Rule::in(
                        WebsiteTemplateVersion::RENDERERS
                    ),
                ],

                'name' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:255',
                ],

                'description' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'release_notes' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:20000',
                ],

                'default_settings' => [
                    'sometimes',
                    'nullable',
                    'array',
                    'max:100',
                ],

                'layout_configuration' => [
                    'sometimes',
                    'nullable',
                    'array',
                    'max:100',
                ],

                'supported_sections' => [
                    'sometimes',
                    'nullable',
                    'array',
                    'max:100',
                ],

                'supported_sections.*' => [
                    'required',
                    'string',
                    'max:100',
                    'distinct',
                    'regex:/^[a-z][a-z0-9_-]*$/',
                ],

                'supported_modules' => [
                    'sometimes',
                    'nullable',
                    'array',
                    'max:100',
                ],

                'supported_modules.*' => [
                    'required',
                    'string',
                    'max:100',
                    'distinct',
                    'regex:/^[a-z][a-z0-9_-]*$/',
                ],

                'compatibility' => [
                    'sometimes',
                    'nullable',
                    'array',
                    'max:100',
                ],

                'preview_image' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:500',
                ],
            ]
        )->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Size Protection
    |--------------------------------------------------------------------------
    |
    | Limits configuration size before persistence.
    |
    | Detailed configuration schema validation will
    | be implemented in the configuration service.
    |
    */

    protected function validateConfigurationSize(
        array $data
    ): void {
        $configurationFields = [
            'default_settings',
            'layout_configuration',
            'compatibility',
        ];

        foreach (
            $configurationFields as $field
        ) {
            if (
                !array_key_exists($field, $data)
                || $data[$field] === null
            ) {
                continue;
            }

            try {
                $encoded = json_encode(
                    $data[$field],
                    JSON_THROW_ON_ERROR,
                    32
                );
            } catch (\JsonException $exception) {
                throw ValidationException::withMessages([
                    $field =>
                        'The configuration contains invalid or excessively nested JSON data.',
                ]);
            }

            if (strlen($encoded) > 262144) {
                throw ValidationException::withMessages([
                    $field =>
                        'The configuration must not exceed 256 KB.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Preview Image Validation
    |--------------------------------------------------------------------------
    |
    | Preview images must use approved local image paths
    | or HTTPS URLs.
    |
    | External URLs must additionally be checked by
    | the platform media security layer.
    |
    */

    protected function validatePreviewImage(
        ?string $image
    ): void {
        if ($image === null) {
            return;
        }

        $localPath = preg_match(
            '#^/(images|storage)/[a-zA-Z0-9/_\-.]+\.(png|jpg|jpeg|webp|avif)$#iD',
            $image
        ) === 1;

        if (
            $localPath
            && !str_contains($image, '..')
        ) {
            return;
        }

        $url = parse_url($image);

        if (
            filter_var(
                $image,
                FILTER_VALIDATE_URL
            ) !== false
            && is_array($url)
            && strtolower($url['scheme'] ?? '')
                === 'https'
            && !empty($url['host'])
            && !isset($url['user'])
            && !isset($url['pass'])
        ) {
            return;
        }

        throw ValidationException::withMessages([
            'preview_image' =>
                'The preview image must use an approved local image path or HTTPS URL.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Template Locking
    |--------------------------------------------------------------------------
    |
    | All version-changing operations lock the parent
    | template first.
    |
    | This provides a consistent locking order and
    | serialises version lifecycle operations belonging
    | to the same website template.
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

    protected function lockVersion(
        int $templateId,
        int $versionId
    ): WebsiteTemplateVersion {
        return WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->whereKey($versionId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Archived Template Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureTemplateIsEditable(
        WebsiteTemplate $template
    ): void {
        if (
            $template->status
                === WebsiteTemplate::STATUS_ARCHIVED
            || $template->archived_at !== null
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'Archived website templates cannot be modified.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Version Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureVersionIsDraft(
        WebsiteTemplateVersion $version
    ): void {
        if (
            $version->status
                !== WebsiteTemplateVersion::STATUS_DRAFT
            || $version->published_at !== null
            || $version->is_current
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'Only unpublished draft versions can be edited.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Version Number Uniqueness
    |--------------------------------------------------------------------------
    */

    protected function ensureVersionIsUnique(
        int $templateId,
        string $version,
        ?int $ignoreVersionId = null
    ): void {
        $query = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->where('version', $version);

        if ($ignoreVersionId !== null) {
            $query->where(
                'id',
                '!=',
                $ignoreVersionId
            );
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'version' =>
                    'This version number already exists for the selected website template.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Version Usage Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureVersionIsUnused(
        WebsiteTemplateVersion $version
    ): void {
        if (
            $version->purchases()->exists()
            || $version->assignments()->exists()
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'This template version is already referenced by a purchase or website assignment.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Version Listing
    |--------------------------------------------------------------------------
    */

    public function getVersions(
        int $templateId,
        User $administrator,
        array $filters = []
    ): LengthAwarePaginator {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        WebsiteTemplate::query()
            ->findOrFail($templateId);

        $filters = Validator::make(
            $filters,
            [
                'status' => [
                    'nullable',
                    Rule::in([
                        WebsiteTemplateVersion::STATUS_DRAFT,
                        WebsiteTemplateVersion::STATUS_PUBLISHED,
                        WebsiteTemplateVersion::STATUS_DEPRECATED,
                    ]),
                ],

                'renderer_key' => [
                    'nullable',
                    Rule::in(
                        WebsiteTemplateVersion::RENDERERS
                    ),
                ],

                'is_current' => [
                    'nullable',
                    'boolean',
                ],

                'search' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_PER_PAGE,
                ],
            ]
        )->validate();

        $query = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->withCount([
                'purchases',
                'assignments',
            ]);

        foreach (
            [
                'status',
                'renderer_key',
                'is_current',
            ] as $field
        ) {
            if (isset($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        if (!empty($filters['search'])) {
            $search =
                '%' . trim($filters['search']) . '%';

            $query->where(
                function (
                    Builder $query
                ) use ($search) {
                    $query
                        ->where(
                            'version',
                            'like',
                            $search
                        )
                        ->orWhere(
                            'name',
                            'like',
                            $search
                        )
                        ->orWhere(
                            'description',
                            'like',
                            $search
                        )
                        ->orWhere(
                            'release_notes',
                            'like',
                            $search
                        );
                }
            );
        }

        return $query
            ->orderByDesc('is_current')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                (int) (
                    $filters['per_page']
                        ?? self::DEFAULT_PER_PAGE
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Version Details
    |--------------------------------------------------------------------------
    */

    public function getVersion(
        int $templateId,
        int $versionId,
        User $administrator
    ): WebsiteTemplateVersion {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        return WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->withCount([
                'purchases',
                'assignments',
            ])
            ->findOrFail($versionId);
    }

    /*
    |--------------------------------------------------------------------------
    | Highest Registered Version
    |--------------------------------------------------------------------------
    |
    | Semantic version comparison is used rather than
    | alphabetical database sorting.
    |
    */

    protected function findHighestVersionNumber(
        int $templateId
    ): ?string {
        $highest = null;

        $versions = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->select(['id', 'version'])
            ->lazyById(200);

        foreach ($versions as $record) {
            $version = $record->version;

            $this->validateVersionNumber(
                $version
            );

            if (
                $highest === null
                || version_compare(
                    $version,
                    $highest,
                    '>'
                )
            ) {
                $highest = $version;
            }
        }

        return $highest;
    }

    /*
    |--------------------------------------------------------------------------
    | Suggested Next Version
    |--------------------------------------------------------------------------
    |
    | This is a suggestion only.
    |
    | Uniqueness must be checked again inside the
    | transaction when the version is created.
    |
    */

    public function suggestNextVersion(
        int $templateId,
        User $administrator,
        string $increment = self::VERSION_INCREMENT_PATCH
    ): string {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        WebsiteTemplate::query()
            ->findOrFail($templateId);

        if (
            !in_array(
                $increment,
                self::VERSION_INCREMENT_TYPES,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'increment' =>
                    'Invalid version increment type.',
            ]);
        }

        $highest = $this->findHighestVersionNumber(
            $templateId
        );

        if ($highest === null) {
            return self::INITIAL_VERSION;
        }

        return $this->incrementVersion(
            $highest,
            $increment
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Create Draft Version
    |--------------------------------------------------------------------------
    */

    public function createDraft(
        int $templateId,
        array $data,
        User $administrator
    ): WebsiteTemplateVersion {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $validated = $this->validateVersionData(
            $data
        );

        $this->validateConfigurationSize(
            $validated
        );

        $this->validatePreviewImage(
            $validated['preview_image'] ?? null
        );

        return DB::transaction(
            function () use (
                $templateId,
                $validated,
                $administrator
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $this->ensureVersionIsUnique(
                    $template->id,
                    $validated['version']
                );

                $this->validateDraftConfiguration(
                    $validated
                );

                return WebsiteTemplateVersion::query()
                    ->create(
                        array_merge(
                            $validated,
                            [
                                'website_template_id' =>
                                    $template->id,

                                'status' =>
                                    WebsiteTemplateVersion::STATUS_DRAFT,

                                'is_current' =>
                                    false,

                                'created_by' =>
                                    $administrator->id,

                                'published_by' =>
                                    null,

                                'published_at' =>
                                    null,

                                'deprecated_at' =>
                                    null,
                            ]
                        )
                    );
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Version
    |--------------------------------------------------------------------------
    |
    | Published and deprecated version configurations
    | cannot be modified through this operation.
    |
    */

    public function updateDraft(
        int $templateId,
        int $versionId,
        array $data,
        User $administrator
    ): WebsiteTemplateVersion {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $validated = $this->validateVersionData(
            $data,
            true
        );

        $this->validateConfigurationSize(
            $validated
        );

        if (
            array_key_exists(
                'preview_image',
                $validated
            )
        ) {
            $this->validatePreviewImage(
                $validated['preview_image']
            );
        }

        return DB::transaction(
            function () use (
                $templateId,
                $versionId,
                $validated
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $version = $this->lockVersion(
                    $templateId,
                    $versionId
                );

                $this->ensureVersionIsDraft(
                    $version
                );

                $this->ensureVersionIsUnused(
                    $version
                );

                if (
                    array_key_exists(
                        'version',
                        $validated
                    )
                ) {
                    $this->ensureVersionIsUnique(
                        $templateId,
                        $validated['version'],
                        $version->id
                    );
                }

                $version->fill(
                    $validated
                );

                $this->validateDraftConfiguration(
                    $version->only([
                        'version',
                        'renderer_key',
                        'default_settings',
                        'layout_configuration',
                        'supported_sections',
                        'supported_modules',
                        'compatibility',
                    ])
                );

                $version->save();

                return $version->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Duplicate Existing Version
    |--------------------------------------------------------------------------
    |
    | Creates a new independent draft from an existing
    | version.
    |
    | The original version remains unchanged.
    | Purchases, licences and assignments are not copied.
    |
    */

    public function duplicateVersion(
        int $templateId,
        int $sourceVersionId,
        User $administrator,
        ?string $newVersionNumber = null,
        string $increment = self::VERSION_INCREMENT_PATCH
    ): WebsiteTemplateVersion {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        return DB::transaction(
            function () use (
                $templateId,
                $sourceVersionId,
                $administrator,
                $newVersionNumber,
                $increment
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $source = $this->lockVersion(
                    $templateId,
                    $sourceVersionId
                );

                if ($newVersionNumber === null) {
                    $highest =
                        $this->findHighestVersionNumber(
                            $templateId
                        ) ?? $source->version;

                    $newVersionNumber =
                        $this->incrementVersion(
                            $highest,
                            $increment
                        );
                }

                $this->validateVersionNumber(
                    $newVersionNumber
                );

                $this->ensureVersionIsUnique(
                    $templateId,
                    $newVersionNumber
                );

                if (
                    !$this->isNewerVersion(
                        $newVersionNumber,
                        $source->version
                    )
                ) {
                    throw ValidationException::withMessages([
                        'version' =>
                            'The duplicated version must be newer than the source version.',
                    ]);
                }

                $data = [
                    'version' =>
                        $newVersionNumber,

                    'renderer_key' =>
                        $source->renderer_key,

                    'name' =>
                        $source->name,

                    'description' =>
                        $source->description,

                    'release_notes' =>
                        null,

                    'default_settings' =>
                        $source->default_settings,

                    'layout_configuration' =>
                        $source->layout_configuration,

                    'supported_sections' =>
                        $source->supported_sections,

                    'supported_modules' =>
                        $source->supported_modules,

                    'compatibility' =>
                        $source->compatibility,

                    'preview_image' =>
                        $source->preview_image,
                ];

                $validated =
                    $this->validateVersionData(
                        $data
                    );

                $this->validateConfigurationSize(
                    $validated
                );

                $this->validatePreviewImage(
                    $validated['preview_image']
                );

                $this->validateDraftConfiguration(
                    $validated
                );

                return WebsiteTemplateVersion::query()
                    ->create(
                        array_merge(
                            $validated,
                            [
                                'website_template_id' =>
                                    $templateId,

                                'status' =>
                                    WebsiteTemplateVersion::STATUS_DRAFT,

                                'is_current' =>
                                    false,

                                'created_by' =>
                                    $administrator->id,

                                'published_by' =>
                                    null,

                                'published_at' =>
                                    null,

                                'deprecated_at' =>
                                    null,
                            ]
                        )
                    );
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Current Version Retrieval
    |--------------------------------------------------------------------------
    |
    | Multiple current versions indicate inconsistent
    | database configuration.
    |
    | The service must not arbitrarily select one.
    |
    */

    public function getCurrentVersion(
        int $templateId
    ): ?WebsiteTemplateVersion {
        $versions = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->where('is_current', true)
            ->limit(2)
            ->get();

        if ($versions->count() !== 1) {
            return null;
        }

        $version = $versions->first();

        if (
            $version->status
                !== WebsiteTemplateVersion::STATUS_PUBLISHED
            || $version->published_at === null
            || $version->published_at->isFuture()
            || $version->deprecated_at !== null
            || !$version->hasSupportedRenderer()
        ) {
            return null;
        }

        return $version;
    }

    /*
    |--------------------------------------------------------------------------
    | Renderer Publication Readiness
    |--------------------------------------------------------------------------
    |
    | A recognised renderer identifier does not prove
    | that the corresponding Vue renderer is ready.
    |
    | Publication is therefore disabled until the
    | renderer has been explicitly approved through
    | server-side deployment configuration.
    |
    */

    public function isRendererReady(
        string $rendererKey
    ): bool {
        if (
            !in_array(
                $rendererKey,
                WebsiteTemplateVersion::RENDERERS,
                true
            )
        ) {
            return false;
        }

        $readyRenderers = config(
            'website_templates.ready_renderers',
            []
        );

        return is_array($readyRenderers)
            && in_array(
                $rendererKey,
                $readyRenderers,
                true
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Publication Validation
    |--------------------------------------------------------------------------
    |
    | Publication remains disabled until both the
    | renderer and configuration validation layer
    | have been implemented and approved.
    |
    */

    protected function ensureVersionCanBePublished(
        WebsiteTemplateVersion $version
    ): void {
        $this->ensureVersionIsDraft(
            $version
        );

        $this->ensureVersionIsUnused(
            $version
        );

        $this->validateVersionNumber(
            $version->version
        );

        if (!$version->hasSupportedRenderer()) {
            throw ValidationException::withMessages([
                'renderer_key' =>
                    'The selected renderer is not supported.',
            ]);
        }

        if (
            !$this->isRendererReady(
                $version->renderer_key
            )
        ) {
            throw ValidationException::withMessages([
                'renderer_key' =>
                    'The selected website renderer has not been approved for publication.',
            ]);
        }

        $this->validateConfigurationSize([
            'default_settings' =>
                $version->default_settings,

            'layout_configuration' =>
                $version->layout_configuration,

            'compatibility' =>
                $version->compatibility,
        ]);

        $this->validatePreviewImage(
            $version->preview_image
        );

        /*
        |--------------------------------------------------------------------------
        | Configuration Validation Integration
        |--------------------------------------------------------------------------
        |
        | This explicit protection will remain until
        | WebsiteTemplateConfigurationService has been
        | implemented and integrated.
        |
        */

        $definition = $this->configurationService
            ->validateVersionDefinition($version);

        $accessibility = $this->configurationService
            ->assessAccessibility(
                $version->renderer_key,
                $definition['effective_configuration']
            );

        if (!$accessibility['configuration_checks_passed']) {
            throw ValidationException::withMessages([
                'accessibility' => $accessibility['warnings'],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Final Publication Safety Protection
        |--------------------------------------------------------------------------
        |
        | Configuration validation alone does not establish
        | renderer security, media ownership, module entitlement
        | or production readiness.
        |
        */

        throw ValidationException::withMessages([
            'publication' =>
                'Publication remains disabled until renderer integration, security and release approval are complete.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent Version Downgrades
    |--------------------------------------------------------------------------
    |
    | New releases must be newer than previously
    | published releases, including deprecated releases.
    |
    */

    protected function ensurePublicationVersionIsNewer(
        WebsiteTemplateVersion $candidate
    ): void {
        $publishedVersions =
            WebsiteTemplateVersion::query()
                ->where(
                    'website_template_id',
                    $candidate->website_template_id
                )
                ->where(
                    'id',
                    '!=',
                    $candidate->id
                )
                ->whereNotNull('published_at')
                ->select(['id', 'version'])
                ->lazyById(200);

        foreach (
            $publishedVersions as $publishedVersion
        ) {
            if (
                !$this->isNewerVersion(
                    $candidate->version,
                    $publishedVersion->version
                )
            ) {
                throw ValidationException::withMessages([
                    'version' =>
                        'A new release must be newer than all previously published versions.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Current Version Consistency
    |--------------------------------------------------------------------------
    */

    protected function ensureCurrentVersionConsistency(
        int $templateId
    ): void {
        $currentVersions =
            WebsiteTemplateVersion::query()
                ->where(
                    'website_template_id',
                    $templateId
                )
                ->where('is_current', true)
                ->lockForUpdate()
                ->get();

        if ($currentVersions->count() > 1) {
            throw ValidationException::withMessages([
                'version' =>
                    'Multiple current versions exist. Administrative investigation is required.',
            ]);
        }

        if ($currentVersions->isEmpty()) {
            return;
        }

        $current = $currentVersions->first();

        if (
            $current->status
                !== WebsiteTemplateVersion::STATUS_PUBLISHED
            || $current->published_at === null
            || $current->published_at->isFuture()
            || $current->deprecated_at !== null
            || !$current->hasSupportedRenderer()
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'The existing current version has an inconsistent publication state.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Publish Draft Version
    |--------------------------------------------------------------------------
    |
    | Publication creates a new current release.
    |
    | Previously published versions remain available
    | to existing website assignments.
    |
    | This operation does not publish the parent
    | template catalogue record or change any business
    | website assignment.
    |
    */

    public function publishVersion(
        int $templateId,
        int $versionId,
        User $administrator
    ): WebsiteTemplateVersion {
        $this->authorise(
            $administrator,
            self::PERMISSION_PUBLISH
        );

        return DB::transaction(
            function () use (
                $templateId,
                $versionId,
                $administrator
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $version = $this->lockVersion(
                    $templateId,
                    $versionId
                );

                $this->ensureVersionCanBePublished(
                    $version
                );

                $this->ensurePublicationVersionIsNewer(
                    $version
                );

                $this->ensureCurrentVersionConsistency(
                    $templateId
                );

                /*
                |--------------------------------------------------------------------------
                | Retire Previous Current Version Flag
                |--------------------------------------------------------------------------
                |
                | Previous versions remain published.
                | Only their current-version flag changes.
                |
                */

                WebsiteTemplateVersion::query()
                    ->where(
                        'website_template_id',
                        $templateId
                    )
                    ->where('is_current', true)
                    ->where(
                        'id',
                        '!=',
                        $versionId
                    )
                    ->update([
                        'is_current' => false,
                    ]);

                /*
                |--------------------------------------------------------------------------
                | Publish New Current Version
                |--------------------------------------------------------------------------
                */

                $version->forceFill([
                    'status' =>
                        WebsiteTemplateVersion::STATUS_PUBLISHED,

                    'is_current' =>
                        true,

                    'published_by' =>
                        $administrator->id,

                    'published_at' =>
                        now(),

                    'deprecated_at' =>
                        null,
                ]);

                $version->save();

                return $version->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deprecate Published Version
    |--------------------------------------------------------------------------
    |
    | Deprecated versions cannot be selected for new
    | website assignments.
    |
    | Existing published websites may continue using
    | the version subject to valid licence entitlement.
    |
    | The current published version cannot be deprecated
    | until a replacement version has been published.
    |
    */

    public function deprecateVersion(
        int $templateId,
        int $versionId,
        User $administrator
    ): WebsiteTemplateVersion {
        $this->authorise(
            $administrator,
            self::PERMISSION_PUBLISH
        );

        return DB::transaction(
            function () use (
                $templateId,
                $versionId
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $version = $this->lockVersion(
                    $templateId,
                    $versionId
                );

                if (
                    $version->status
                        === WebsiteTemplateVersion::STATUS_DEPRECATED
                    && $version->deprecated_at !== null
                    && !$version->is_current
                ) {
                    return $version;
                }

                if (
                    $version->status
                        !== WebsiteTemplateVersion::STATUS_PUBLISHED
                    || $version->published_at === null
                    || $version->published_at->isFuture()
                    || $version->deprecated_at !== null
                ) {
                    throw ValidationException::withMessages([
                        'version' =>
                            'Only valid published versions can be deprecated.',
                    ]);
                }

                if ($version->is_current) {
                    throw ValidationException::withMessages([
                        'version' =>
                            'Publish a replacement version before deprecating the current version.',
                    ]);
                }

                $this->ensureCurrentVersionConsistency(
                    $templateId
                );

                if (
                    $this->getCurrentVersion(
                        $templateId
                    ) === null
                ) {
                    throw ValidationException::withMessages([
                        'version' =>
                            'A valid current replacement version is required.',
                    ]);
                }

                $version->forceFill([
                    'status' =>
                        WebsiteTemplateVersion::STATUS_DEPRECATED,

                    'is_current' =>
                        false,

                    'deprecated_at' =>
                        now(),
                ]);

                $version->save();

                return $version->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Version Usage Statistics
    |--------------------------------------------------------------------------
    |
    | Used by the administrative dashboard before
    | publication, deprecation and version upgrades.
    |
    */

    public function getVersionUsage(
        int $templateId,
        int $versionId,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $version = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->findOrFail($versionId);

        return [
            'website_template_id' =>
                $templateId,

            'website_template_version_id' =>
                $version->id,

            'version' =>
                $version->version,

            'status' =>
                $version->status,

            'is_current' =>
                (bool) $version->is_current,

            'total_purchase_records' =>
                $version->purchases()->count(),

            'total_assignments' =>
                $version->assignments()->count(),

            'draft_websites' =>
                $version->assignments()
                    ->where('environment', 'draft')
                    ->count(),

            'published_websites' =>
                $version->assignments()
                    ->where('environment', 'published')
                    ->count(),

            'affected_businesses' =>
                $version->assignments()
                    ->distinct()
                    ->count('store_id'),

            'published_at' =>
                $version->published_at?->toIso8601String(),

            'deprecated_at' =>
                $version->deprecated_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Version Lifecycle Statistics
    |--------------------------------------------------------------------------
    */

    public function getVersionStatistics(
        int $templateId,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        WebsiteTemplate::query()
            ->findOrFail($templateId);

        $query = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            );

        $statistics = (clone $query)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS draft_count',
                [
                    WebsiteTemplateVersion::STATUS_DRAFT,
                ]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS published_count',
                [
                    WebsiteTemplateVersion::STATUS_PUBLISHED,
                ]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS deprecated_count',
                [
                    WebsiteTemplateVersion::STATUS_DEPRECATED,
                ]
            )
            ->selectRaw(
                'SUM(CASE WHEN is_current = 1 THEN 1 ELSE 0 END) AS current_count'
            )
            ->first();

        $current = $this->getCurrentVersion(
            $templateId
        );

        return [
            'website_template_id' =>
                $templateId,

            'total_versions' =>
                (int) $statistics->total,

            'draft_versions' =>
                (int) $statistics->draft_count,

            'published_versions' =>
                (int) $statistics->published_count,

            'deprecated_versions' =>
                (int) $statistics->deprecated_count,

            'current_version_count' =>
                (int) $statistics->current_count,

            'current_version' =>
                $current?->version,

            'current_version_id' =>
                $current?->id,

            'has_current_version_conflict' =>
                (int) $statistics->current_count > 1,

            'has_invalid_current_version' =>
                (int) $statistics->current_count === 1
                && $current === null,

            'highest_registered_version' =>
                $this->findHighestVersionNumber(
                    $templateId
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Version Upgrade Information
    |--------------------------------------------------------------------------
    |
    | This operation identifies a potential upgrade.
    |
    | It does not authorise the upgrade, issue a licence
    | or modify a business website.
    |
    */

    public function getAvailableUpgrade(
        int $templateId,
        int $installedVersionId
    ): ?array {
        $installed = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereIn('status', [
                WebsiteTemplateVersion::STATUS_PUBLISHED,
                WebsiteTemplateVersion::STATUS_DEPRECATED,
            ])
            ->findOrFail($installedVersionId);

        $current = $this->getCurrentVersion(
            $templateId
        );

        if ($current === null) {
            return null;
        }

        if (
            !$this->isNewerVersion(
                $current->version,
                $installed->version
            )
        ) {
            return null;
        }

        $template = WebsiteTemplate::query()
            ->findOrFail($templateId);

        if (
            !$template->is_active
            || $template->status
                !== WebsiteTemplate::STATUS_PUBLISHED
            || $template->archived_at !== null
            || $template->published_at === null
            || $template->published_at->isFuture()
            || !$this->isRendererReady(
                $current->renderer_key
            )
        ) {
            return null;
        }

        return [
            'website_template_id' =>
                $templateId,

            'installed_version_id' =>
                $installed->id,

            'installed_version' =>
                $installed->version,

            'available_version_id' =>
                $current->id,

            'available_version' =>
                $current->version,

            'renderer_key' =>
                $current->renderer_key,

            'release_notes' =>
                $current->release_notes,

            'published_at' =>
                $current->published_at?->toIso8601String(),

            'requires_entitlement_validation' =>
                true,

            'requires_configuration_validation' =>
                true,

            'automatic_upgrade' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Version Snapshot
    |--------------------------------------------------------------------------
    |
    | Intended for authorised administrative audit
    | records and lifecycle diagnostics.
    |
    */

    public function getVersionSnapshot(
        int $templateId,
        int $versionId,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $version = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->findOrFail($versionId);

        return [
            'website_template_version_id' =>
                $version->id,

            'website_template_id' =>
                $version->website_template_id,

            'version' =>
                $version->version,

            'renderer_key' =>
                $version->renderer_key,

            'name' =>
                $version->name,

            'description' =>
                $version->description,

            'release_notes' =>
                $version->release_notes,

            'default_settings' =>
                $version->default_settings ?? [],

            'layout_configuration' =>
                $version->layout_configuration ?? [],

            'supported_sections' =>
                $version->supported_sections ?? [],

            'supported_modules' =>
                $version->supported_modules ?? [],

            'compatibility' =>
                $version->compatibility ?? [],

            'preview_image' =>
                $version->preview_image,

            'status' =>
                $version->status,

            'is_current' =>
                (bool) $version->is_current,

            'created_by' =>
                $version->created_by,

            'published_by' =>
                $version->published_by,

            'published_at' =>
                $version->published_at?->toIso8601String(),

            'deprecated_at' =>
                $version->deprecated_at?->toIso8601String(),

            'created_at' =>
                $version->created_at?->toIso8601String(),

            'updated_at' =>
                $version->updated_at?->toIso8601String(),

            'captured_at' =>
                now()->toIso8601String(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Validate Draft Configuration
    |--------------------------------------------------------------------------
    |
    | Validates proposed configuration without writing
    | to the database or changing existing websites.
    |
    */

    protected function validateDraftConfiguration(
        array $data
    ): array {
        $renderer = $data['renderer_key'] ?? '';

        $this->configurationService
            ->requireSupportedRenderer($renderer);

        $this->validateConfigurationSize($data);

        $candidate = new WebsiteTemplateVersion();

        $candidate->forceFill([
            'version' =>
                $data['version'] ?? self::INITIAL_VERSION,

            'renderer_key' =>
                $renderer,

            'default_settings' =>
                $data['default_settings'] ?? [],

            'layout_configuration' =>
                $data['layout_configuration'] ?? [],

            'supported_sections' =>
                $data['supported_sections'] ?? [],

            'supported_modules' =>
                $data['supported_modules'] ?? [],

            'compatibility' =>
                $data['compatibility'] ?? [],
        ]);

        $defaults = $candidate->default_settings ?? [];

        $rendererDefaults = $this->configurationService
            ->getDefaultConfiguration($renderer);

        /*
        | Prevent empty configuration objects from
        | replacing required renderer default settings.
        */

        $this->ensureConfigurationObjectShape(
            $rendererDefaults,
            $defaults
        );

        $definition = $this->configurationService
            ->validateVersionDefinition($candidate);

        $this->ensureEffectiveConfigurationShape(
            $rendererDefaults,
            $definition['effective_configuration']
        );

        return $definition;
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Object Shape Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureConfigurationObjectShape(
        array $defaults,
        array $configuration,
        string $prefix = 'default_settings'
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
                if (!is_array($effective[$key])) {
                    throw ValidationException::withMessages([
                        $prefix . '.' . $key =>
                            'An invalid configuration object was supplied.',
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
    | Administrative Configuration Report
    |--------------------------------------------------------------------------
    */

    public function getVersionConfigurationReport(
        int $templateId,
        int $versionId,
        User $administrator
    ): array {
        $version = $this->getVersion(
            $templateId,
            $versionId,
            $administrator
        );

        try {
            $definition = $this->validateDraftConfiguration(
                $version->only([
                    'version',
                    'renderer_key',
                    'default_settings',
                    'layout_configuration',
                    'supported_sections',
                    'supported_modules',
                    'compatibility',
                ])
            );

            $effective = $definition['effective_configuration'];

            $accessibility = $this->configurationService
                ->assessAccessibility(
                    $version->renderer_key,
                    $effective
                );

            return [
                'website_template_id' => $templateId,

                'website_template_version_id' => $version->id,

                'version' => $version->version,

                'renderer_key' => $version->renderer_key,

                'configuration_valid' => true,

                'configuration_fingerprint' =>
                    $this->configurationService
                        ->getConfigurationFingerprint($effective),

                'renderer_capabilities' =>
                    $this->configurationService
                        ->getRendererCapabilities(
                            $version->renderer_key
                        ),

                'effective_configuration' => $effective,

                'layout_configuration' =>
                    $definition['layout_configuration'],

                'compatibility' =>
                    $definition['compatibility'],

                'accessibility' => $accessibility,

                'renderer_ready' =>
                    $this->isRendererReady(
                        $version->renderer_key
                    ),

                'publication_authorised' => false,

                'errors' => [],
            ];

        } catch (ValidationException $exception) {
            return [
                'website_template_id' => $templateId,

                'website_template_version_id' => $version->id,

                'version' => $version->version,

                'renderer_key' => $version->renderer_key,

                'configuration_valid' => false,

                'configuration_fingerprint' => null,

                'effective_configuration' => null,

                'publication_authorised' => false,

                'errors' => $exception->errors(),
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Renderer Configuration Schema
    |--------------------------------------------------------------------------
    */

    public function getRendererConfigurationSchema(
        string $renderer,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        return $this->configurationService
            ->getEditorSchema($renderer);
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Version Compatibility Assessment
    |--------------------------------------------------------------------------
    */

    public function getVersionCompatibilityReport(
        int $templateId,
        int $sourceVersionId,
        int $targetVersionId,
        User $administrator,
        array $configuration = []
    ): array {
        $source = $this->getVersion(
            $templateId,
            $sourceVersionId,
            $administrator
        );

        $target = $this->getVersion(
            $templateId,
            $targetVersionId,
            $administrator
        );

        return $this->configurationService
            ->assessVersionCompatibility(
                $source,
                $target,
                $configuration
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Publication Readiness Report
    |--------------------------------------------------------------------------
    */

    public function getPublicationReadiness(
        int $templateId,
        int $versionId,
        User $administrator
    ): array {
        $version = $this->getVersion(
            $templateId,
            $versionId,
            $administrator
        );

        $report = $this->getVersionConfigurationReport(
            $templateId,
            $versionId,
            $administrator
        );

        $canPublish = Gate::forUser($administrator)
            ->allows(self::PERMISSION_PUBLISH);

        return [
            'website_template_id' => $templateId,

            'website_template_version_id' => $version->id,

            'version' => $version->version,

            'renderer_key' => $version->renderer_key,

            'administrator_has_publish_permission' =>
                $canPublish,

            'is_draft' =>
                $version->status
                    === WebsiteTemplateVersion::STATUS_DRAFT
                && $version->published_at === null
                && !$version->is_current,

            'is_unused' =>
                !$version->purchases()->exists()
                && !$version->assignments()->exists(),

            'configuration_valid' =>
                $report['configuration_valid'],

            'accessibility_checks_passed' =>
                $report['accessibility']['configuration_checks_passed']
                    ?? false,

            'renderer_ready' =>
                $this->isRendererReady(
                    $version->renderer_key
                ),

            'media_ownership_verified' => false,

            'module_entitlements_verified' => false,

            'frontend_security_verified' => false,

            'release_approval_complete' => false,

            'publication_enabled' => false,

            'can_publish' => false,

            'configuration_report' => $report,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Version Service Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getIntegrationReadiness(): array
    {
        return [
            'service' => self::class,

            'configuration_service_connected' => true,

            'draft_configuration_validation_implemented' => true,

            'renderer_schema_integration_implemented' => true,

            'configuration_reporting_implemented' => true,

            'configuration_fingerprinting_implemented' => true,

            'version_compatibility_reporting_implemented' => true,

            'accessibility_reporting_implemented' => true,

            'publication_readiness_reporting_implemented' => true,

            'existing_version_protection_preserved' => true,

            'existing_assignment_protection_preserved' => true,

            'administrative_permission_checks_preserved' => true,

            'automated_integration_tests_passed' => false,

            'publication_enabled' => false,

            'production_ready' => false,
        ];
    }

}
