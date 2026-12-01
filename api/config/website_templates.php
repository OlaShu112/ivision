
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IVISION Website Template Management
    |--------------------------------------------------------------------------
    |
    | Central configuration for the IVISION website template marketplace,
    | renderer registry, pricing, licensing, configuration, publication
    | and existing business website integration.
    |
    */

    'enabled' => env(
        'WEBSITE_TEMPLATES_ENABLED',
        false
    ),

    'platform_name' => 'IVISION',

    'schema_version' => 1,

    /*
    |--------------------------------------------------------------------------
    | Payment Environment
    |--------------------------------------------------------------------------
    |
    | Payment mode must be determined by server configuration.
    |
    | Never accept the payment environment from seller requests.
    |
    | Live payments remain disabled until Stripe integration,
    | financial reconciliation and webhook verification are complete.
    |
    */

    'livemode' => env(
        'WEBSITE_TEMPLATES_LIVEMODE',
        false
    ),

    'payment_provider' => 'stripe',

    'default_currency' => 'gbp',

    'supported_currencies' => [
        'gbp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Official IVISION Website Templates
    |--------------------------------------------------------------------------
    */

    'official_templates' => [

        'ivision-classic' => [

            'name' => 'IVISION Classic',

            'slug' => 'ivision-classic',

            'renderer_key' => 'classic',

            'category' => 'commerce',

            'description' =>
                'A versatile website design for modern online businesses.',

            'preview_image' =>
                '/images/templates/ivision-classic.png',

            'thumbnail_image' =>
                '/images/templates/ivision-classic.png',

            'initial_version' => '1.0.0',

            'sort_order' => 10,

        ],

        'ivision-luxe' => [

            'name' => 'IVISION Luxe',

            'slug' => 'ivision-luxe',

            'renderer_key' => 'luxe',

            'category' => 'luxury',

            'description' =>
                'An elegant website design for premium and luxury brands.',

            'preview_image' =>
                '/images/templates/ivision-luxe.png',

            'thumbnail_image' =>
                '/images/templates/ivision-luxe.png',

            'initial_version' => '1.0.0',

            'sort_order' => 20,

        ],

        'ivision-corporate' => [

            'name' => 'IVISION Corporate',

            'slug' => 'ivision-corporate',

            'renderer_key' => 'corporate',

            'category' => 'corporate',

            'description' =>
                'A professional website design for organisations and corporate businesses.',

            'preview_image' =>
                '/images/templates/ivision-corporate.png',

            'thumbnail_image' =>
                '/images/templates/ivision-corporate.png',

            'initial_version' => '1.0.0',

            'sort_order' => 30,

        ],

        'ivision-services' => [

            'name' => 'IVISION Services',

            'slug' => 'ivision-services',

            'renderer_key' => 'services',

            'category' => 'services',

            'description' =>
                'A flexible website design for service-based businesses and professionals.',

            'preview_image' =>
                '/images/templates/ivision-services.png',

            'thumbnail_image' =>
                '/images/templates/ivision-services.png',

            'initial_version' => '1.0.0',

            'sort_order' => 40,

        ],

        'ivision-studio' => [

            'name' => 'IVISION Studio',

            'slug' => 'ivision-studio',

            'renderer_key' => 'studio',

            'category' => 'creative',

            'description' =>
                'A contemporary website design for creative professionals and portfolios.',

            'preview_image' =>
                '/images/templates/ivision-studio.png',

            'thumbnail_image' =>
                '/images/templates/ivision-studio.png',

            'initial_version' => '1.0.0',

            'sort_order' => 50,

        ],
	
	'ivision-portfolio' => [

             'name' => 'IVISION Portfolio',

            'slug' => 'ivision-portfolio',

            'renderer_key' => 'portfolio',

            'category' => 'portfolio',

            'description' =>
        'A professional personal website for showcasing career experience, academic qualifications, skills, projects and achievements.',

           'preview_image' =>
             '/images/templates/ivision-portfolio.png',

          'thumbnail_image' =>
             '/images/templates/ivision-portfolio.png',

          'initial_version' => '1.0.0',

    	  'sort_order' => 60,

         ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Renderer Registry
    |--------------------------------------------------------------------------
    |
    | Component names represent the intended Vue renderer identifiers.
    |
    | Registration does not confirm that a component has been implemented,
    | tested or approved for production.
    |
    */

    'renderers' => [

        'classic' => [

            'name' => 'IVISION Classic',

            'component' => 'ClassicRenderer',

            'enabled' => false,

        ],

        'luxe' => [

            'name' => 'IVISION Luxe',

            'component' => 'LuxeRenderer',

            'enabled' => false,

        ],

        'corporate' => [

            'name' => 'IVISION Corporate',

            'component' => 'CorporateRenderer',

            'enabled' => false,

        ],

        'services' => [

            'name' => 'IVISION Services',

            'component' => 'ServicesRenderer',

            'enabled' => false,

        ],

        'studio' => [

            'name' => 'IVISION Studio',

            'component' => 'StudioRenderer',

            'enabled' => false,

        ],

	'portfolio' => [

           'name' => 'IVISION Portfolio',

           'component' => 'PortfolioRenderer',

           'enabled' => false,

	],

    ],

    /*
    |--------------------------------------------------------------------------
    | Production-Ready Renderers
    |--------------------------------------------------------------------------
    |
    | Add renderer keys only after implementation, integration,
    | security testing and accessibility testing are complete.
    |
    | Existing storefronts continue using their existing renderer.
    |
    */

    'ready_renderers' => [],

    /*
    |--------------------------------------------------------------------------
    | Default Template
    |--------------------------------------------------------------------------
    |
    | This is the proposed default for future template registration.
    |
    | It must not automatically replace an existing seller website.
    |
    */

    'default_template' => 'ivision-classic',

    /*
    |--------------------------------------------------------------------------
    | Template Marketplace
    |--------------------------------------------------------------------------
    */

    'marketplace' => [

        'enabled' => env(
            'WEBSITE_TEMPLATE_MARKETPLACE_ENABLED',
            false
        ),

        'public_catalogue_enabled' => false,

        'seller_catalogue_enabled' => false,

        'featured_templates_enabled' => true,

        'category_filter_enabled' => true,

        'business_type_filter_enabled' => true,

        'module_filter_enabled' => true,

        'pricing_filter_enabled' => true,

        'default_per_page' => 12,

        'maximum_per_page' => 100,

        'show_unavailable_templates' => true,

        'show_coming_soon_templates' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Template Categories
    |--------------------------------------------------------------------------
    */

    'categories' => [

        'commerce' => 'E-commerce',

        'luxury' => 'Luxury and Premium',

        'corporate' => 'Corporate and Business',

        'services' => 'Professional Services',

        'creative' => 'Creative and Portfolio',

    ],

    /*
    |--------------------------------------------------------------------------
    | Template Statuses
    |--------------------------------------------------------------------------
    */

    'statuses' => [

        'draft',

        'published',

        'archived',

    ],

    /*
    |--------------------------------------------------------------------------
    | Template Version Management
    |--------------------------------------------------------------------------
    */

    'versions' => [

        'initial_version' => '1.0.0',

        'semantic_versioning' => true,

        'statuses' => [

            'draft',

            'published',

            'deprecated',

        ],

        'publication_enabled' => false,

        'require_configuration_validation' => true,

        'require_ready_renderer' => true,

        'require_compatibility_validation' => true,

        'preserve_published_versions' => true,

        'allow_published_version_modification' => false,

        'allow_automatic_upgrades' => false,

        'allow_automatic_deletion' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Template Pricing
    |--------------------------------------------------------------------------
    |
    | Actual prices must be managed through the Super Admin interface
    | and stored in the website_template_prices database table.
    |
    | No official template price is hardcoded here.
    |
    */

    'pricing' => [

        'enabled' => false,

        'default_pricing_type' => 'one_time',

        'supported_pricing_types' => [

            'one_time',

        ],

        'free_templates_enabled' => true,

        'premium_templates_enabled' => true,

        'promotional_pricing_enabled' => true,

        'scheduled_pricing_enabled' => true,

        'pricing_history_enabled' => true,

        'minimum_price_minor' => 0,

        'maximum_price_minor' => 99999999,

        'prevent_overlapping_prices' => true,

        'require_price_change_reason' => true,

        'require_stripe_price_verification' => true,

        'allow_client_supplied_amounts' => false,

        'allow_currency_changes_on_existing_prices' => false,

        'allow_payment_mode_changes_on_existing_prices' => false,

        'tax_policy' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | Template Purchases
    |--------------------------------------------------------------------------
    */

    'purchases' => [

        'enabled' => env(
            'WEBSITE_TEMPLATE_PURCHASES_ENABLED',
            false
        ),

        'reference_prefix' => 'IVTP',

        'provider' => 'stripe',

        'checkout_enabled' => false,

        'checkout_session_minutes' => 30,

        'require_authenticated_user' => true,

        'require_active_business' => true,

        'require_business_ownership' => true,

        'require_current_effective_price' => true,

        'require_provider_price_verification' => true,

        'require_verified_payment' => true,

        'require_payment_amount_verification' => true,

        'require_currency_verification' => true,

        'require_payment_mode_verification' => true,

        'require_idempotency' => true,

        'preserve_pricing_snapshot' => true,

        'prevent_duplicate_purchases' => true,

        'allow_client_payment_confirmation' => false,

        'allow_automatic_payment_refunds' => false,

        'allow_purchase_deletion' => false,

        'issue_license_after_verified_settlement' => true,

        'statuses' => [

            'pending',

            'processing',

            'paid',

            'failed',

            'cancelled',

            'partially_refunded',

            'refunded',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Integration
    |--------------------------------------------------------------------------
    |
    | Stripe credentials remain in the existing services configuration.
    |
    | Template purchases are platform revenue, not seller product revenue.
    |
    */

    'stripe' => [

        'enabled' => false,

        'use_platform_account' => true,

        'use_connected_seller_account' => false,

        'require_webhook_signature' => true,

        'require_verified_checkout_session' => true,

        'require_verified_payment_intent' => true,

        'require_verified_charge' => true,

        'require_matching_product' => true,

        'require_matching_price' => true,

        'require_matching_currency' => true,

        'require_matching_amount' => true,

        'require_matching_payment_mode' => true,

        'webhook_integration_enabled' => false,

        'settlement_enabled' => false,

        'reconciliation_enabled' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Template Licensing
    |--------------------------------------------------------------------------
    */

    'licenses' => [

        'enabled' => false,

        'reference_prefix' => 'IVL',

        'sources' => [

            'legacy',

            'free',

            'purchase',

            'subscription',

            'administrator',

        ],

        'statuses' => [

            'pending',

            'active',

            'suspended',

            'expired',

            'revoked',

        ],

        'free' => [

            'enabled' => false,

            'permanent' => true,

            'includes_updates' => false,

        ],

        'purchase' => [

            'enabled' => false,

            'permanent' => true,

            'includes_updates' => null,

            'require_verified_payment' => true,

        ],

        'subscription' => [

            'enabled' => false,

            'includes_updates' => true,

            'require_verified_subscription' => true,

            'require_active_plan_inclusion' => true,

        ],

        'administrator' => [

            'enabled' => false,

            'includes_updates' => false,

            'require_reason' => true,

            'require_permission' => true,

            'require_request_identifier' => true,

        ],

        'legacy' => [

            'enabled' => false,

            'preserve_existing_websites' => true,

            'require_renderer_mapping' => true,

            'retrospective_charges_enabled' => false,

        ],

        'allow_transfers' => false,

        'allow_duplicate_source_grants' => false,

        'allow_automatic_revocation' => false,

        'allow_license_deletion' => false,

        'require_store_isolation' => true,

        'require_payment_mode_isolation' => true,

        'expiry_batch_size' => 100,

        'published_website_expiry_policy' => null,

        'partial_refund_policy' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Plan Template Inclusion
    |--------------------------------------------------------------------------
    */

    'subscription_inclusion' => [

        'enabled' => false,

        'require_active_subscription_plan' => true,

        'require_verified_subscription' => true,

        'require_effective_inclusion_period' => true,

        'require_available_template' => true,

        'allow_scheduled_inclusion' => true,

        'allow_plan_specific_templates' => true,

        'allow_automatic_license_grants' => false,

        'allow_automatic_website_removal' => false,

        'downgrade_policy' => null,

        'cancellation_policy' => null,

        'grace_period_days' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | Website Template Assignments
    |--------------------------------------------------------------------------
    */

    'assignments' => [

        'enabled' => false,

        'environments' => [

            'draft',

            'published',

        ],

        'default_environment' => 'draft',

        'require_business_ownership' => true,

        'require_active_business' => true,

        'require_effective_license' => true,

        'require_available_version' => true,

        'require_ready_renderer' => true,

        'require_configuration_validation' => true,

        'prevent_cross_environment_overwrites' => true,

        'preserve_existing_configuration' => true,

        'preserve_existing_store_theme' => true,

        'preserve_published_website' => true,

        'allow_automatic_publication' => false,

        'allow_automatic_draft_deletion' => false,

        'allow_cross_renderer_switching' => false,

        'require_switch_compatibility_review' => true,

        'require_upgrade_compatibility_review' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Website Configuration
    |--------------------------------------------------------------------------
    */

    'configuration' => [

        'schema_version' => 1,

        'maximum_bytes' => 262144,

        'maximum_depth' => 32,

        'maximum_sections' => 30,

        'maximum_navigation_items' => 30,

        'maximum_text_length' => 5000,

        'allow_custom_html' => false,

        'allow_custom_javascript' => false,

        'allow_custom_css' => false,

        'allow_iframes' => false,

        'allow_executable_content' => false,

        'allow_unknown_properties' => false,

        'allow_external_configuration_scripts' => false,

        'require_renderer_validation' => true,

        'require_version_validation' => true,

        'require_configuration_fingerprint' => true,

        'require_revision_check' => true,

        'preserve_unrelated_settings' => true,

        'replace_ordered_lists' => true,

        'history_enabled' => false,

        'maximum_saved_revisions' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | Website Media
    |--------------------------------------------------------------------------
    */

    'media' => [

        'require_business_ownership' => true,

        'require_file_content_validation' => true,

        'require_file_extension_validation' => true,

        'require_mime_type_validation' => true,

        'require_safe_storage_path' => true,

        'allow_remote_images' => false,

        'allow_svg' => false,

        'allow_executable_files' => false,

        'allow_data_urls' => false,

        'allow_cross_business_media' => false,

        'allowed_extensions' => [

            'jpg',

            'jpeg',

            'png',

            'webp',

            'avif',

            'gif',

        ],

        'allowed_mime_types' => [

            'image/jpeg',

            'image/png',

            'image/webp',

            'image/avif',

            'image/gif',

        ],

        'maximum_image_size_kb' => 5120,

        'platform_template_directory' =>
            '/images/templates/',

    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation and External Links
    |--------------------------------------------------------------------------
    */

    'navigation' => [

        'allow_relative_urls' => true,

        'allow_https_urls' => true,

        'allow_http_urls' => false,

        'allow_javascript_urls' => false,

        'allow_data_urls' => false,

        'allow_protocol_relative_urls' => false,

        'allow_path_traversal' => false,

        'require_business_route_validation' => true,

        'maximum_url_length' => 2048,

    ],

    /*
    |--------------------------------------------------------------------------
    | Website Preview
    |--------------------------------------------------------------------------
    */

    'preview' => [

        'enabled' => false,

        'require_authentication' => true,

        'require_business_ownership' => true,

        'require_effective_license' => true,

        'require_configuration_validation' => true,

        'require_media_ownership_validation' => true,

        'require_ready_renderer' => true,

        'allow_public_draft_access' => false,

        'allow_search_engine_indexing' => false,

        'allow_preview_checkout' => false,

        'allow_preview_payment_processing' => false,

        'allow_preview_customer_registration' => false,

        'supported_devices' => [

            'desktop',

            'tablet',

            'mobile',

        ],

        'signed_url_expiry_minutes' => 15,

    ],

    /*
    |--------------------------------------------------------------------------
    | Website Publication
    |--------------------------------------------------------------------------
    */

    'publication' => [

        'enabled' => env(
            'WEBSITE_TEMPLATE_PUBLICATION_ENABLED',
            false
        ),

        'require_explicit_confirmation' => true,

        'require_active_business' => true,

        'require_business_ownership' => true,

        'require_effective_license' => true,

        'require_published_version' => true,

        'require_ready_renderer' => true,

        'require_configuration_validation' => true,

        'require_media_ownership_validation' => true,

        'require_module_entitlement_validation' => true,

        'require_configuration_revision_check' => true,

        'require_database_transaction' => true,

        'require_accessibility_assessment' => true,

        'require_audit_record' => true,

        'preserve_existing_website_until_success' => true,

        'allow_automatic_publication' => false,

        'allow_test_assignment_on_live_website' => false,

        'rollback_enabled' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Existing Website Builder Integration
    |--------------------------------------------------------------------------
    |
    | The existing store_themes system remains operational.
    |
    | New website template assignments must not overwrite existing
    | business settings or automatically migrate existing sellers.
    |
    */

    'legacy_website_builder' => [

        'integration_enabled' => false,

        'preserve_existing_store_themes' => true,

        'preserve_existing_template_keys' => true,

        'preserve_existing_business_branding' => true,

        'preserve_existing_navigation' => true,

        'preserve_existing_homepage_sections' => true,

        'preserve_existing_website_pages' => true,

        'preserve_existing_domains' => true,

        'preserve_existing_media' => true,

        'preserve_existing_seo_settings' => true,

        'allow_automatic_migration' => false,

        'allow_automatic_theme_replacement' => false,

        'require_explicit_migration_approval' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Website Modules
    |--------------------------------------------------------------------------
    |
    | A declared module does not automatically grant a business access.
    |
    | Module availability must be verified against existing backend
    | capabilities, subscription plans and business permissions.
    |
    */

    'modules' => [

        'require_backend_availability' => true,

        'require_subscription_entitlement' => true,

        'require_renderer_compatibility' => true,

        'allow_client_module_activation' => false,

        'available' => [],

        'supported' => [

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

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Accessibility
    |--------------------------------------------------------------------------
    */

    'accessibility' => [

        'standard' => 'WCAG 2.2 AA',

        'minimum_normal_text_contrast' => 4.5,

        'minimum_large_text_contrast' => 3.0,

        'require_visible_focus' => true,

        'require_keyboard_navigation' => true,

        'require_skip_navigation' => true,

        'require_image_alternative_text' => true,

        'respect_reduced_motion' => true,

        'require_responsive_layout' => true,

        'require_browser_testing' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Financial Integration
    |--------------------------------------------------------------------------
    |
    | Template purchases must integrate with the existing IVISION
    | platform finance infrastructure.
    |
    | They must not be recorded as seller product sales.
    |
    */

    'finance' => [

        'enabled' => false,

        'revenue_type' => 'website_template_purchase',

        'invoice_type' => 'website_template_purchase',

        'transaction_source_type' =>
            'website_template_purchase',

        'record_as_platform_revenue' => true,

        'record_as_seller_revenue' => false,

        'seller_commission_enabled' => false,

        'seller_payout_enabled' => false,

        'invoice_generation_enabled' => false,

        'transaction_recording_enabled' => false,

        'credit_note_generation_enabled' => false,

        'refund_processing_enabled' => false,

        'financial_reconciliation_enabled' => false,

        'require_verified_payment' => true,

        'require_idempotent_financial_records' => true,

        'preserve_financial_history' => true,

        'allow_financial_record_deletion' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Administrative Permissions
    |--------------------------------------------------------------------------
    |
    | These permission identifiers must be registered with the existing
    | IVISION administrative authorisation system.
    |
    | Declaring them here does not grant permissions.
    |
    */

    'permissions' => [

        'catalogue' => [

            'website_templates.view',

            'website_templates.create',

            'website_templates.update',

            'website_templates.publish',

            'website_templates.archive',

        ],

        'versions' => [

            'website_templates.versions.manage',

            'website_templates.versions.publish',

        ],

        'pricing' => [

            'website_templates.pricing.view',

            'website_templates.pricing.manage',

            'website_templates.pricing.activate',

            'website_templates.pricing.history',

        ],

        'licenses' => [

            'website_templates.licenses.view',

            'website_templates.licenses.grant',

            'website_templates.licenses.manage',

            'website_templates.licenses.revoke',

            'website_templates.licenses.legacy',

        ],

        'purchases' => [

            'website_templates.purchases.view',

            'website_templates.purchases.manage',

            'website_templates.purchases.reconcile',

            'website_templates.purchases.refund',

        ],

        'assignments' => [

            'website_templates.assignments.view',

        ],

        'subscriptions' => [

            'website_templates.subscriptions.view',

            'website_templates.subscriptions.manage',

        ],

        'configuration' => [

            'website_templates.configuration.view',

            'website_templates.configuration.manage',

        ],

        'reports' => [

            'website_templates.reports.view',

            'website_templates.reports.export',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */

    'security' => [

        'require_authentication' => true,

        'require_server_side_authorisation' => true,

        'require_tenant_isolation' => true,

        'require_business_ownership' => true,

        'require_payment_mode_isolation' => true,

        'require_database_transactions' => true,

        'require_idempotency' => true,

        'require_input_validation' => true,

        'require_output_escaping' => true,

        'require_media_ownership_validation' => true,

        'require_webhook_signature_verification' => true,

        'prevent_mass_assignment' => true,

        'prevent_cross_business_access' => true,

        'prevent_client_price_manipulation' => true,

        'prevent_client_permission_manipulation' => true,

        'prevent_client_payment_mode_manipulation' => true,

        'prevent_unverified_license_grants' => true,

        'expose_internal_payment_identifiers' => false,

        'expose_internal_configuration_metadata' => false,

        'expose_sensitive_exception_details' => false,

        'allow_unverified_renderer_execution' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | API Rate Limits
    |--------------------------------------------------------------------------
    |
    | These values must be connected to Laravel rate limiters.
    |
    */

    'rate_limits' => [

        'public_catalogue_per_minute' => 120,

        'seller_catalogue_per_minute' => 60,

        'seller_preview_per_minute' => 30,

        'configuration_updates_per_minute' => 30,

        'template_selection_per_minute' => 15,

        'purchase_requests_per_minute' => 5,

        'license_claims_per_minute' => 10,

        'publication_requests_per_minute' => 5,

        'administrator_reads_per_minute' => 120,

        'administrator_writes_per_minute' => 30,

    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Logging
    |--------------------------------------------------------------------------
    */

    'audit' => [

        'enabled' => true,

        'integration_enabled' => false,

        'log_template_creation' => true,

        'log_template_updates' => true,

        'log_template_publication' => true,

        'log_template_archival' => true,

        'log_version_changes' => true,

        'log_price_changes' => true,

        'log_purchase_events' => true,

        'log_payment_verification' => true,

        'log_refund_events' => true,

        'log_license_grants' => true,

        'log_license_suspensions' => true,

        'log_license_revocations' => true,

        'log_subscription_inclusion_changes' => true,

        'log_template_assignments' => true,

        'log_template_switches' => true,

        'log_configuration_changes' => true,

        'log_website_publication' => true,

        'log_failed_authorisation' => true,

        'log_sensitive_credentials' => false,

        'log_payment_card_details' => false,

        'log_access_tokens' => false,

        'log_webhook_secrets' => false,

        'retention_days' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    'notifications' => [

        'enabled' => false,

        'purchase_confirmation' => true,

        'payment_failure' => true,

        'license_granted' => true,

        'license_suspended' => true,

        'license_revoked' => true,

        'license_expiring' => true,

        'template_upgrade_available' => true,

        'website_publication_confirmation' => true,

        'refund_confirmation' => true,

        'license_expiry_notice_days' => [

            30,

            14,

            7,

            1,

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Background Processing
    |--------------------------------------------------------------------------
    */

    'automation' => [

        'enabled' => false,

        'license_expiry_processing' => false,

        'license_expiry_notifications' => false,

        'payment_reconciliation' => false,

        'scheduled_price_processing' => false,

        'subscription_entitlement_reconciliation' => false,

        'automatic_website_publication' => false,

        'automatic_template_upgrades' => false,

        'automatic_website_removal' => false,

        'batch_size' => 100,

    ],

    /*
    |--------------------------------------------------------------------------
    | Production Safety Controls
    |--------------------------------------------------------------------------
    |
    | These settings document required release conditions.
    |
    | They must be enforced by the corresponding services, middleware
    | and deployment checks before production activation.
    |
    */

    'production' => [

        'ready' => false,

        'require_backend_tests' => true,

        'require_frontend_tests' => true,

        'require_payment_integration_tests' => true,

        'require_webhook_integration_tests' => true,

        'require_tenant_isolation_tests' => true,

        'require_security_tests' => true,

        'require_accessibility_tests' => true,

        'require_concurrency_tests' => true,

        'require_financial_reconciliation_tests' => true,

        'require_database_backup' => true,

        'require_verified_recovery_procedure' => true,

        'require_deployment_approval' => true,

        'require_monitoring' => true,

        'require_error_reporting' => true,

        'require_https' => true,

    ],

];
