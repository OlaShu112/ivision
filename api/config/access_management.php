<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Restricted Employee Marketplace Routes
    |--------------------------------------------------------------------------
    */

    'employee_marketplace_routes' => [

        'admin.marketplace.overview' =>
            'marketplace.overview.view',

        'admin.marketplace.merchants.index' =>
            'marketplace.merchants.view',

        'admin.marketplace.merchants.statistics' =>
            'marketplace.merchants.view',

        'admin.marketplace.merchants.categories' =>
            'marketplace.merchants.view',

        'admin.marketplace.merchants.capabilities' =>
            'marketplace.merchants.view',

        'admin.marketplace.merchants.show' =>
            'marketplace.merchants.view',

        'admin.marketplace.merchants.profile' =>
            'marketplace.merchants.view',

        'admin.marketplace.merchants.verification.index' =>
            'marketplace.merchants.verification.view',

        'admin.marketplace.merchants.verification.show' =>
            'marketplace.merchants.verification.view',

        'admin.marketplace.merchants.verification.approve' =>
            'marketplace.merchants.verification.review',

        'admin.marketplace.merchants.verification.reject' =>
            'marketplace.merchants.verification.review',

        'admin.marketplace.merchant-verification.queue' =>
            'marketplace.merchants.verification.view',

        'admin.marketplace.merchant-verification.statistics' =>
            'marketplace.merchants.verification.view',

    ],


    /*
    |--------------------------------------------------------------------------
    | IVISION Access Management
    |--------------------------------------------------------------------------
    */

    'enabled' => env(
        'IVISION_ACCESS_MANAGEMENT_ENABLED',
        false
    ),

    /*
    |--------------------------------------------------------------------------
    | Restricted Employee Access
    |--------------------------------------------------------------------------
    |
    | Employee portal access must remain disabled until all existing
    | administrative routes have been reviewed and secured.
    |
    */

    'staff_access_enabled' => env(
        'IVISION_STAFF_ACCESS_ENABLED',
        false
    ),
    
    /*
    |--------------------------------------------------------------------------
    | Staff Provisioning
    |--------------------------------------------------------------------------
    |
    | Controls whether authorised administrators can provision
    | employee accounts through the Access Management module.
    |
    | This setting is independent of employee portal access.
    |
    */

    'staff_provisioning_enabled' => env(
        'IVISION_STAFF_PROVISIONING_ENABLED',
        false
    ),

    /*
    |--------------------------------------------------------------------------
    | Access Scope
    |--------------------------------------------------------------------------
    */

    'default_scope' => 'platform',

    'supported_scopes' => [
        'platform',
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    */

    'security' => [

        'default_deny' => true,

        'require_mfa' => true,

        'protect_system_roles' => true,

        'protect_last_super_administrator' => true,

        'prevent_self_elevation' => true,

        'prevent_unauthorised_delegation' => true,

        'require_change_reason' => true,

        'revoke_sessions_on_suspension' => true,

        'revoke_sessions_on_archival' => true,

        'audit_role_changes' => true,

        'audit_permission_changes' => true,

        'audit_user_changes' => true,

        'allow_permanent_user_deletion' => false,

        'allow_permanent_role_deletion' => false,

        'allow_audit_log_modification' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Role Configuration
    |--------------------------------------------------------------------------
    */

    'roles' => [

        'default_status' => 'draft',

        'maximum_name_length' => 150,

        'maximum_description_length' => 2000,

        'allow_multiple_roles' => true,

        'allow_custom_roles' => true,

        'allow_role_duplication' => true,

        'protected_slugs' => [
            'super-administrator',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Staff Configuration
    |--------------------------------------------------------------------------
    */

    'staff' => [

        'reference_prefix' => 'IV-EMP',

        'default_status' => 'invited',

        'employment_types' => [
            'full_time',
            'part_time',
            'contractor',
            'temporary',
            'intern',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Invitation Configuration
    |--------------------------------------------------------------------------
    */

    'invitations' => [

        'expiry_hours' => 48,

        'single_use' => true,

        'require_email_verification' => true,

        'token_bytes' => 32,

        'resend_cooldown_minutes' => 5,

    ],

	/*
|--------------------------------------------------------------------------
| Employee Invitation Delivery
|--------------------------------------------------------------------------
*/

'delivery_enabled' => env(
    'IVISION_INVITATION_DELIVERY_ENABLED',
    false
),

'frontend_url' => env(
    'IVISION_FRONTEND_URL',
    'http://localhost:5173'
),

    /*
    |--------------------------------------------------------------------------
    | Access Reviews
    |--------------------------------------------------------------------------
    */

    'reviews' => [

        'enabled' => true,

        'default_interval_days' => 90,

        'privileged_interval_days' => 30,

    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Groups
    |--------------------------------------------------------------------------
    |
    | Defines the presentation groups for the Create New Role page.
    |
    | Group registration alone does not grant permissions.
    | Individual permissions must be registered and enforced
    | by the backend permission infrastructure.
    |
    */

    'permission_groups' => [

        'dashboard' => [
            'label' => 'Dashboard Management',
            'sort_order' => 10,
        ],

        'users' => [
            'label' => 'User Management',
            'sort_order' => 20,
        ],

        'roles' => [
            'label' => 'Role Management',
            'sort_order' => 30,
        ],

        'departments' => [
            'label' => 'Department Management',
            'sort_order' => 40,
        ],

        'businesses' => [
            'label' => 'Business Management',
            'sort_order' => 50,
        ],

        'customers' => [
            'label' => 'Customer Management',
            'sort_order' => 60,
        ],

        'orders' => [
            'label' => 'Order Management',
            'sort_order' => 70,
        ],

        'marketplace' => [
            'label' => 'Marketplace Management',
            'sort_order' => 85,
        ],

        'products' => [
            'label' => 'Product Management',
            'sort_order' => 80,
        ],

        'subscriptions' => [
            'label' => 'Subscription Management',
            'sort_order' => 90,
        ],

        'website_templates' => [
            'label' => 'Website Template Management',
            'sort_order' => 100,
        ],

        'finance' => [
            'label' => 'Financial Management',
            'sort_order' => 110,
        ],

        'communication' => [
            'label' => 'Communication Management',
            'sort_order' => 120,
        ],

        'international' => [
            'label' => 'International Management',
            'sort_order' => 130,
        ],

        'branding' => [
            'label' => 'Platform Branding',
            'sort_order' => 140,
        ],

        'settings' => [
            'label' => 'Platform Settings',
            'sort_order' => 150,
        ],

        'ai' => [
            'label' => 'AI and Automation Management',
            'sort_order' => 160,
        ],

        'reports' => [
            'label' => 'Reports Management',
            'sort_order' => 170,
        ],

        'system' => [
            'label' => 'System Health',
            'sort_order' => 180,
        ],

        'security' => [
            'label' => 'Security and Audit',
            'sort_order' => 190,
        ],

    ],

];