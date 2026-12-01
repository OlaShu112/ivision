<?php

namespace App\Services;

use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplateVersion;
use App\Models\WebsiteTemplatePrice;
use App\Models\SubscriptionPlanTemplate;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebsiteTemplateCatalogueService
{
    /*
    |--------------------------------------------------------------------------
    | Official Website Template Identifiers
    |--------------------------------------------------------------------------
    */

    public const TEMPLATE_CLASSIC = 'ivision-classic';

    public const TEMPLATE_LUXE = 'ivision-luxe';

    public const TEMPLATE_CORPORATE = 'ivision-corporate';

    public const TEMPLATE_SERVICES = 'ivision-services';

    public const TEMPLATE_STUDIO = 'ivision-studio';
    
    public const TEMPLATE_PORTFOLIO = 'ivision-portfolio';

    public const OFFICIAL_TEMPLATES = [
        self::TEMPLATE_CLASSIC,
        self::TEMPLATE_LUXE,
        self::TEMPLATE_CORPORATE,
        self::TEMPLATE_SERVICES,
        self::TEMPLATE_STUDIO,
	self::TEMPLATE_PORTFOLIO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Catalogue Pricing Classifications
    |--------------------------------------------------------------------------
    */

    public const PRICING_FREE = 'free';

    public const PRICING_PREMIUM = 'premium';

    public const PRICING_UNAVAILABLE = 'unavailable';

    public const PRICING_CLASSIFICATIONS = [
        self::PRICING_FREE,
        self::PRICING_PREMIUM,
        self::PRICING_UNAVAILABLE,
    ];

    /*
    |--------------------------------------------------------------------------
    | Catalogue Sorting Options
    |--------------------------------------------------------------------------
    */

    public const SORT_RECOMMENDED = 'recommended';

    public const SORT_NAME_ASC = 'name_asc';

    public const SORT_NAME_DESC = 'name_desc';

    public const SORT_NEWEST = 'newest';

    public const SORT_OLDEST = 'oldest';

    public const SORT_OPTIONS = [
        self::SORT_RECOMMENDED,
        self::SORT_NAME_ASC,
        self::SORT_NAME_DESC,
        self::SORT_NEWEST,
        self::SORT_OLDEST,
    ];

    /*
    |--------------------------------------------------------------------------
    | Pagination Configuration
    |--------------------------------------------------------------------------
    */

    public const DEFAULT_PER_PAGE = 12;

    public const MAX_PER_PAGE = 100;

    /*
    |--------------------------------------------------------------------------
    | Official Template Definitions
    |--------------------------------------------------------------------------
    |
    | These definitions describe the intended IVISION
    | website designs.
    |
    | They do not automatically create database records,
    | assign prices or publish website templates.
    |
    */

    public function getOfficialTemplateDefinitions(): array
    {
        return [
            self::TEMPLATE_CLASSIC => [
                'name' => 'IVISION Classic',
                'slug' => self::TEMPLATE_CLASSIC,
                'renderer_key' => 'classic',
                'category' => 'commerce',
                'short_description' =>
                    'A versatile website design for online stores and independent businesses.',
                'preview_image' =>
                    '/images/templates/ivision-classic.png',
                'thumbnail_image' =>
                    '/images/templates/ivision-classic.png',
                'sort_order' => 10,
            ],

            self::TEMPLATE_LUXE => [
                'name' => 'IVISION Luxe',
                'slug' => self::TEMPLATE_LUXE,
                'renderer_key' => 'luxe',
                'category' => 'luxury',
                'short_description' =>
                    'An elegant website design for luxury brands, premium products and sophisticated businesses.',
                'preview_image' =>
                    '/images/templates/ivision-luxe.png',
                'thumbnail_image' =>
                    '/images/templates/ivision-luxe.png',
                'sort_order' => 20,
            ],

            self::TEMPLATE_CORPORATE => [
                'name' => 'IVISION Corporate',
                'slug' => self::TEMPLATE_CORPORATE,
                'renderer_key' => 'corporate',
                'category' => 'corporate',
                'short_description' =>
                    'A professional website design for companies, organisations and corporate services.',
                'preview_image' =>
                    '/images/templates/ivision-corporate.png',
                'thumbnail_image' =>
                    '/images/templates/ivision-corporate.png',
                'sort_order' => 30,
            ],

            self::TEMPLATE_SERVICES => [
                'name' => 'IVISION Services',
                'slug' => self::TEMPLATE_SERVICES,
                'renderer_key' => 'services',
                'category' => 'services',
                'short_description' =>
                    'A service-focused website design for professionals, consultants and appointment-based businesses.',
                'preview_image' =>
                    '/images/templates/ivision-services.png',
                'thumbnail_image' =>
                    '/images/templates/ivision-services.png',
                'sort_order' => 40,
            ],

            self::TEMPLATE_STUDIO => [
                'name' => 'IVISION Studio',
                'slug' => self::TEMPLATE_STUDIO,
                'renderer_key' => 'studio',
                'category' => 'creative',
                'short_description' =>
                    'A creative website design for portfolios, agencies, artists and digital professionals.',
                'preview_image' =>
                    '/images/templates/ivision-studio.png',
                'thumbnail_image' =>
                    '/images/templates/ivision-studio.png',
                'sort_order' => 50,
            ],

	    self::TEMPLATE_PORTFOLIO => [
    		'name' => 'IVISION Portfolio',
    		'slug' => self::TEMPLATE_PORTFOLIO,
   		 'renderer_key' => 'portfolio',
    		'category' => 'portfolio',
    		'short_description' =>
        		'A professional personal website design for showcasing experience, 		qualifications, skills, projects and achievements.',
    		'preview_image' =>
       		 '/images/templates/ivision-portfolio.png',
    		'thumbnail_image' =>
        	'/images/templates/ivision-portfolio.png',
    'sort_order' => 60,
	],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Official Template Helpers
    |--------------------------------------------------------------------------
    */

    public function isOfficialTemplate(
        string $slug
    ): bool {
        return in_array(
            $slug,
            self::OFFICIAL_TEMPLATES,
            true
        );
    }

    public function getOfficialTemplateDefinition(
        string $slug
    ): ?array {
        return $this->getOfficialTemplateDefinitions()[$slug]
            ?? null;
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Validation
    |--------------------------------------------------------------------------
    |
    | This validates the currency format only.
    | Supported payment currencies must additionally be
    | validated by the payment integration.
    |
    */

    protected function normaliseCurrency(
        string $currency
    ): string {
        $currency = strtolower(
            trim($currency)
        );

        if (
            preg_match('/^[a-z]{3}$/', $currency)
            !== 1
        ) {
            throw ValidationException::withMessages([
                'currency' =>
                    'A valid three-letter currency code is required.',
            ]);
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Catalogue Filter Validation
    |--------------------------------------------------------------------------
    */

    protected function validateFilters(
        array $filters
    ): array {
        return Validator::make(
            $filters,
            [
                'search' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'category' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'business_type' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'module' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'renderer' => [
                    'nullable',
                    'string',
                    Rule::in(
                        WebsiteTemplateVersion::RENDERERS
                    ),
                ],

                'featured' => [
                    'nullable',
                    'boolean',
                ],

                'pricing' => [
                    'nullable',
                    Rule::in(
                        self::PRICING_CLASSIFICATIONS
                    ),
                ],

                'sort' => [
                    'nullable',
                    Rule::in(self::SORT_OPTIONS),
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_PER_PAGE,
                ],
            ]
        )->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | Published Version Query
    |--------------------------------------------------------------------------
    */

    protected function applyPublishedVersionConditions(
        Builder $query,
        CarbonInterface $at
    ): Builder {
        return $query
            ->where('is_current', true)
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
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Pricing Query
    |--------------------------------------------------------------------------
    */

    protected function applyEffectivePriceConditions(
        Builder $query,
        string $currency,
        bool $livemode,
        CarbonInterface $at
    ): Builder {
        return $query
            ->where('currency', $currency)
            ->where('livemode', $livemode)
            ->where(
                'pricing_type',
                WebsiteTemplatePrice::TYPE_ONE_TIME
            )
            ->where('is_active', true)
            ->where(
                function (Builder $query) use ($at) {
                    $query
                        ->whereNull('starts_at')
                        ->orWhere('starts_at', '<=', $at);
                }
            )
            ->where(
                function (Builder $query) use ($at) {
                    $query
                        ->whereNull('ends_at')
                        ->orWhere('ends_at', '>', $at);
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Public Catalogue Query
    |--------------------------------------------------------------------------
    |
    | Only active, publicly visible and published
    | templates with a supported published version
    | may appear in the public catalogue.
    |
    */

    public function publicCatalogueQuery(
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return WebsiteTemplate::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->where(
                'status',
                WebsiteTemplate::STATUS_PUBLISHED
            )
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $at)
            ->whereNull('archived_at')
            ->whereHas(
                'versions',
                function (
                    Builder $query
                ) use ($at) {
                    $this->applyPublishedVersionConditions(
                        $query,
                        $at
                    );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Catalogue Search
    |--------------------------------------------------------------------------
    */

    protected function applySearch(
        Builder $query,
        ?string $search
    ): Builder {
        $search = trim($search ?? '');

        if ($search === '') {
            return $query;
        }

        $pattern = '%' . $search . '%';

        return $query->where(
            function (
                Builder $query
            ) use ($pattern) {
                $query
                    ->where('name', 'like', $pattern)
                    ->orWhere('slug', 'like', $pattern)
                    ->orWhere('category', 'like', $pattern)
                    ->orWhere(
                        'short_description',
                        'like',
                        $pattern
                    )
                    ->orWhere(
                        'description',
                        'like',
                        $pattern
                    );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Type Filtering
    |--------------------------------------------------------------------------
    */

    protected function applyBusinessTypeFilter(
        Builder $query,
        string $businessType
    ): Builder {
        return $query->where(
            function (
                Builder $query
            ) use ($businessType) {
                $query
                    ->whereNull(
                        'supported_business_types'
                    )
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

    /*
    |--------------------------------------------------------------------------
    | Module Compatibility Filtering
    |--------------------------------------------------------------------------
    |
    | Both the template and its current published
    | version must support the requested module.
    |
    */

    protected function applyModuleFilter(
        Builder $query,
        string $module,
        CarbonInterface $at
    ): Builder {
        return $query
            ->where(
                function (
                    Builder $query
                ) use ($module) {
                    $query
                        ->whereJsonContains(
                            'supported_modules',
                            $module
                        )
                        ->orWhereJsonContains(
                            'supported_modules',
                            'all'
                        );
                }
            )
            ->whereHas(
                'versions',
                function (
                    Builder $query
                ) use ($module, $at) {
                    $this->applyPublishedVersionConditions(
                        $query,
                        $at
                    );

                    $query->where(
                        function (
                            Builder $query
                        ) use ($module) {
                            $query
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
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Free Pricing Conditions
    |--------------------------------------------------------------------------
    |
    | A template is effectively free when its base
    | price is zero or a currently valid promotion
    | reduces the price to zero.
    |
    */

    protected function applyFreePriceConditions(
        Builder $query,
        CarbonInterface $at
    ): Builder {
        return $query->where(
            function (
                Builder $query
            ) use ($at) {
                $query
                    ->where('price_minor', 0)
                    ->orWhere(
                        function (
                            Builder $query
                        ) use ($at) {
                            $query
                                ->where('price_minor', '>', 0)
                                ->where('sale_price_minor', 0)
                                ->where(
                                    function (
                                        Builder $query
                                    ) use ($at) {
                                        $query
                                            ->whereNull(
                                                'sale_starts_at'
                                            )
                                            ->orWhere(
                                                'sale_starts_at',
                                                '<=',
                                                $at
                                            );
                                    }
                                )
                                ->where(
                                    function (
                                        Builder $query
                                    ) use ($at) {
                                        $query
                                            ->whereNull(
                                                'sale_ends_at'
                                            )
                                            ->orWhere(
                                                'sale_ends_at',
                                                '>',
                                                $at
                                            );
                                    }
                                );
                        }
                    );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Classification Filtering
    |--------------------------------------------------------------------------
    |
    | Templates with missing or conflicting effective
    | prices are classified as unavailable.
    |
    */

    protected function applyPricingFilter(
        Builder $query,
        string $classification,
        string $currency,
        bool $livemode,
        CarbonInterface $at
    ): Builder {
        $effective = function (
            Builder $priceQuery
        ) use ($currency, $livemode, $at) {
            $this->applyEffectivePriceConditions(
                $priceQuery,
                $currency,
                $livemode,
                $at
            );
        };

        $free = function (
            Builder $priceQuery
        ) use ($effective, $at) {
            $effective($priceQuery);

            $this->applyFreePriceConditions(
                $priceQuery,
                $at
            );
        };

        if (
            $classification
            === self::PRICING_UNAVAILABLE
        ) {
            return $query->where(
                function (
                    Builder $query
                ) use ($effective) {
                    $query
                        ->whereDoesntHave(
                            'prices',
                            $effective
                        )
                        ->orWhereHas(
                            'prices',
                            $effective,
                            '>',
                            1
                        );
                }
            );
        }

        $query->whereHas(
            'prices',
            $effective,
            '=',
            1
        );

        if (
            $classification
            === self::PRICING_FREE
        ) {
            return $query->whereHas(
                'prices',
                $free
            );
        }

        return $query->whereDoesntHave(
            'prices',
            $free
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Catalogue Sorting
    |--------------------------------------------------------------------------
    */

    protected function applySorting(
        Builder $query,
        string $sort
    ): Builder {
        return match ($sort) {
            self::SORT_NAME_ASC =>
                $query
                    ->orderBy('name')
                    ->orderBy('id'),

            self::SORT_NAME_DESC =>
                $query
                    ->orderByDesc('name')
                    ->orderByDesc('id'),

            self::SORT_NEWEST =>
                $query
                    ->orderByDesc('published_at')
                    ->orderByDesc('id'),

            self::SORT_OLDEST =>
                $query
                    ->orderBy('published_at')
                    ->orderBy('id'),

            default =>
                $query
                    ->orderByDesc('is_featured')
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->orderBy('id'),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Public Catalogue Retrieval
    |--------------------------------------------------------------------------
    */

    public function getPublicCatalogue(
        array $filters = [],
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): LengthAwarePaginator {
        $at ??= now();

        $currency = $this->normaliseCurrency(
            $currency
        );

        $filters = $this->validateFilters(
            $filters
        );

        $query = $this->publicCatalogueQuery(
            $at
        );

        $this->applySearch(
            $query,
            $filters['search'] ?? null
        );

        if (!empty($filters['category'])) {
            $query->where(
                'category',
                $filters['category']
            );
        }

        if (!empty($filters['business_type'])) {
            $this->applyBusinessTypeFilter(
                $query,
                $filters['business_type']
            );
        }

        if (!empty($filters['module'])) {
            $this->applyModuleFilter(
                $query,
                $filters['module'],
                $at
            );
        }

        if (!empty($filters['renderer'])) {
            $query->whereHas(
                'versions',
                function (
                    Builder $query
                ) use ($filters, $at) {
                    $this->applyPublishedVersionConditions(
                        $query,
                        $at
                    );

                    $query->where(
                        'renderer_key',
                        $filters['renderer']
                    );
                }
            );
        }

        if (isset($filters['featured'])) {
            $query->where(
                'is_featured',
                (bool) $filters['featured']
            );
        }

        if (!empty($filters['pricing'])) {
            $this->applyPricingFilter(
                $query,
                $filters['pricing'],
                $currency,
                $livemode,
                $at
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Eager Load Catalogue Information
        |--------------------------------------------------------------------------
        */

        $query->with([
            'versions' => function (
                Builder $query
            ) use ($at) {
                $this->applyPublishedVersionConditions(
                    $query,
                    $at
                );

                $query
                    ->orderByDesc('published_at')
                    ->orderByDesc('id');
            },

            'prices' => function (
                Builder $query
            ) use ($currency, $livemode, $at) {
                $this->applyEffectivePriceConditions(
                    $query,
                    $currency,
                    $livemode,
                    $at
                );

                $query->orderByDesc('id');
            },
        ]);

        $this->applySorting(
            $query,
            $filters['sort']
                ?? self::SORT_RECOMMENDED
        );

        $perPage = (int) (
            $filters['per_page']
                ?? self::DEFAULT_PER_PAGE
        );

        $catalogue = $query->paginate(
            $perPage
        );

        $catalogue->setCollection(
            $catalogue
                ->getCollection()
                ->map(
                    fn (WebsiteTemplate $template) =>
                        $this->formatCatalogueTemplate(
                            $template,
                            $currency,
                            $livemode,
                            $at
                        )
                )
        );

        return $catalogue;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Public Template
    |--------------------------------------------------------------------------
    */

    public function findPublicTemplate(
        string $slug,
        ?CarbonInterface $at = null
    ): WebsiteTemplate {
        return $this->publicCatalogueQuery($at)
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Public Template Details
    |--------------------------------------------------------------------------
    */

    public function getPublicTemplateDetails(
        string $slug,
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        $currency = $this->normaliseCurrency(
            $currency
        );

        $template = $this->findPublicTemplate(
            $slug,
            $at
        );

        $result = $this->formatCatalogueTemplate(
            $template,
            $currency,
            $livemode,
            $at
        );

        $result['description'] =
            $template->description;

        $result['supported_business_types'] =
            $template->supported_business_types;

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Current Published Version Retrieval
    |--------------------------------------------------------------------------
    |
    | Multiple current published versions indicate
    | inconsistent catalogue configuration.
    |
    | In that situation, no version is selected
    | automatically.
    |
    */

    public function getCurrentPublishedVersion(
        WebsiteTemplate $template,
        ?CarbonInterface $at = null
    ): ?WebsiteTemplateVersion {
        $at ??= now();

        $query = $template->versions();

        $this->applyPublishedVersionConditions(
            $query->getQuery(),
            $at
        );

        $versions = $query
            ->limit(2)
            ->get();

        if ($versions->count() !== 1) {
            return null;
        }

        return $versions->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Current Effective Pricing Retrieval
    |--------------------------------------------------------------------------
    |
    | Never select an arbitrary price when multiple
    | effective prices exist for the same currency
    | and payment environment.
    |
    */

    public function getCurrentPrice(
        WebsiteTemplate $template,
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): ?WebsiteTemplatePrice {
        $at ??= now();

        $currency = $this->normaliseCurrency(
            $currency
        );

        $query = $template->prices();

        $this->applyEffectivePriceConditions(
            $query->getQuery(),
            $currency,
            $livemode,
            $at
        );

        $prices = $query
            ->limit(2)
            ->get();

        if ($prices->count() !== 1) {
            return null;
        }

        return $prices->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Classification
    |--------------------------------------------------------------------------
    */

    public function getPricingClassification(
        ?WebsiteTemplatePrice $price,
        ?CarbonInterface $at = null
    ): string {
        $at ??= now();

        if (
            $price === null
            || !$price->isEffective($at)
        ) {
            return self::PRICING_UNAVAILABLE;
        }

        return $price->getEffectivePriceMinor($at) === 0
            ? self::PRICING_FREE
            : self::PRICING_PREMIUM;
    }

    /*
    |--------------------------------------------------------------------------
    | Public Pricing Representation
    |--------------------------------------------------------------------------
    |
    | Internal Stripe identifiers and administrative
    | information are deliberately excluded.
    |
    */

    public function formatPublicPricing(
        ?WebsiteTemplatePrice $price,
        string $currency = 'gbp',
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        $currency = $this->normaliseCurrency(
            $currency
        );

        if (
            $price === null
            || !$price->isEffective($at)
            || strtolower($price->currency) !== $currency
        ) {
            return [
                'classification' =>
                    self::PRICING_UNAVAILABLE,

                'currency' =>
                    $currency,

                'price_minor' =>
                    null,

                'sale_price_minor' =>
                    null,

                'effective_price_minor' =>
                    null,

                'formatted_price' =>
                    null,

                'formatted_effective_price' =>
                    null,

                'discount_minor' =>
                    null,

                'discount_percentage' =>
                    null,

                'is_free' =>
                    false,

                'is_on_sale' =>
                    false,

                'is_available' =>
                    false,

                'checkout_configured' =>
                    false,
            ];
        }

        $effectivePrice =
            $price->getEffectivePriceMinor($at);

        $onSale = $price->isOnSale($at);

        return [
            'classification' =>
                $this->getPricingClassification(
                    $price,
                    $at
                ),

            'currency' =>
                $price->currency,

            'pricing_type' =>
                $price->pricing_type,

            'price_minor' =>
                $price->price_minor,

            'sale_price_minor' =>
                $onSale
                    ? $price->sale_price_minor
                    : null,

            'effective_price_minor' =>
                $effectivePrice,

            'formatted_price' =>
                $price->getFormattedPrice(),

            'formatted_effective_price' =>
                $price->formatAmount(
                    $effectivePrice
                ),

            'discount_minor' =>
                $price->getDiscountMinor($at),

            'discount_percentage' =>
                $price->getDiscountPercentage($at),

            'is_free' =>
                $effectivePrice === 0,

            'is_on_sale' =>
                $onSale,

            'is_available' =>
                true,

            'checkout_configured' =>
                $effectivePrice > 0
                    && $price->getEffectiveStripePriceId($at)
                        !== null,

            'sale_ends_at' =>
                $onSale
                    ? $price->sale_ends_at?->toIso8601String()
                    : null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Public Version Representation
    |--------------------------------------------------------------------------
    */

    public function formatPublicVersion(
        ?WebsiteTemplateVersion $version
    ): ?array {
        if ($version === null) {
            return null;
        }

        return [
            'id' =>
                $version->id,

            'version' =>
                $version->version,

            'name' =>
                $version->name,

            'renderer_key' =>
                $version->renderer_key,

            'description' =>
                $version->description,

            'preview_image' =>
                $version->preview_image,

            'supported_sections' =>
                $version->supported_sections ?? [],

            'supported_modules' =>
                $version->supported_modules ?? [],

            'published_at' =>
                $version->published_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Public Catalogue Representation
    |--------------------------------------------------------------------------
    |
    | This representation exposes only explicitly
    | selected public catalogue attributes.
    |
    | It does not grant access to a template or
    | authorise a business to use a template.
    |
    */

    public function formatCatalogueTemplate(
        WebsiteTemplate $template,
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        $currency = $this->normaliseCurrency(
            $currency
        );

        /*
        |--------------------------------------------------------------------------
        | Reuse Eager Loaded Versions
        |--------------------------------------------------------------------------
        */

        if ($template->relationLoaded('versions')) {
            $versions = $template->versions
                ->filter(
                    fn (WebsiteTemplateVersion $version) =>
                        $version->is_current
                        && $version->status
                            === WebsiteTemplateVersion::STATUS_PUBLISHED
                        && $version->published_at !== null
                        && $version->published_at->lte($at)
                        && $version->deprecated_at === null
                        && in_array(
                            $version->renderer_key,
                            WebsiteTemplateVersion::RENDERERS,
                            true
                        )
                )
                ->values();

            $version = $versions->count() === 1
                ? $versions->first()
                : null;
        } else {
            $version = $this->getCurrentPublishedVersion(
                $template,
                $at
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Reuse Eager Loaded Pricing
        |--------------------------------------------------------------------------
        */

        if ($template->relationLoaded('prices')) {
            $prices = $template->prices
                ->filter(
                    fn (WebsiteTemplatePrice $price) =>
                        strtolower($price->currency)
                            === $currency
                        && $price->livemode === $livemode
                        && $price->pricing_type
                            === WebsiteTemplatePrice::TYPE_ONE_TIME
                        && $price->isEffective($at)
                )
                ->values();

            $price = $prices->count() === 1
                ? $prices->first()
                : null;
        } else {
            $price = $this->getCurrentPrice(
                $template,
                $currency,
                $livemode,
                $at
            );
        }

        $pricing = $this->formatPublicPricing(
            $price,
            $currency,
            $at
        );

        return [
            'id' =>
                $template->id,

            'name' =>
                $template->name,

            'slug' =>
                $template->slug,

            'category' =>
                $template->category,

            'short_description' =>
                $template->short_description,

            'preview_image' =>
                $template->preview_image,

            'thumbnail_image' =>
                $template->thumbnail_image,

            'demo_url' =>
                $template->demo_url,

            'features' =>
                $template->features ?? [],

            'supported_modules' =>
                $template->supported_modules ?? [],

            'supported_business_types' =>
                $template->supported_business_types,

            'is_featured' =>
                (bool) $template->is_featured,

            'is_default' =>
                (bool) $template->is_default,

            'is_official' =>
                $this->isOfficialTemplate(
                    $template->slug
                ),

            'version' =>
                $this->formatPublicVersion(
                    $version
                ),

            'pricing' =>
                $pricing,

            'is_available' =>
                $version !== null
                && $pricing['is_available'],

            'published_at' =>
                $template->published_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Featured Website Templates
    |--------------------------------------------------------------------------
    */

    public function getFeaturedTemplates(
        string $currency = 'gbp',
        bool $livemode = false,
        int $limit = 5
    ): Collection {
        $limit = max(
            1,
            min($limit, self::MAX_PER_PAGE)
        );

        return $this->getPublicCatalogue(
            [
                'featured' => true,
                'per_page' => $limit,
                'sort' => self::SORT_RECOMMENDED,
            ],
            $currency,
            $livemode
        )->getCollection();
    }

    /*
    |--------------------------------------------------------------------------
    | Public Template Categories
    |--------------------------------------------------------------------------
    */

    public function getPublicCategories(
        ?CarbonInterface $at = null
    ): Collection {
        return $this->publicCatalogueQuery($at)
            ->select('category')
            ->selectRaw('COUNT(*) AS template_count')
            ->groupBy('category')
            ->orderBy('category')
            ->get()
            ->map(
                fn ($category) => [
                    'category' =>
                        $category->category,

                    'template_count' =>
                        (int) $category->template_count,
                ]
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Default Website Template
    |--------------------------------------------------------------------------
    |
    | Returns a default catalogue candidate only.
    |
    | The entitlement and assignment services must
    | authorise its use before assigning it to a
    | business.
    |
    */

    public function getDefaultTemplate(
        ?string $businessType = null,
        ?CarbonInterface $at = null
    ): ?WebsiteTemplate {
        $at ??= now();

        $query = $this->publicCatalogueQuery($at)
            ->where('is_default', true);

        if (
            $businessType !== null
            && trim($businessType) !== ''
        ) {
            $this->applyBusinessTypeFilter(
                $query,
                $businessType
            );
        }

        $templates = $query
            ->limit(2)
            ->get();

        if ($templates->count() !== 1) {
            return null;
        }

        $template = $templates->first();

        if (
            $this->getCurrentPublishedVersion(
                $template,
                $at
            ) === null
        ) {
            return null;
        }

        return $template;
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Template Inclusion
    |--------------------------------------------------------------------------
    |
    | This checks whether a template is included in
    | a subscription plan's catalogue configuration.
    |
    | It does not verify that a business has paid
    | for or currently holds that subscription.
    |
    */

    public function isIncludedInPlan(
        int $templateId,
        int $subscriptionPlanId,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        return SubscriptionPlanTemplate::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->where(
                'subscription_plan_id',
                $subscriptionPlanId
            )
            ->where('is_included', true)
            ->where('is_active', true)
            ->where(
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->whereNull('starts_at')
                        ->orWhere(
                            'starts_at',
                            '<=',
                            $at
                        );
                }
            )
            ->where(
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>',
                            $at
                        );
                }
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Templates Included in a Subscription Plan
    |--------------------------------------------------------------------------
    */

    public function getIncludedTemplateIds(
        int $subscriptionPlanId,
        ?CarbonInterface $at = null
    ): Collection {
        $at ??= now();

        return SubscriptionPlanTemplate::query()
            ->where(
                'subscription_plan_id',
                $subscriptionPlanId
            )
            ->where('is_included', true)
            ->where('is_active', true)
            ->where(
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->whereNull('starts_at')
                        ->orWhere(
                            'starts_at',
                            '<=',
                            $at
                        );
                }
            )
            ->where(
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>',
                            $at
                        );
                }
            )
            ->pluck('website_template_id')
            ->map(
                fn ($id) => (int) $id
            )
            ->unique()
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Catalogue
    |--------------------------------------------------------------------------
    |
    | INTERNAL ADMINISTRATIVE USE ONLY.
    |
    | The calling controller must enforce platform
    | administrator permissions before calling
    | this method.
    |
    */

    public function getAdministrativeCatalogue(
        array $filters = []
    ): LengthAwarePaginator {
        $filters = Validator::make(
            $filters,
            [
                'search' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'category' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'status' => [
                    'nullable',
                    Rule::in(
                        WebsiteTemplate::STATUSES
                    ),
                ],

                'is_active' => [
                    'nullable',
                    'boolean',
                ],

                'is_public' => [
                    'nullable',
                    'boolean',
                ],

                'is_featured' => [
                    'nullable',
                    'boolean',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_PER_PAGE,
                ],
            ]
        )->validate();

        $query = WebsiteTemplate::query()
            ->withCount([
                'versions',
                'prices',
                'purchases',
                'licenses',
                'assignments',
            ]);

        $this->applySearch(
            $query,
            $filters['search'] ?? null
        );

        foreach (
            [
                'category',
                'status',
                'is_active',
                'is_public',
                'is_featured',
            ] as $field
        ) {
            if (isset($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        return $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(
                (int) (
                    $filters['per_page']
                        ?? self::DEFAULT_PER_PAGE
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Template Details
    |--------------------------------------------------------------------------
    |
    | INTERNAL ADMINISTRATIVE USE ONLY.
    |
    */

    public function getAdministrativeTemplate(
        int $templateId
    ): WebsiteTemplate {
        return WebsiteTemplate::query()
            ->withCount([
                'versions',
                'prices',
                'purchases',
                'licenses',
                'assignments',
            ])
            ->findOrFail($templateId);
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Catalogue Statistics
    |--------------------------------------------------------------------------
    |
    | INTERNAL ADMINISTRATIVE USE ONLY.
    |
    */

    public function getCatalogueStatistics(): array
    {
        $statistics = WebsiteTemplate::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS draft_count',
                [WebsiteTemplate::STATUS_DRAFT]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS published_count',
                [WebsiteTemplate::STATUS_PUBLISHED]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS archived_count',
                [WebsiteTemplate::STATUS_ARCHIVED]
            )
            ->selectRaw(
                'SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_count'
            )
            ->selectRaw(
                'SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) AS featured_count'
            )
            ->selectRaw(
                'SUM(CASE WHEN is_public = 1 THEN 1 ELSE 0 END) AS public_count'
            )
            ->first();

        return [
            'total_templates' =>
                (int) $statistics->total,

            'draft_templates' =>
                (int) $statistics->draft_count,

            'published_templates' =>
                (int) $statistics->published_count,

            'archived_templates' =>
                (int) $statistics->archived_count,

            'active_templates' =>
                (int) $statistics->active_count,

            'featured_templates' =>
                (int) $statistics->featured_count,

            'public_templates' =>
                (int) $statistics->public_count,

            'official_templates_registered' =>
                WebsiteTemplate::query()
                    ->whereIn(
                        'slug',
                        self::OFFICIAL_TEMPLATES
                    )
                    ->count(),

            'official_templates_expected' =>
                count(self::OFFICIAL_TEMPLATES),

            'catalogue_visible_templates' =>
                $this->publicCatalogueQuery()
                    ->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Official Template Registration Status
    |--------------------------------------------------------------------------
    |
    | Read-only diagnostic information.
    |
    | This method does not create missing templates.
    |
    */

    public function getOfficialTemplateRegistrationStatus(): array
    {
        $registered = WebsiteTemplate::query()
            ->whereIn(
                'slug',
                self::OFFICIAL_TEMPLATES
            )
            ->get()
            ->keyBy('slug');

        $results = [];

        foreach (
            $this->getOfficialTemplateDefinitions()
            as $slug => $definition
        ) {
            $template = $registered->get($slug);

            $results[] = [
                'name' =>
                    $definition['name'],

                'slug' =>
                    $slug,

                'renderer_key' =>
                    $definition['renderer_key'],

                'registered' =>
                    $template !== null,

                'database_id' =>
                    $template?->id,

                'status' =>
                    $template?->status,

                'is_active' =>
                    (bool) ($template?->is_active ?? false),

                'is_public' =>
                    (bool) ($template?->is_public ?? false),
            ];
        }

        return $results;
    }
}