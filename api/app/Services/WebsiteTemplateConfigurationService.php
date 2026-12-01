<?php

namespace App\Services;

use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplateVersion;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

use JsonException;

class WebsiteTemplateConfigurationService
{
    /*
    |--------------------------------------------------------------------------
    | Configuration Limits
    |--------------------------------------------------------------------------
    */

    public const SCHEMA_VERSION = 1;

    public const MAX_CONFIGURATION_BYTES = 262144;

    public const MAX_CONFIGURATION_DEPTH = 32;

    public const MAX_SECTIONS = 30;

    public const MAX_NAVIGATION_ITEMS = 30;

    public const MAX_TEXT_LENGTH = 5000;

    /*
    |--------------------------------------------------------------------------
    | Supported Renderers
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
    | Supported Website Modules
    |--------------------------------------------------------------------------
    |
    | These identify proposed website capabilities.
    |
    | Declaring a module here does not activate
    | the corresponding backend functionality.
    |
    */

    public const MODULES = [
        'commerce',
        'products',
        'categories',
        'checkout',
        'customer_accounts',
        'appointments',
        'services',
        'portfolio',
        'crm',
        'blog',
        'pages',
        'newsletter',
        'contact',
        'analytics',
        'ai_assistant',
        'automation',
        'payments',
    ];

    /*
    |--------------------------------------------------------------------------
    | Supported Website Sections
    |--------------------------------------------------------------------------
    */

    public const SECTIONS = [
        'announcement',
        'hero',
        'categories',
        'featured_products',
        'new_arrivals',
        'best_sellers',
        'collections',
        'promotional_banner',
        'about_business',
        'services',
        'appointments',
        'portfolio',
        'gallery',
        'testimonials',
        'team',
        'statistics',
        'partners',
        'pricing',
        'faq',
        'newsletter',
        'contact',
        'blog',
        'call_to_action',
    ];

    /*
    |--------------------------------------------------------------------------
    | Supported Typography
    |--------------------------------------------------------------------------
    */

    public const FONT_FAMILIES = [
        'Inter',
        'Roboto',
        'Open Sans',
        'Lato',
        'Montserrat',
        'Poppins',
        'Playfair Display',
        'Cormorant Garamond',
        'DM Sans',
        'Manrope',
        'Raleway',
        'Merriweather',
        'Source Sans 3',
        'Libre Baskerville',
        'Arial',
        'Georgia',
        'system-ui',
    ];

    /*
    |--------------------------------------------------------------------------
    | Supported Layout Options
    |--------------------------------------------------------------------------
    */

    public const HEADER_LAYOUTS = [
        'single_row',
        'double_row',
        'centred',
        'minimal',
        'transparent',
    ];

    public const FOOTER_LAYOUTS = [
        'standard',
        'classic',
        'minimal',
        'multi_column',
        'centred',
    ];

    public const HERO_LAYOUTS = [
        'full_width',
        'split',
        'centred',
        'minimal',
        'editorial',
    ];

    public const CONTENT_WIDTHS = [
        'narrow',
        'standard',
        'wide',
        'full',
    ];

    public const SPACING_OPTIONS = [
        'compact',
        'comfortable',
        'spacious',
    ];

    public const BUTTON_STYLES = [
        'square',
        'rounded',
        'pill',
    ];

    public const TEXT_ALIGNMENTS = [
        'left',
        'centre',
        'right',
    ];

    /*
    |--------------------------------------------------------------------------
    | Supported Configuration Keys
    |--------------------------------------------------------------------------
    */

    public const CONFIGURATION_KEYS = [
        'schema_version',
        'colours',
        'typography',
        'layout',
        'header',
        'footer',
        'hero',
        'announcement',
        'sections',
        'navigation',
        'responsive',
        'seo',
        'social_links',
        'contact',
        'modules',
        'accessibility',
    ];

    /*
    |--------------------------------------------------------------------------
    | Prohibited Configuration Keys
    |--------------------------------------------------------------------------
    |
    | Website configuration must never contain
    | executable code, credentials, permissions
    | or tenant ownership information.
    |
    */

    public const PROHIBITED_KEYS = [
        '__proto__',
        'prototype',
        'constructor',
        'script',
        'scripts',
        'javascript',
        'custom_javascript',
        'custom_html',
        'custom_css',
        'raw_html',
        'iframe',
        'eval',
        'onclick',
        'onload',
        'onerror',
        'srcdoc',
        'password',
        'secret',
        'secret_key',
        'api_key',
        'access_token',
        'refresh_token',
        'private_key',
        'stripe_secret',
        'store_id',
        'user_id',
        'owner_id',
        'license_id',
        'permissions',
        'role',
        'is_admin',
        'livemode',
    ];

    /*
    |--------------------------------------------------------------------------
    | Renderer Validation
    |--------------------------------------------------------------------------
    */

    public function isSupportedRenderer(
        string $renderer
    ): bool {
        return in_array(
            $renderer,
            self::RENDERERS,
            true
        );
    }

    public function requireSupportedRenderer(
        string $renderer
    ): void {
        if (!$this->isSupportedRenderer($renderer)) {
            throw ValidationException::withMessages([
                'renderer' =>
                    'The selected website renderer is not supported.',
            ]);
        }
    }

    public function getSupportedRenderers(): array
    {
        return self::RENDERERS;
    }

    public function getSupportedModules(): array
    {
        return self::MODULES;
    }

    public function getSupportedSections(): array
    {
        return self::SECTIONS;
    }

    public function getSupportedFonts(): array
    {
        return self::FONT_FAMILIES;
    }

    /*
    |--------------------------------------------------------------------------
    | Renderer Capabilities
    |--------------------------------------------------------------------------
    |
    | These are proposed configuration capabilities,
    | not confirmation that Vue renderers exist.
    |
    */

    public function getRendererCapabilities(
        string $renderer
    ): array {
        $this->requireSupportedRenderer(
            $renderer
        );

        return match ($renderer) {
            self::RENDERER_CLASSIC => [
                'name' => 'IVISION Classic',

                'sections' => [
                    'announcement',
                    'hero',
                    'categories',
                    'featured_products',
                    'new_arrivals',
                    'best_sellers',
                    'collections',
                    'promotional_banner',
                    'about_business',
                    'testimonials',
                    'newsletter',
                    'contact',
                    'faq',
                ],

                'modules' => [
                    'commerce',
                    'products',
                    'categories',
                    'checkout',
                    'customer_accounts',
                    'pages',
                    'newsletter',
                    'contact',
                    'analytics',
                    'payments',
                ],

                'header_layouts' => [
                    'single_row',
                    'double_row',
                    'centred',
                ],

                'footer_layouts' => [
                    'standard',
                    'classic',
                    'multi_column',
                    'minimal',
                ],

                'hero_layouts' => [
                    'full_width',
                    'split',
                    'centred',
                ],
            ],

            self::RENDERER_LUXE => [
                'name' => 'IVISION Luxe',

                'sections' => [
                    'announcement',
                    'hero',
                    'categories',
                    'featured_products',
                    'collections',
                    'new_arrivals',
                    'promotional_banner',
                    'about_business',
                    'gallery',
                    'testimonials',
                    'newsletter',
                    'contact',
                    'faq',
                ],

                'modules' => [
                    'commerce',
                    'products',
                    'categories',
                    'checkout',
                    'customer_accounts',
                    'pages',
                    'newsletter',
                    'contact',
                    'analytics',
                    'payments',
                ],

                'header_layouts' => [
                    'centred',
                    'single_row',
                    'minimal',
                    'transparent',
                ],

                'footer_layouts' => [
                    'minimal',
                    'centred',
                    'multi_column',
                ],

                'hero_layouts' => [
                    'editorial',
                    'full_width',
                    'split',
                    'centred',
                ],
            ],

            self::RENDERER_CORPORATE => [
                'name' => 'IVISION Corporate',

                'sections' => [
                    'announcement',
                    'hero',
                    'about_business',
                    'services',
                    'team',
                    'statistics',
                    'partners',
                    'testimonials',
                    'blog',
                    'faq',
                    'newsletter',
                    'contact',
                    'call_to_action',
                ],

                'modules' => [
                    'services',
                    'crm',
                    'pages',
                    'blog',
                    'newsletter',
                    'contact',
                    'analytics',
                    'ai_assistant',
                    'automation',
                ],

                'header_layouts' => [
                    'single_row',
                    'double_row',
                    'minimal',
                ],

                'footer_layouts' => [
                    'standard',
                    'multi_column',
                    'minimal',
                ],

                'hero_layouts' => [
                    'split',
                    'full_width',
                    'centred',
                ],
            ],

            self::RENDERER_SERVICES => [
                'name' => 'IVISION Services',

                'sections' => [
                    'announcement',
                    'hero',
                    'services',
                    'appointments',
                    'about_business',
                    'team',
                    'pricing',
                    'testimonials',
                    'gallery',
                    'faq',
                    'newsletter',
                    'contact',
                    'call_to_action',
                ],

                'modules' => [
                    'services',
                    'appointments',
                    'customer_accounts',
                    'crm',
                    'pages',
                    'newsletter',
                    'contact',
                    'analytics',
                    'payments',
                    'automation',
                ],

                'header_layouts' => [
                    'single_row',
                    'double_row',
                    'minimal',
                ],

                'footer_layouts' => [
                    'standard',
                    'multi_column',
                    'minimal',
                ],

                'hero_layouts' => [
                    'split',
                    'centred',
                    'full_width',
                ],
            ],

            self::RENDERER_STUDIO => [
                'name' => 'IVISION Studio',

                'sections' => [
                    'hero',
                    'portfolio',
                    'gallery',
                    'about_business',
                    'services',
                    'team',
                    'testimonials',
                    'blog',
                    'newsletter',
                    'contact',
                    'call_to_action',
                ],

                'modules' => [
                    'portfolio',
                    'services',
                    'pages',
                    'blog',
                    'newsletter',
                    'contact',
                    'analytics',
                ],

                'header_layouts' => [
                    'minimal',
                    'centred',
                    'transparent',
                    'single_row',
                ],

                'footer_layouts' => [
                    'minimal',
                    'centred',
                    'standard',
                ],

                'hero_layouts' => [
                    'editorial',
                    'minimal',
                    'full_width',
                    'split',
                ],
            ],

		self::RENDERER_PORTFOLIO => [
    		     'name' => 'IVISION Portfolio',

   		     'sections' => [
        		'hero',
       			 'about_business',
       			 'portfolio',
      			 'gallery',
       			 'services',
      			  'testimonials',
      			  'blog',
      			  'contact',
       			 'call_to_action',
    		],

    		     'modules' => [
        		'portfolio',
       			 'pages',
       			 'blog',
       			 'contact',
      			  'analytics',
    		],

   	             'header_layouts' => [
        		'single_row',
      			  'minimal',
       			 'centred',
   		 ],

    		     'footer_layouts' => [
       			 'standard',
        		'minimal',
        		'centred',
    		],

    		    'hero_layouts' => [
        		'split',
       			 'centred',
       			 'minimal',
    		],
	     ],
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Base Website Configuration
    |--------------------------------------------------------------------------
    */

    protected function getBaseConfiguration(): array
    {
        return [
            'schema_version' => self::SCHEMA_VERSION,

            'colours' => [
                'primary' => '#1A1A1A',
                'secondary' => '#666666',
                'accent' => '#2563EB',
                'background' => '#FFFFFF',
                'surface' => '#F5F5F5',
                'text' => '#1A1A1A',
                'muted_text' => '#666666',
                'border' => '#E5E5E5',
                'header' => '#FFFFFF',
                'header_text' => '#1A1A1A',
                'footer' => '#1A1A1A',
                'footer_text' => '#FFFFFF',
                'button' => '#1A1A1A',
                'button_text' => '#FFFFFF',
            ],

            'typography' => [
                'heading_font' => 'Inter',
                'body_font' => 'Inter',
                'base_font_size' => 16,
                'heading_weight' => 600,
                'body_weight' => 400,
                'line_height' => 1.6,
                'letter_spacing' => 0,
            ],

            'layout' => [
                'content_width' => 'standard',
                'spacing' => 'comfortable',
                'button_style' => 'rounded',
                'border_radius' => 8,
                'desktop_columns' => 4,
                'tablet_columns' => 2,
                'mobile_columns' => 1,
            ],

            'header' => [
                'layout' => 'single_row',
                'sticky' => true,
                'show_logo' => true,
                'show_business_name' => true,
                'show_search' => true,
                'show_account' => true,
                'show_cart' => true,
            ],

            'footer' => [
                'layout' => 'standard',
                'show_logo' => true,
                'show_business_name' => true,
                'show_social_links' => true,
                'show_contact_details' => true,
                'show_newsletter' => false,
                'show_payment_icons' => false,
                'description' => '',
            ],

            'hero' => [
                'enabled' => true,
                'layout' => 'full_width',
                'title' => '',
                'subtitle' => '',
                'image' => null,
                'image_alt' => '',
                'button_text' => '',
                'button_url' => null,
                'alignment' => 'centre',
                'overlay_opacity' => 0,
            ],

            'announcement' => [
                'enabled' => false,
                'text' => '',
                'background_colour' => '#1A1A1A',
                'text_colour' => '#FFFFFF',
                'link' => null,
            ],

            'sections' => [],

            'navigation' => [],

            'responsive' => [
                'mobile_navigation' => 'drawer',
                'mobile_hero_alignment' => 'centre',
                'hide_announcement_on_mobile' => false,
            ],

            'seo' => [
                'title' => '',
                'description' => '',
                'social_image' => null,
            ],

            'social_links' => [],

            'contact' => [
                'email' => null,
                'phone' => null,
                'address' => '',
            ],

            'modules' => [],

            'accessibility' => [
                'reduced_motion' => true,
                'visible_focus' => true,
                'skip_navigation' => true,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Default Section Definition
    |--------------------------------------------------------------------------
    */

    protected function makeSection(
        string $type,
        string $title,
        int $position
    ): array {
        return [
            'id' => $type,
            'type' => $type,
            'title' => $title,
            'enabled' => true,
            'sort_order' => $position,
            'settings' => [],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Renderer Default Configurations
    |--------------------------------------------------------------------------
    */

    public function getDefaultConfiguration(
        string $renderer
    ): array {
        $this->requireSupportedRenderer(
            $renderer
        );

        $base = $this->getBaseConfiguration();

        $overrides = match ($renderer) {
            self::RENDERER_CLASSIC => [
                'sections' => [
                    $this->makeSection(
                        'hero',
                        'Welcome',
                        10
                    ),
                    $this->makeSection(
                        'categories',
                        'Shop by category',
                        20
                    ),
                    $this->makeSection(
                        'featured_products',
                        'Featured products',
                        30
                    ),
                    $this->makeSection(
                        'about_business',
                        'About us',
                        40
                    ),
                ],
            ],

            self::RENDERER_LUXE => [
                'colours' => [
                    'primary' => '#171717',
                    'secondary' => '#756348',
                    'accent' => '#B59A67',
                    'background' => '#FAF8F4',
                    'surface' => '#F0EBE2',
                    'text' => '#171717',
                    'header' => '#171717',
                    'header_text' => '#FFFFFF',
                    'footer' => '#171717',
                    'button' => '#171717',
                ],

                'typography' => [
                    'heading_font' => 'Playfair Display',
                    'body_font' => 'DM Sans',
                    'heading_weight' => 500,
                ],

                'layout' => [
                    'spacing' => 'spacious',
                    'button_style' => 'square',
                    'border_radius' => 0,
                    'desktop_columns' => 3,
                ],

                'header' => [
                    'layout' => 'centred',
                ],

                'footer' => [
                    'layout' => 'minimal',
                ],

                'hero' => [
                    'layout' => 'editorial',
                    'alignment' => 'left',
                ],

                'sections' => [
                    $this->makeSection(
                        'hero',
                        'Discover our collection',
                        10
                    ),
                    $this->makeSection(
                        'collections',
                        'Our collections',
                        20
                    ),
                    $this->makeSection(
                        'featured_products',
                        'Discover more',
                        30
                    ),
                    $this->makeSection(
                        'about_business',
                        'Our story',
                        40
                    ),
                ],
            ],

            self::RENDERER_CORPORATE => [
                'colours' => [
                    'primary' => '#17365D',
                    'accent' => '#2563EB',
                    'button' => '#17365D',
                    'footer' => '#10243E',
                ],

                'typography' => [
                    'heading_font' => 'Manrope',
                    'body_font' => 'Inter',
                    'heading_weight' => 700,
                ],

                'header' => [
                    'show_cart' => false,
                    'show_account' => false,
                ],

                'footer' => [
                    'layout' => 'multi_column',
                ],

                'hero' => [
                    'layout' => 'split',
                    'alignment' => 'left',
                ],

                'sections' => [
                    $this->makeSection(
                        'hero',
                        'Welcome',
                        10
                    ),
                    $this->makeSection(
                        'about_business',
                        'About our business',
                        20
                    ),
                    $this->makeSection(
                        'services',
                        'Our solutions',
                        30
                    ),
                    $this->makeSection(
                        'team',
                        'Our team',
                        40
                    ),
                    $this->makeSection(
                        'contact',
                        'Contact us',
                        50
                    ),
                ],
            ],

            self::RENDERER_SERVICES => [
                'colours' => [
                    'primary' => '#115E59',
                    'accent' => '#0D9488',
                    'button' => '#115E59',
                    'footer' => '#134E4A',
                ],

                'typography' => [
                    'heading_font' => 'Poppins',
                    'body_font' => 'Open Sans',
                ],

                'header' => [
                    'show_cart' => false,
                ],

                'hero' => [
                    'layout' => 'split',
                    'alignment' => 'left',
                ],

                'sections' => [
                    $this->makeSection(
                        'hero',
                        'Welcome',
                        10
                    ),
                    $this->makeSection(
                        'services',
                        'Our services',
                        20
                    ),
                    $this->makeSection(
                        'about_business',
                        'About us',
                        30
                    ),
                    $this->makeSection(
                        'testimonials',
                        'Customer experiences',
                        40
                    ),
                    $this->makeSection(
                        'contact',
                        'Get in touch',
                        50
                    ),
                ],
            ],

            self::RENDERER_STUDIO => [
                'colours' => [
                    'primary' => '#222222',
                    'accent' => '#7C3AED',
                    'background' => '#F8F7F5',
                    'surface' => '#EFEEEB',
                    'button' => '#222222',
                ],

                'typography' => [
                    'heading_font' => 'DM Sans',
                    'body_font' => 'DM Sans',
                    'heading_weight' => 500,
                ],

                'layout' => [
                    'spacing' => 'spacious',
                    'content_width' => 'wide',
                    'border_radius' => 0,
                    'button_style' => 'square',
                    'desktop_columns' => 3,
                ],

                'header' => [
                    'layout' => 'minimal',
                    'show_cart' => false,
                    'show_account' => false,
                    'show_search' => false,
                ],

                'footer' => [
                    'layout' => 'minimal',
                ],

                'hero' => [
                    'layout' => 'editorial',
                    'alignment' => 'left',
                ],

                'sections' => [
                    $this->makeSection(
                        'hero',
                        'Welcome to our studio',
                        10
                    ),
                    $this->makeSection(
                        'portfolio',
                        'Selected work',
                        20
                    ),
                    $this->makeSection(
                        'gallery',
                        'Gallery',
                        30
                    ),
                    $this->makeSection(
                        'about_business',
                        'About the studio',
                        40
                    ),
                    $this->makeSection(
                        'contact',
                        'Work with us',
                        50
                    ),
                ],
            ],

            self::RENDERER_PORTFOLIO => [

                'colours' => [
                    'primary' => '#142033',
                    'secondary' => '#64748B',
                    'accent' => '#315FC5',
                    'background' => '#FFFFFF',
                    'surface' => '#F8FAFC',
                    'button' => '#142033',
                ],

                'layout' => [
                    'spacing' => 'spacious',
                    'content_width' => 'wide',
                    'border_radius' => 8,
                    'button_style' => 'rounded',
                    'desktop_columns' => 3,
                ],

                'header' => [
                    'layout' => 'single_row',
                    'show_cart' => false,
                    'show_account' => false,
                    'show_search' => false,
                ],

                'footer' => [
                    'layout' => 'minimal',
                ],

                'hero' => [
                    'layout' => 'split',
                    'alignment' => 'left',
                ],

                'sections' => [
                    $this->makeSection(
                        'hero',
                        'Welcome to my portfolio',
                        10
                    ),

                    $this->makeSection(
                        'about_business',
                        'About me',
                        20
                    ),

                    $this->makeSection(
                        'portfolio',
                        'Featured projects',
                        30
                    ),

                    $this->makeSection(
                        'services',
                        'Professional services',
                        40
                    ),

                    $this->makeSection(
                        'testimonials',
                        'Recommendations',
                        50
                    ),

                    $this->makeSection(
                        'blog',
                        'Articles and insights',
                        60
                    ),

                    $this->makeSection(
                        'contact',
                        'Get in touch',
                        70
                    ),
                ],

            ],
        };

        return $this->mergeConfiguration(
            $base,
            $overrides
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Structure Validation
    |--------------------------------------------------------------------------
    */

    public function validateStructure(
        array $configuration
    ): array {
        if (
            $configuration !== []
            && array_is_list($configuration)
        ) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'Configuration must be a structured object.',
            ]);
        }

        try {
            $encoded = json_encode(
                $configuration,
                JSON_THROW_ON_ERROR,
                self::MAX_CONFIGURATION_DEPTH
            );
        } catch (JsonException $exception) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'Configuration contains invalid JSON data.',
            ]);
        }

        if (
            strlen($encoded)
                > self::MAX_CONFIGURATION_BYTES
        ) {
            throw ValidationException::withMessages([
                'configuration' =>
                    'Configuration exceeds the permitted size.',
            ]);
        }

        $this->validateSafeValues(
            $configuration
        );

        return $configuration;
    }

    /*
    |--------------------------------------------------------------------------
    | Recursive Security Validation
    |--------------------------------------------------------------------------
    */

    protected function validateSafeValues(
        array $configuration,
        string $path = 'configuration'
    ): void {
        foreach ($configuration as $key => $value) {
            $currentPath = $path . '.' . $key;

            if (is_string($key)) {
                $normalisedKey = strtolower(
                    trim($key)
                );

                if (
                    in_array(
                        $normalisedKey,
                        self::PROHIBITED_KEYS,
                        true
                    )
                    || preg_match(
                        '/^on[a-z]+$/i',
                        $normalisedKey
                    )
                ) {
                    throw ValidationException::withMessages([
                        $currentPath =>
                            'This configuration property is prohibited.',
                    ]);
                }
            }

            if (is_array($value)) {
                $this->validateSafeValues(
                    $value,
                    $currentPath
                );

                continue;
            }

            if (
                !is_string($value)
                && !is_int($value)
                && !is_float($value)
                && !is_bool($value)
                && $value !== null
            ) {
                throw ValidationException::withMessages([
                    $currentPath =>
                        'Unsupported configuration value.',
                ]);
            }

            if (is_string($value)) {
                if (
                    mb_strlen($value)
                        > self::MAX_TEXT_LENGTH
                ) {
                    throw ValidationException::withMessages([
                        $currentPath =>
                            'The configuration text is too long.',
                    ]);
                }

                if (
                    preg_match(
                        '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
                        $value
                    )
                    || str_contains($value, '<')
                    || str_contains($value, '>')
                ) {
                    throw ValidationException::withMessages([
                        $currentPath =>
                            'Executable markup or invalid characters are not permitted.',
                    ]);
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Unknown Property Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureAllowedKeys(
        array $data,
        array $allowed,
        string $path
    ): void {
        foreach (array_keys($data) as $key) {
            if (!in_array($key, $allowed, true)) {
                throw ValidationException::withMessages([
                    $path . '.' . $key =>
                        'This configuration property is not supported.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Colour Validation
    |--------------------------------------------------------------------------
    */

    public function isValidColour(
        string $colour
    ): bool {
        return preg_match(
            '/^#[0-9a-fA-F]{6}$/D',
            $colour
        ) === 1;
    }

    public function normaliseColour(
        string $colour
    ): string {
        $colour = trim($colour);

        if (!$this->isValidColour($colour)) {
            throw ValidationException::withMessages([
                'colour' =>
                    'A valid six-digit hexadecimal colour is required.',
            ]);
        }

        return strtoupper($colour);
    }

    /*
    |--------------------------------------------------------------------------
    | Safe URL Validation
    |--------------------------------------------------------------------------
    |
    | URLs are validated for presentation only.
    |
    | This service does not download remote files.
    |
    */

    public function isSafeUrl(
        ?string $url,
        bool $allowRelative = true
    ): bool {
        if ($url === null || $url === '') {
            return true;
        }

        if (
            strlen($url) > 2048
            || preg_match('/[\x00-\x20\x7F]/', $url)
            || str_contains($url, '\\')
            || str_contains($url, '<')
            || str_contains($url, '>')
        ) {
            return false;
        }

        $decoded = rawurldecode($url);

        if (
            preg_match('/[\x00-\x20\x7F]/', $decoded)
            || str_contains($decoded, '\\')
            || str_contains($decoded, '<')
            || str_contains($decoded, '>')
            || str_contains($decoded, '%')
        ) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            if (!$allowRelative) {
                return false;
            }

            if (
                str_starts_with($decoded, '//')
                || preg_match(
                    '#(?:^|/)\.\.?(?:/|$|\?|\\#)#',
                    $decoded
                )
            ) {
                return false;
            }

            return true;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        if (
            $parts === false
            || strtolower($parts['scheme'] ?? '')
                !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return false;
        }

        return true;
    }

    protected function validateUrl(
        ?string $url,
        string $field,
        bool $allowRelative = true
    ): void {
        if (
            !$this->isSafeUrl(
                $url,
                $allowRelative
            )
        ) {
            throw ValidationException::withMessages([
                $field =>
                    'The supplied URL is not permitted.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Media Reference Validation
    |--------------------------------------------------------------------------
    |
    | Only raster image paths are accepted.
    |
    | Actual media ownership and file content must
    | be verified by the existing media service.
    |
    */

    public function isValidImageReference(
        ?string $image
    ): bool {
        if ($image === null || $image === '') {
            return true;
        }

        if (!$this->isSafeUrl($image)) {
            return false;
        }

        $path = parse_url(
            $image,
            PHP_URL_PATH
        );

        if (!is_string($path)) {
            return false;
        }

        if (
            !str_starts_with($image, '/images/')
            && !str_starts_with($image, '/storage/')
        ) {
            return false;
        }

        if (
            parse_url($image, PHP_URL_QUERY) !== null
            || parse_url($image, PHP_URL_FRAGMENT) !== null
        ) {
            return false;
        }

        return preg_match(
            '/\.(jpg|jpeg|png|webp|avif|gif)$/iD',
            $path
        ) === 1;
    }

    protected function validateImageReference(
        ?string $image,
        string $field
    ): void {
        if (
            !$this->isValidImageReference($image)
        ) {
            throw ValidationException::withMessages([
                $field =>
                    'A supported local image reference is required.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Validation Rules
    |--------------------------------------------------------------------------
    */

    protected function getValidationRules(): array
    {
        $colourRule = [
            'sometimes',
            'required',
            'string',
            'regex:/^#[0-9a-fA-F]{6}$/D',
        ];

        $booleanRule = [
            'sometimes',
            'required',
            'boolean',
        ];

        $rules = [
            'schema_version' => [
                'sometimes',
                'required',
                'integer',
                Rule::in([self::SCHEMA_VERSION]),
            ],

            'colours' => [
                'sometimes',
                'array:primary,secondary,accent,background,surface,text,muted_text,border,header,header_text,footer,footer_text,button,button_text',
            ],

            'typography' => [
                'sometimes',
                'array:heading_font,body_font,base_font_size,heading_weight,body_weight,line_height,letter_spacing',
            ],

            'typography.heading_font' => [
                'sometimes',
                'required',
                Rule::in(self::FONT_FAMILIES),
            ],

            'typography.body_font' => [
                'sometimes',
                'required',
                Rule::in(self::FONT_FAMILIES),
            ],

            'typography.base_font_size' => [
                'sometimes',
                'integer',
                'min:12',
                'max:24',
            ],

            'typography.heading_weight' => [
                'sometimes',
                'integer',
                Rule::in([
                    300, 400, 500, 600, 700, 800, 900,
                ]),
            ],

            'typography.body_weight' => [
                'sometimes',
                'integer',
                Rule::in([
                    300, 400, 500, 600, 700,
                ]),
            ],

            'typography.line_height' => [
                'sometimes',
                'numeric',
                'min:1.2',
                'max:2.5',
            ],

            'typography.letter_spacing' => [
                'sometimes',
                'numeric',
                'min:-1',
                'max:5',
            ],

            'layout' => [
                'sometimes',
                'array:content_width,spacing,button_style,border_radius,desktop_columns,tablet_columns,mobile_columns',
            ],

            'layout.content_width' => [
                'sometimes',
                Rule::in(self::CONTENT_WIDTHS),
            ],

            'layout.spacing' => [
                'sometimes',
                Rule::in(self::SPACING_OPTIONS),
            ],

            'layout.button_style' => [
                'sometimes',
                Rule::in(self::BUTTON_STYLES),
            ],

            'layout.border_radius' => [
                'sometimes',
                'integer',
                'min:0',
                'max:40',
            ],

            'layout.desktop_columns' => [
                'sometimes',
                'integer',
                'min:1',
                'max:6',
            ],

            'layout.tablet_columns' => [
                'sometimes',
                'integer',
                'min:1',
                'max:4',
            ],

            'layout.mobile_columns' => [
                'sometimes',
                'integer',
                'min:1',
                'max:2',
            ],

            'header' => [
                'sometimes',
                'array:layout,sticky,show_logo,show_business_name,show_search,show_account,show_cart',
            ],

            'header.layout' => [
                'sometimes',
                Rule::in(self::HEADER_LAYOUTS),
            ],

            'footer' => [
                'sometimes',
                'array:layout,show_logo,show_business_name,show_social_links,show_contact_details,show_newsletter,show_payment_icons,description',
            ],

            'footer.layout' => [
                'sometimes',
                Rule::in(self::FOOTER_LAYOUTS),
            ],

            'footer.description' => [
                'sometimes',
                'nullable',
                'string',
                'max:2000',
            ],

            'hero' => [
                'sometimes',
                'array:enabled,layout,title,subtitle,image,image_alt,button_text,button_url,alignment,overlay_opacity',
            ],

            'hero.layout' => [
                'sometimes',
                Rule::in(self::HERO_LAYOUTS),
            ],

            'hero.title' => [
                'sometimes',
                'nullable',
                'string',
                'max:200',
            ],

            'hero.subtitle' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],

            'hero.image' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],

            'hero.image_alt' => [
                'sometimes',
                'nullable',
                'string',
                'max:300',
            ],

            'hero.button_text' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'hero.button_url' => [
                'sometimes',
                'nullable',
                'string',
                'max:2048',
            ],

            'hero.alignment' => [
                'sometimes',
                Rule::in(self::TEXT_ALIGNMENTS),
            ],

            'hero.overlay_opacity' => [
                'sometimes',
                'numeric',
                'min:0',
                'max:0.9',
            ],

            'announcement' => [
                'sometimes',
                'array:enabled,text,background_colour,text_colour,link',
            ],

            'announcement.text' => [
                'sometimes',
                'nullable',
                'string',
                'max:300',
            ],

            'announcement.background_colour' =>
                $colourRule,

            'announcement.text_colour' =>
                $colourRule,

            'announcement.link' => [
                'sometimes',
                'nullable',
                'string',
                'max:2048',
            ],

            'sections' => [
                'sometimes',
                'array',
                'max:' . self::MAX_SECTIONS,
            ],

            'sections.*' => [
                'required',
                'array:id,type,title,enabled,sort_order,settings',
            ],

            'sections.*.id' => [
                'required',
                'string',
                'max:100',
                'distinct:strict',
                'regex:/^[a-zA-Z0-9_-]+$/D',
            ],

            'sections.*.type' => [
                'required',
                Rule::in(self::SECTIONS),
            ],

            'sections.*.title' => [
                'nullable',
                'string',
                'max:200',
            ],

            'sections.*.enabled' => [
                'required',
                'boolean',
            ],

            'sections.*.sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:10000',
            ],

            'sections.*.settings' => [
                'sometimes',
                'array:description,subtitle,image,image_alt,button_text,button_url,alignment,columns,limit,background_colour,text_colour',
            ],

            'sections.*.settings.description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'sections.*.settings.subtitle' => [
                'nullable',
                'string',
                'max:500',
            ],

            'sections.*.settings.image' => [
                'nullable',
                'string',
                'max:500',
            ],

            'sections.*.settings.image_alt' => [
                'nullable',
                'string',
                'max:300',
            ],

            'sections.*.settings.button_text' => [
                'nullable',
                'string',
                'max:100',
            ],

            'sections.*.settings.button_url' => [
                'nullable',
                'string',
                'max:2048',
            ],

            'sections.*.settings.alignment' => [
                Rule::in(self::TEXT_ALIGNMENTS),
            ],

            'sections.*.settings.columns' => [
                'integer',
                'min:1',
                'max:6',
            ],

            'sections.*.settings.limit' => [
                'integer',
                'min:1',
                'max:50',
            ],

            'sections.*.settings.background_colour' =>
                $colourRule,

            'sections.*.settings.text_colour' =>
                $colourRule,

            'navigation' => [
                'sometimes',
                'array',
                'max:' . self::MAX_NAVIGATION_ITEMS,
            ],

            'navigation.*' => [
                'required',
                'array:id,label,url,enabled,sort_order',
            ],

            'navigation.*.id' => [
                'required',
                'string',
                'max:100',
                'distinct:strict',
                'regex:/^[a-zA-Z0-9_-]+$/D',
            ],

            'navigation.*.label' => [
                'required',
                'string',
                'max:100',
            ],

            'navigation.*.url' => [
                'required',
                'string',
                'max:2048',
            ],

            'navigation.*.enabled' => [
                'required',
                'boolean',
            ],

            'navigation.*.sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:10000',
            ],

            'responsive' => [
                'sometimes',
                'array:mobile_navigation,mobile_hero_alignment,hide_announcement_on_mobile',
            ],

            'responsive.mobile_navigation' => [
                'sometimes',
                Rule::in([
                    'drawer',
                    'dropdown',
                    'fullscreen',
                ]),
            ],

            'responsive.mobile_hero_alignment' => [
                'sometimes',
                Rule::in(self::TEXT_ALIGNMENTS),
            ],

            'seo' => [
                'sometimes',
                'array:title,description,social_image',
            ],

            'seo.title' => [
                'nullable',
                'string',
                'max:150',
            ],

            'seo.description' => [
                'nullable',
                'string',
                'max:320',
            ],

            'seo.social_image' => [
                'nullable',
                'string',
                'max:500',
            ],

            'social_links' => [
                'sometimes',
                'array:facebook,instagram,x,tiktok,linkedin,youtube,pinterest',
            ],

            'social_links.*' => [
                'nullable',
                'string',
                'max:2048',
            ],

            'contact' => [
                'sometimes',
                'array:email,phone,address',
            ],

            'contact.email' => [
                'nullable',
                'email:rfc',
                'max:254',
            ],

            'contact.phone' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^[0-9+().\s-]+$/D',
            ],

            'contact.address' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'modules' => [
                'sometimes',
                'array',
                'max:' . count(self::MODULES),
            ],

            'modules.*' => [
                'required',
                'string',
                'distinct:strict',
                Rule::in(self::MODULES),
            ],

            'accessibility' => [
                'sometimes',
                'array:reduced_motion,visible_focus,skip_navigation',
            ],
        ];

        foreach (
            [
                'primary',
                'secondary',
                'accent',
                'background',
                'surface',
                'text',
                'muted_text',
                'border',
                'header',
                'header_text',
                'footer',
                'footer_text',
                'button',
                'button_text',
            ] as $colour
        ) {
            $rules['colours.' . $colour] =
                $colourRule;
        }

        foreach (
            [
                'header.sticky',
                'header.show_logo',
                'header.show_business_name',
                'header.show_search',
                'header.show_account',
                'header.show_cart',
                'footer.show_logo',
                'footer.show_business_name',
                'footer.show_social_links',
                'footer.show_contact_details',
                'footer.show_newsletter',
                'footer.show_payment_icons',
                'hero.enabled',
                'announcement.enabled',
                'responsive.hide_announcement_on_mobile',
                'accessibility.reduced_motion',
                'accessibility.visible_focus',
                'accessibility.skip_navigation',
            ] as $field
        ) {
            $rules[$field] = $booleanRule;
        }

        return $rules;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Renderer-Specific Layouts
    |--------------------------------------------------------------------------
    */

    protected function validateRendererLayouts(
        string $renderer,
        array $configuration
    ): void {
        $capabilities =
            $this->getRendererCapabilities(
                $renderer
            );

        $layouts = [
            'header' => 'header_layouts',
            'footer' => 'footer_layouts',
            'hero' => 'hero_layouts',
        ];

        foreach ($layouts as $section => $key) {
            $layout =
                $configuration[$section]['layout']
                    ?? null;

            if (
                $layout !== null
                && !in_array(
                    $layout,
                    $capabilities[$key],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    $section . '.layout' =>
                        'This layout is not supported by the selected renderer.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Renderer Sections
    |--------------------------------------------------------------------------
    */

    protected function validateRendererSections(
        string $renderer,
        array $configuration
    ): void {
        $capabilities =
            $this->getRendererCapabilities(
                $renderer
            );

        $sections =
            $configuration['sections'] ?? [];

        if (!array_is_list($sections)) {
            throw ValidationException::withMessages([
                'sections' =>
                    'Website sections must be supplied as an ordered list.',
            ]);
        }

        foreach ($sections as $index => $section) {
            if (
                !in_array(
                    $section['type'],
                    $capabilities['sections'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'sections.' . $index . '.type' =>
                        'This section is not supported by the selected renderer.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Renderer Modules
    |--------------------------------------------------------------------------
    */

    protected function validateRendererModules(
        string $renderer,
        array $configuration
    ): void {
        $capabilities =
            $this->getRendererCapabilities(
                $renderer
            );

        $modules =
            $configuration['modules'] ?? [];

        if (!array_is_list($modules)) {
            throw ValidationException::withMessages([
                'modules' =>
                    'Website modules must be supplied as a list.',
            ]);
        }

        foreach ($modules as $index => $module) {
            if (
                !in_array(
                    $module,
                    $capabilities['modules'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'modules.' . $index =>
                        'This module is not supported by the selected renderer.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Navigation and Media
    |--------------------------------------------------------------------------
    */

    protected function validateReferences(
        array $configuration
    ): void {
        $this->validateUrl(
            $configuration['hero']['button_url']
                ?? null,
            'hero.button_url'
        );

        $this->validateUrl(
            $configuration['announcement']['link']
                ?? null,
            'announcement.link'
        );

        $this->validateImageReference(
            $configuration['hero']['image']
                ?? null,
            'hero.image'
        );

        $this->validateImageReference(
            $configuration['seo']['social_image']
                ?? null,
            'seo.social_image'
        );

        $navigation =
            $configuration['navigation'] ?? [];

        if (!array_is_list($navigation)) {
            throw ValidationException::withMessages([
                'navigation' =>
                    'Navigation must be supplied as an ordered list.',
            ]);
        }

        foreach ($navigation as $index => $item) {
            $this->validateUrl(
                $item['url'],
                'navigation.' . $index . '.url'
            );
        }

        foreach (
            $configuration['social_links'] ?? []
            as $platform => $url
        ) {
            $this->validateUrl(
                $url,
                'social_links.' . $platform,
                false
            );
        }

        foreach (
            $configuration['sections'] ?? []
            as $index => $section
        ) {
            $settings =
                $section['settings'] ?? [];

            $this->validateImageReference(
                $settings['image'] ?? null,
                'sections.' . $index . '.settings.image'
            );

            $this->validateUrl(
                $settings['button_url'] ?? null,
                'sections.' . $index . '.settings.button_url'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Accessibility Protection
    |--------------------------------------------------------------------------
    */

    protected function validateAccessibility(
        array $configuration
    ): void {
        $accessibility =
            $configuration['accessibility'] ?? [];

        foreach (
            [
                'visible_focus',
                'skip_navigation',
            ] as $key
        ) {
            if (
                array_key_exists(
                    $key,
                    $accessibility
                )
                && !(bool) $accessibility[$key]
            ) {
                throw ValidationException::withMessages([
                    'accessibility.' . $key =>
                        'This accessibility safeguard cannot be disabled.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Configuration
    |--------------------------------------------------------------------------
    */

    public function validateConfiguration(
        string $renderer,
        array $configuration
    ): array {
        $this->requireSupportedRenderer(
            $renderer
        );

        $this->validateStructure(
            $configuration
        );

        $this->ensureAllowedKeys(
            $configuration,
            self::CONFIGURATION_KEYS,
            'configuration'
        );

        $validated = Validator::make(
            $configuration,
            $this->getValidationRules()
        )->validate();

        $this->validateRendererLayouts(
            $renderer,
            $validated
        );

        $this->validateRendererSections(
            $renderer,
            $validated
        );

        $this->validateRendererModules(
            $renderer,
            $validated
        );

        $this->validateReferences(
            $validated
        );

        $this->validateAccessibility(
            $validated
        );

        return $this->normaliseConfiguration(
            $validated
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Normalisation
    |--------------------------------------------------------------------------
    */

    public function normaliseConfiguration(
        array $configuration
    ): array {
        if (isset($configuration['schema_version'])) {
            $configuration['schema_version'] =
                (int) $configuration['schema_version'];
        }

        foreach (
            $configuration['colours'] ?? []
            as $key => $colour
        ) {
            $configuration['colours'][$key] =
                $this->normaliseColour(
                    $colour
                );
        }

        foreach (
            [
                'base_font_size',
                'heading_weight',
                'body_weight',
            ] as $key
        ) {
            if (
                isset(
                    $configuration['typography'][$key]
                )
            ) {
                $configuration['typography'][$key] =
                    (int) $configuration['typography'][$key];
            }
        }

        foreach (
            [
                'line_height',
                'letter_spacing',
            ] as $key
        ) {
            if (
                isset(
                    $configuration['typography'][$key]
                )
            ) {
                $configuration['typography'][$key] =
                    (float) $configuration['typography'][$key];
            }
        }

        foreach (
            [
                'border_radius',
                'desktop_columns',
                'tablet_columns',
                'mobile_columns',
            ] as $key
        ) {
            if (
                isset(
                    $configuration['layout'][$key]
                )
            ) {
                $configuration['layout'][$key] =
                    (int) $configuration['layout'][$key];
            }
        }

        $booleanGroups = [
            'header' => [
                'sticky',
                'show_logo',
                'show_business_name',
                'show_search',
                'show_account',
                'show_cart',
            ],

            'footer' => [
                'show_logo',
                'show_business_name',
                'show_social_links',
                'show_contact_details',
                'show_newsletter',
                'show_payment_icons',
            ],

            'hero' => [
                'enabled',
            ],

            'announcement' => [
                'enabled',
            ],

            'responsive' => [
                'hide_announcement_on_mobile',
            ],

            'accessibility' => [
                'reduced_motion',
                'visible_focus',
                'skip_navigation',
            ],
        ];

        foreach ($booleanGroups as $group => $keys) {
            foreach ($keys as $key) {
                if (
                    isset(
                        $configuration[$group][$key]
                    )
                ) {
                    $configuration[$group][$key] =
                        (bool) $configuration[$group][$key];
                }
            }
        }

        if (
            isset(
                $configuration['hero']['overlay_opacity']
            )
        ) {
            $configuration['hero']['overlay_opacity'] =
                (float) $configuration['hero']['overlay_opacity'];
        }

        foreach (
            [
                'background_colour',
                'text_colour',
            ] as $key
        ) {
            if (
                isset(
                    $configuration['announcement'][$key]
                )
            ) {
                $configuration['announcement'][$key] =
                    $this->normaliseColour(
                        $configuration['announcement'][$key]
                    );
            }
        }

        foreach (
            ['sections', 'navigation']
            as $group
        ) {
            if (!isset($configuration[$group])) {
                continue;
            }

            foreach (
                $configuration[$group]
                as $index => $item
            ) {
                $item['enabled'] =
                    (bool) $item['enabled'];

                $item['sort_order'] =
                    (int) $item['sort_order'];

                if (isset($item['settings'])) {
                    foreach (
                        ['columns', 'limit']
                        as $key
                    ) {
                        if (
                            isset(
                                $item['settings'][$key]
                            )
                        ) {
                            $item['settings'][$key] =
                                (int) $item['settings'][$key];
                        }
                    }

                    foreach (
                        [
                            'background_colour',
                            'text_colour',
                        ] as $key
                    ) {
                        if (
                            isset(
                                $item['settings'][$key]
                            )
                        ) {
                            $item['settings'][$key] =
                                $this->normaliseColour(
                                    $item['settings'][$key]
                                );
                        }
                    }
                }

                $configuration[$group][$index] =
                    $item;
            }

            usort(
                $configuration[$group],
                static fn (
                    array $first,
                    array $second
                ): int =>
                    $first['sort_order']
                        <=> $second['sort_order']
            );
        }

        return $configuration;
    }

    /*
    |--------------------------------------------------------------------------
    | Secure Configuration Merging
    |--------------------------------------------------------------------------
    |
    | Associative objects are merged recursively.
    |
    | Ordered lists are replaced as complete lists.
    |
    | This prevents duplicate navigation entries
    | and duplicate website sections.
    |
    */

    public function mergeConfiguration(
        array $base,
        array $overrides
    ): array {
        $this->validateStructure($base);

        $this->validateStructure($overrides);

        $merged = $this->mergeValues(
            $base,
            $overrides
        );

        return $this->validateStructure(
            $merged
        );
    }

    protected function mergeValues(
        array $base,
        array $overrides
    ): array {
        foreach ($overrides as $key => $value) {
            if (
                is_array($value)
                && isset($base[$key])
                && is_array($base[$key])
                && $value !== []
                && !array_is_list($value)
                && !array_is_list($base[$key])
            ) {
                $base[$key] = $this->mergeValues(
                    $base[$key],
                    $value
                );

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Configuration
    |--------------------------------------------------------------------------
    */

    public function buildEffectiveConfiguration(
        string $renderer,
        array $versionDefaults = [],
        array $customConfiguration = []
    ): array {
        $defaults =
            $this->getDefaultConfiguration(
                $renderer
            );

        $validatedDefaults =
            $this->validateConfiguration(
                $renderer,
                $versionDefaults
            );

        $validatedCustom =
            $this->validateConfiguration(
                $renderer,
                $customConfiguration
            );

        $effective =
            $this->mergeConfiguration(
                $defaults,
                $validatedDefaults
            );

        $effective =
            $this->mergeConfiguration(
                $effective,
                $validatedCustom
            );

        return $this->validateConfiguration(
            $renderer,
            $effective
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Version Capability Validation
    |--------------------------------------------------------------------------
    */

    protected function validateVersionCapabilities(
        WebsiteTemplateVersion $version
    ): void {
        $capabilities =
            $this->getRendererCapabilities(
                $version->renderer_key
            );

        foreach (
            [
                'supported_sections' => 'sections',
                'supported_modules' => 'modules',
            ] as $attribute => $key
        ) {
            $values =
                $version->{$attribute} ?? [];

            if (
                !is_array($values)
                || !array_is_list($values)
            ) {
                throw ValidationException::withMessages([
                    $attribute =>
                        'Version capabilities must be supplied as a list.',
                ]);
            }

            foreach ($values as $value) {
                if (
                    !is_string($value)
                    || !in_array(
                        $value,
                        $capabilities[$key],
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        $attribute =>
                            'The version declares an unsupported capability.',
                    ]);
                }
            }

            if (
                count($values)
                !== count(array_unique($values))
            ) {
                throw ValidationException::withMessages([
                    $attribute =>
                        'Duplicate capabilities are not permitted.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Configuration Against Version
    |--------------------------------------------------------------------------
    */

    public function validateForVersion(
        WebsiteTemplateVersion $version,
        array $configuration
    ): array {
        $this->validateVersionCapabilities(
            $version
        );

        $validated =
            $this->validateConfiguration(
                $version->renderer_key,
                $configuration
            );

        $supportedSections =
            $version->supported_sections ?? [];

        $supportedModules =
            $version->supported_modules ?? [];

        foreach (
            $validated['sections'] ?? []
            as $index => $section
        ) {
            if (
                !in_array(
                    $section['type'],
                    $supportedSections,
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'sections.' . $index =>
                        'This section is not declared by the selected template version.',
                ]);
            }
        }

        foreach (
            $validated['modules'] ?? []
            as $index => $module
        ) {
            if (
                !in_array(
                    $module,
                    $supportedModules,
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'modules.' . $index =>
                        'This module is not declared by the selected template version.',
                ]);
            }
        }

        return $validated;
    }

    /*
    |--------------------------------------------------------------------------
    | Build Version Configuration
    |--------------------------------------------------------------------------
    */

    public function buildVersionConfiguration(
        WebsiteTemplateVersion $version,
        array $customConfiguration = []
    ): array {
        $this->validateForVersion(
            $version,
            $customConfiguration
        );

        $effective =
            $this->buildEffectiveConfiguration(
                $version->renderer_key,
                $version->default_settings ?? [],
                $customConfiguration
            );

        return $this->validateForVersion(
            $version,
            $effective
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Layout Configuration Validation
    |--------------------------------------------------------------------------
    |
    | Renderer layout metadata is intentionally
    | restricted to declarative configuration.
    |
    */

    public function validateLayoutConfiguration(
        string $renderer,
        array $layout
    ): array {
        $this->requireSupportedRenderer(
            $renderer
        );

        $this->validateStructure($layout);

        $this->ensureAllowedKeys(
            $layout,
            [
                'header',
                'footer',
                'hero',
                'content_width',
                'spacing',
            ],
            'layout_configuration'
        );

        $capabilities =
            $this->getRendererCapabilities(
                $renderer
            );

        return Validator::make(
            $layout,
            [
                'header' => [
                    'sometimes',
                    Rule::in(
                        $capabilities['header_layouts']
                    ),
                ],

                'footer' => [
                    'sometimes',
                    Rule::in(
                        $capabilities['footer_layouts']
                    ),
                ],

                'hero' => [
                    'sometimes',
                    Rule::in(
                        $capabilities['hero_layouts']
                    ),
                ],

                'content_width' => [
                    'sometimes',
                    Rule::in(self::CONTENT_WIDTHS),
                ],

                'spacing' => [
                    'sometimes',
                    Rule::in(self::SPACING_OPTIONS),
                ],
            ]
        )->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | Version Compatibility Metadata
    |--------------------------------------------------------------------------
    */

    public function validateCompatibilityMetadata(
        array $compatibility
    ): array {
        $this->validateStructure(
            $compatibility
        );

        $this->ensureAllowedKeys(
            $compatibility,
            [
                'schema_version',
                'minimum_source_version',
                'compatible_renderers',
                'breaking_changes',
                'migration_required',
                'notes',
            ],
            'compatibility'
        );

        return Validator::make(
            $compatibility,
            [
                'schema_version' => [
                    'sometimes',
                    'integer',
                    Rule::in([self::SCHEMA_VERSION]),
                ],

                'minimum_source_version' => [
                    'nullable',
                    'string',
                    'regex:/^(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})$/D',
                ],

                'compatible_renderers' => [
                    'sometimes',
                    'array',
                    'max:5',
                ],

                'compatible_renderers.*' => [
                    'required',
                    'distinct:strict',
                    Rule::in(self::RENDERERS),
                ],

                'breaking_changes' => [
                    'sometimes',
                    'boolean',
                ],

                'migration_required' => [
                    'sometimes',
                    'boolean',
                ],

                'notes' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]
        )->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Version Definition
    |--------------------------------------------------------------------------
    */

    public function validateVersionDefinition(
        WebsiteTemplateVersion $version
    ): array {
        $this->requireSupportedRenderer(
            $version->renderer_key
        );

        $this->validateVersionCapabilities(
            $version
        );

        $defaults =
            $this->validateForVersion(
                $version,
                $version->default_settings ?? []
            );

        $layout =
            $this->validateLayoutConfiguration(
                $version->renderer_key,
                $version->layout_configuration ?? []
            );

        $compatibility =
            $this->validateCompatibilityMetadata(
                $version->compatibility ?? []
            );

        $effective =
            $this->buildVersionConfiguration(
                $version
            );

        return [
            'renderer_key' =>
                $version->renderer_key,

            'schema_version' =>
                self::SCHEMA_VERSION,

            'default_settings' =>
                $defaults,

            'layout_configuration' =>
                $layout,

            'compatibility' =>
                $compatibility,

            'effective_configuration' =>
                $effective,

            'configuration_valid' =>
                true,

            'renderer_integration_verified' =>
                false,

            'publication_authorised' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Comparison
    |--------------------------------------------------------------------------
    */

    protected function canonicalise(
        array $configuration
    ): array {
        if (!array_is_list($configuration)) {
            ksort($configuration);
        }

        foreach (
            $configuration as $key => $value
        ) {
            if (is_array($value)) {
                $configuration[$key] =
                    $this->canonicalise(
                        $value
                    );
            }
        }

        return $configuration;
    }

    public function configurationsMatch(
        array $first,
        array $second
    ): bool {
        $this->validateStructure($first);

        $this->validateStructure($second);

        return $this->canonicalise($first)
            === $this->canonicalise($second);
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Fingerprint
    |--------------------------------------------------------------------------
    |
    | Useful for future optimistic concurrency
    | checks and configuration revision tracking.
    |
    */

    public function getConfigurationFingerprint(
        array $configuration
    ): string {
        $this->validateStructure(
            $configuration
        );

        return hash(
            'sha256',
            json_encode(
                $this->canonicalise(
                    $configuration
                ),
                JSON_THROW_ON_ERROR
                    | JSON_PRESERVE_ZERO_FRACTION
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Version Compatibility Assessment
    |--------------------------------------------------------------------------
    */

    public function assessVersionCompatibility(
        WebsiteTemplateVersion $source,
        WebsiteTemplateVersion $target,
        array $configuration
    ): array {
        $issues = [];

        $sameTemplate =
            $source->website_template_id !== null
            && $target->website_template_id !== null
            && (int) $source->website_template_id
                === (int) $target->website_template_id;

        if (!$sameTemplate) {
            $issues[] =
                'The versions belong to different templates.';
        }

        if (
            version_compare(
                $target->version,
                $source->version,
                '<='
            )
        ) {
            $issues[] =
                'The target version must be newer than the source version.';
        }

        $metadata =
            $this->validateCompatibilityMetadata(
                $target->compatibility ?? []
            );

        if (
            $source->renderer_key
                !== $target->renderer_key
        ) {
            $issues[] =
                'The renderer has changed and requires a dedicated migration.';
        }

        if (
            !empty(
                $metadata['minimum_source_version']
            )
            && version_compare(
                $source->version,
                $metadata['minimum_source_version'],
                '<'
            )
        ) {
            $issues[] =
                'The source version is below the minimum compatible version.';
        }

        if (
            !empty(
                $metadata['compatible_renderers']
            )
            && !in_array(
                $source->renderer_key,
                $metadata['compatible_renderers'],
                true
            )
        ) {
            $issues[] =
                'The source renderer is not declared compatible.';
        }

        if (
            !empty(
                $metadata['breaking_changes']
            )
        ) {
            $issues[] =
                'The target version declares breaking changes.';
        }

        if (
            !empty(
                $metadata['migration_required']
            )
        ) {
            $issues[] =
                'The target version requires a configuration migration.';
        }

        $validatedConfiguration = null;

        try {
            $this->validateForVersion(
                $source,
                $configuration
            );

            $validatedConfiguration =
                $this->validateForVersion(
                    $target,
                    $configuration
                );

            $this->buildVersionConfiguration(
                $target,
                $validatedConfiguration
            );
        } catch (ValidationException $exception) {
            foreach (
                $exception->errors()
                as $field => $messages
            ) {
                foreach ($messages as $message) {
                    $issues[] =
                        $field . ': ' . $message;
                }
            }
        }

        return [
            'source_version' =>
                $source->version,

            'target_version' =>
                $target->version,

            'source_renderer' =>
                $source->renderer_key,

            'target_renderer' =>
                $target->renderer_key,

            'same_template' =>
                $sameTemplate,

            'configuration_compatible' =>
                $issues === [],

            'migration_required' =>
                $issues !== [],

            'issues' =>
                array_values(
                    array_unique($issues)
                ),

            'validated_configuration' =>
                $issues === []
                    ? $validatedConfiguration
                    : null,

            'automatic_upgrade_authorised' =>
                false,

            'automatic_publication' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Version Upgrade Configuration
    |--------------------------------------------------------------------------
    |
    | This method returns configuration only.
    |
    | It does not update assignments, licences
    | or published websites.
    |
    */

    public function prepareUpgradeConfiguration(
        WebsiteTemplateVersion $source,
        WebsiteTemplateVersion $target,
        array $configuration
    ): array {
        $assessment =
            $this->assessVersionCompatibility(
                $source,
                $target,
                $configuration
            );

        if (
            !$assessment['configuration_compatible']
        ) {
            throw ValidationException::withMessages([
                'upgrade' =>
                    $assessment['issues'],
            ]);
        }

        return $assessment[
            'validated_configuration'
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Template Switching Assessment
    |--------------------------------------------------------------------------
    |
    | Existing configuration is never silently
    | removed when switching between designs.
    |
    */

    public function assessTemplateSwitch(
        WebsiteTemplateVersion $source,
        WebsiteTemplateVersion $target,
        array $configuration
    ): array {
        $issues = [];

        $validated = null;

        try {
            $this->validateForVersion(
                $source,
                $configuration
            );

            $validated =
                $this->validateForVersion(
                    $target,
                    $configuration
                );

            $this->buildVersionConfiguration(
                $target,
                $validated
            );
        } catch (ValidationException $exception) {
            foreach (
                $exception->errors()
                as $field => $messages
            ) {
                foreach ($messages as $message) {
                    $issues[] =
                        $field . ': ' . $message;
                }
            }
        }

        if (
            $source->renderer_key
                !== $target->renderer_key
        ) {
            $issues[] =
                'Cross-renderer switching requires compatibility review.';
        }

        return [
            'source_renderer' =>
                $source->renderer_key,

            'target_renderer' =>
                $target->renderer_key,

            'configuration_compatible' =>
                $issues === [],

            'requires_manual_review' =>
                $issues !== [],

            'issues' =>
                array_values(
                    array_unique($issues)
                ),

            'preserved_configuration' =>
                $issues === []
                    ? $validated
                    : null,

            'original_configuration_preserved' =>
                true,

            'automatic_switch_authorised' =>
                false,

            'automatic_publication' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Business Type Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsBusinessType(
        WebsiteTemplate $template,
        string $businessType
    ): bool {
        return $template->supportsBusinessType(
            $businessType
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Module Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsModule(
        WebsiteTemplateVersion $version,
        string $module
    ): bool {
        if (
            !$this->isSupportedRenderer(
                $version->renderer_key
            )
        ) {
            return false;
        }

        $capabilities =
            $this->getRendererCapabilities(
                $version->renderer_key
            );

        return in_array(
            $module,
            $capabilities['modules'],
            true
        ) && in_array(
            $module,
            $version->supported_modules ?? [],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Section Compatibility
    |--------------------------------------------------------------------------
    */

    public function supportsSection(
        WebsiteTemplateVersion $version,
        string $section
    ): bool {
        if (
            !$this->isSupportedRenderer(
                $version->renderer_key
            )
        ) {
            return false;
        }

        $capabilities =
            $this->getRendererCapabilities(
                $version->renderer_key
            );

        return in_array(
            $section,
            $capabilities['sections'],
            true
        ) && in_array(
            $section,
            $version->supported_sections ?? [],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Accessibility Colour Contrast
    |--------------------------------------------------------------------------
    */

    protected function getRelativeLuminance(
        string $colour
    ): float {
        $colour =
            $this->normaliseColour(
                $colour
            );

        $channels = [
            hexdec(substr($colour, 1, 2)) / 255,
            hexdec(substr($colour, 3, 2)) / 255,
            hexdec(substr($colour, 5, 2)) / 255,
        ];

        $channels = array_map(
            static fn (float $channel): float =>
                $channel <= 0.04045
                    ? $channel / 12.92
                    : pow(
                        ($channel + 0.055) / 1.055,
                        2.4
                    ),
            $channels
        );

        return
            0.2126 * $channels[0]
            + 0.7152 * $channels[1]
            + 0.0722 * $channels[2];
    }

    public function getContrastRatio(
        string $foreground,
        string $background
    ): float {
        $first =
            $this->getRelativeLuminance(
                $foreground
            );

        $second =
            $this->getRelativeLuminance(
                $background
            );

        return (
            max($first, $second) + 0.05
        ) / (
            min($first, $second) + 0.05
        );
    }

    public function meetsNormalTextContrast(
        string $foreground,
        string $background
    ): bool {
        return $this->getContrastRatio(
            $foreground,
            $background
        ) >= 4.5;
    }

    public function meetsLargeTextContrast(
        string $foreground,
        string $background
    ): bool {
        return $this->getContrastRatio(
            $foreground,
            $background
        ) >= 3.0;
    }

    /*
    |--------------------------------------------------------------------------
    | Accessibility Assessment
    |--------------------------------------------------------------------------
    */

    public function assessAccessibility(
        string $renderer,
        array $configuration
    ): array {
        $effective =
            $this->buildEffectiveConfiguration(
                $renderer,
                [],
                $configuration
            );

        $colours = $effective['colours'];

        $pairs = [
            'body_text' => [
                $colours['text'],
                $colours['background'],
            ],

            'muted_text' => [
                $colours['muted_text'],
                $colours['background'],
            ],

            'header_text' => [
                $colours['header_text'],
                $colours['header'],
            ],

            'footer_text' => [
                $colours['footer_text'],
                $colours['footer'],
            ],

            'button_text' => [
                $colours['button_text'],
                $colours['button'],
            ],
        ];

        if (
            $effective['announcement']['enabled']
        ) {
            $pairs['announcement_text'] = [
                $effective['announcement']['text_colour'],
                $effective['announcement']['background_colour'],
            ];
        }

        $results = [];

        $warnings = [];

        foreach ($pairs as $key => $pair) {
            $ratio = $this->getContrastRatio(
                $pair[0],
                $pair[1]
            );

            $results[$key] = [
                'foreground' => $pair[0],

                'background' => $pair[1],

                'contrast_ratio' =>
                    round($ratio, 2),

                'normal_text_pass' =>
                    $ratio >= 4.5,

                'large_text_pass' =>
                    $ratio >= 3.0,
            ];

            if ($ratio < 4.5) {
                $warnings[] =
                    $key
                    . ' does not meet the normal text contrast target.';
            }
        }

        if (
            !empty($effective['hero']['image'])
            && empty($effective['hero']['image_alt'])
        ) {
            $warnings[] =
                'The hero image requires alternative text or an explicit decorative-image treatment.';
        }

        foreach (
            $effective['sections']
            as $section
        ) {
            if (!$section['enabled']) {
                continue;
            }

            $settings =
                $section['settings'] ?? [];

            if (
                !empty($settings['image'])
                && empty($settings['image_alt'])
            ) {
                $warnings[] =
                    'Section '
                    . $section['id']
                    . ' requires image alternative text or decorative-image treatment.';
            }
        }

        return [
            'renderer_key' =>
                $renderer,

            'standard_target' =>
                'WCAG 2.2 AA',

            'contrast_results' =>
                $results,

            'warnings' =>
                $warnings,

            'configuration_checks_passed' =>
                $warnings === [],

            'full_wcag_compliance_verified' =>
                false,

            'browser_accessibility_testing_required' =>
                true,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Schema for Website Editor
    |--------------------------------------------------------------------------
    */

    public function getEditorSchema(
        string $renderer
    ): array {
        return [
            'schema_version' =>
                self::SCHEMA_VERSION,

            'renderer_key' =>
                $renderer,

            'capabilities' =>
                $this->getRendererCapabilities(
                    $renderer
                ),

            'configuration_keys' =>
                self::CONFIGURATION_KEYS,

            'fonts' =>
                self::FONT_FAMILIES,

            'content_widths' =>
                self::CONTENT_WIDTHS,

            'spacing_options' =>
                self::SPACING_OPTIONS,

            'button_styles' =>
                self::BUTTON_STYLES,

            'text_alignments' =>
                self::TEXT_ALIGNMENTS,

            'limits' => [
                'configuration_bytes' =>
                    self::MAX_CONFIGURATION_BYTES,

                'configuration_depth' =>
                    self::MAX_CONFIGURATION_DEPTH,

                'sections' =>
                    self::MAX_SECTIONS,

                'navigation_items' =>
                    self::MAX_NAVIGATION_ITEMS,

                'text_length' =>
                    self::MAX_TEXT_LENGTH,
            ],

            'defaults' =>
                $this->getDefaultConfiguration(
                    $renderer
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration Validation Report
    |--------------------------------------------------------------------------
    */

    public function getValidationReport(
        string $renderer,
        array $configuration
    ): array {
        try {
            $validated =
                $this->validateConfiguration(
                    $renderer,
                    $configuration
                );

            return [
                'valid' => true,

                'renderer_key' =>
                    $renderer,

                'schema_version' =>
                    self::SCHEMA_VERSION,

                'configuration' =>
                    $validated,

                'fingerprint' =>
                    $this->getConfigurationFingerprint(
                        $validated
                    ),

                'errors' => [],
            ];
        } catch (ValidationException $exception) {
            return [
                'valid' => false,

                'renderer_key' =>
                    $renderer,

                'schema_version' =>
                    self::SCHEMA_VERSION,

                'configuration' => null,

                'fingerprint' => null,

                'errors' =>
                    $exception->errors(),
            ];
        }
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

            'schema_version' =>
                self::SCHEMA_VERSION,

            'supported_renderers' =>
                count(self::RENDERERS),

            'renderer_capability_definitions_implemented' =>
                true,

            'renderer_defaults_implemented' =>
                true,

            'configuration_validation_implemented' =>
                true,

            'configuration_normalisation_implemented' =>
                true,

            'secure_configuration_merging_implemented' =>
                true,

            'prohibited_property_validation_implemented' =>
                true,

            'url_validation_implemented' =>
                true,

            'image_reference_validation_implemented' =>
                true,

            'media_ownership_verification_complete' =>
                false,

            'version_configuration_validation_implemented' =>
                true,

            'version_compatibility_assessment_implemented' =>
                true,

            'template_switch_assessment_implemented' =>
                true,

            'configuration_fingerprinting_implemented' =>
                true,

            'accessibility_contrast_assessment_implemented' =>
                true,

            'full_accessibility_compliance_verified' =>
                false,

            'version_service_integration_complete' =>
                false,

            'assignment_service_integration_complete' =>
                false,

            'existing_website_builder_integration_complete' =>
                false,

            'module_entitlement_verification_complete' =>
                false,

            'vue_renderer_integration_complete' =>
                false,

            'configuration_history_complete' =>
                false,

            'publication_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }
}
