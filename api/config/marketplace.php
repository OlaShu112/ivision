<?php

return [
    'stripe_refunds_enabled' => env('MARKETPLACE_STRIPE_REFUNDS_ENABLED', false),

    'stripe_cancellation_enabled' => env('MARKETPLACE_STRIPE_CANCELLATION_ENABLED', false),

    'coupon_checkout_enabled' => env('MARKETPLACE_COUPON_CHECKOUT_ENABLED', false),

    'commerce_writes_enabled' => env(
        'MARKETPLACE_COMMERCE_WRITES_ENABLED',
        false
    ),


    /*
    |--------------------------------------------------------------------------
    | Inventory Stock Adjustments
    |--------------------------------------------------------------------------
    */

    'inventory_adjustments_enabled' => env(
        'MARKETPLACE_INVENTORY_ADJUSTMENTS_ENABLED',
        false
    ),


    /*
    |--------------------------------------------------------------------------
    | Merchant Lifecycle Management
    |--------------------------------------------------------------------------
    */

    'merchant_lifecycle_enabled' => env(
        'MARKETPLACE_MERCHANT_LIFECYCLE_ENABLED',
        false
    ),



    /*
    |--------------------------------------------------------------------------
    | IVISION Marketplace Management
    |--------------------------------------------------------------------------
    */

    'enabled' => env('MARKETPLACE_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Marketplace Permissions
    |--------------------------------------------------------------------------
    */

    'permissions' => [
        'marketplace.returns.create' => 'Create return requests',
        'marketplace.returns.receive' => 'Receive returned items',
        'marketplace.returns.complete' => 'Complete received returns',

        // Merchant Verification
        'marketplace.merchants.verification.view' => 'View merchant verification applications',
        'marketplace.merchants.verification.submit' => 'Submit merchant verification applications',
        'marketplace.merchants.verification.review' => 'Review merchant verification applications',


        // Marketplace Overview
        'marketplace.overview.view' => 'View marketplace overview',
        'marketplace.activity.view' => 'View marketplace activity',

        // Storefront Management
        'marketplace.stores.view' => 'View storefronts',
        'marketplace.stores.create' => 'Create storefronts',
        'marketplace.stores.update' => 'Update storefronts',
        'marketplace.stores.approve' => 'Approve storefronts',
        'marketplace.stores.reject' => 'Reject storefronts',
        'marketplace.stores.suspend' => 'Suspend storefronts',
        'marketplace.stores.reactivate' => 'Reactivate storefronts',
        'marketplace.stores.archive' => 'Archive storefronts',

        // Merchant Management
        'marketplace.merchants.view' => 'View merchants',
        'marketplace.merchants.update' => 'Update merchants',
        'marketplace.merchants.suspend' => 'Suspend merchants',
        'marketplace.merchants.reactivate' => 'Reactivate merchants',

        // Business Categories
        'marketplace.business_categories.view' => 'View business categories',
        'marketplace.business_categories.create' => 'Create business categories',
        'marketplace.business_categories.update' => 'Update business categories',
        'marketplace.business_categories.archive' => 'Archive business categories',

        // Product Catalogue
        'marketplace.products.view' => 'View products',
        'marketplace.products.create' => 'Create products',
        'marketplace.products.update' => 'Update products',
        'marketplace.products.approve' => 'Approve products',
        'marketplace.products.reject' => 'Reject products',
        'marketplace.products.suspend' => 'Suspend products',
        'marketplace.products.reactivate' => 'Reactivate products',
        'marketplace.products.archive' => 'Archive products',

        // Product Categories
        'marketplace.categories.view' => 'View product categories',
        'marketplace.categories.create' => 'Create product categories',
        'marketplace.categories.update' => 'Update product categories',
        'marketplace.categories.archive' => 'Archive product categories',

        // Brand Management
        'marketplace.brands.view' => 'View brands',
        'marketplace.brands.create' => 'Create brands',
        'marketplace.brands.update' => 'Update brands',
        'marketplace.brands.archive' => 'Archive brands',

        // Product Variants
        'marketplace.variants.view' => 'View product variants',
        'marketplace.variants.create' => 'Create product variants',
        'marketplace.variants.update' => 'Update product variants',
        'marketplace.variants.archive' => 'Archive product variants',

        // Inventory Management
        'marketplace.inventory.view' => 'View inventory',
        'marketplace.inventory.adjust' => 'Adjust inventory',
        'marketplace.inventory.history' => 'View inventory history',

        // Pricing Management
        'marketplace.pricing.view' => 'View product pricing',
        'marketplace.pricing.update' => 'Update product pricing',
        'marketplace.pricing.history' => 'View pricing history',

        // Promotions and Discounts
        'marketplace.promotions.view' => 'View promotions',
        'marketplace.promotions.create' => 'Create promotions',
        'marketplace.promotions.update' => 'Update promotions',
        'marketplace.promotions.activate' => 'Activate promotions',
        'marketplace.promotions.archive' => 'Archive promotions',

        // Order Management
        'marketplace.orders.view' => 'View orders',
        'marketplace.orders.update' => 'Update orders',
        'marketplace.orders.cancel' => 'Cancel orders',

        // Returns and Refunds
        'marketplace.returns.view' => 'View returns',
        'marketplace.returns.approve' => 'Approve returns',
        'marketplace.returns.reject' => 'Reject returns',
        'marketplace.refunds.view' => 'View refunds',
        'marketplace.refunds.process' => 'Process refunds',

        // Reviews and Ratings
        'marketplace.reviews.view' => 'View reviews',
        'marketplace.reviews.moderate' => 'Moderate reviews',
        'marketplace.reviews.remove' => 'Remove reviews',

        // Commission Management
        'marketplace.commissions.view' => 'View commission rules',
        'marketplace.commissions.create' => 'Create commission rules',
        'marketplace.commissions.update' => 'Update commission rules',
        'marketplace.commissions.archive' => 'Archive commission rules',

        // Merchant Finance
        'marketplace.transactions.view' => 'View merchant transactions',
        'marketplace.payouts.view' => 'View merchant payouts',
        'marketplace.payouts.approve' => 'Approve merchant payouts',
        'marketplace.payouts.process' => 'Process merchant payouts',

        // Marketplace Compliance
        'marketplace.compliance.view' => 'View marketplace compliance',
        'marketplace.compliance.review' => 'Review compliance cases',
        'marketplace.compliance.enforce' => 'Enforce compliance decisions',

        // Marketplace Analytics
        'marketplace.analytics.view' => 'View marketplace analytics',
        'marketplace.analytics.export' => 'Export marketplace reports',

        // Marketplace Settings
        'marketplace.settings.view' => 'View marketplace settings',
        'marketplace.settings.update' => 'Update marketplace settings',

        // Marketplace Audit Logs
        'marketplace.audit.view' => 'View marketplace audit logs',
        'marketplace.audit.export' => 'Export marketplace audit logs',

    ],

];
