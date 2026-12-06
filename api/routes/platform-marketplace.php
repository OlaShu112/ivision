<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\MarketplaceManagement\ProductWriteController;
use App\Http\Controllers\Admin\MarketplaceManagement\ProductApprovalController;

use App\Http\Controllers\Admin\MarketplaceManagement\ProductCatalogueController;
use App\Http\Controllers\Admin\MarketplaceManagement\StorefrontApprovalController;
use App\Http\Controllers\Admin\MarketplaceManagement\BusinessCategoryManagementController;
use App\Http\Controllers\Admin\MarketplaceManagement\MerchantLifecycleController;
use App\Http\Controllers\Admin\MarketplaceManagement\MerchantVerificationQueueController;
use App\Http\Controllers\Admin\MarketplaceManagement\MerchantVerificationController;
use App\Http\Controllers\Admin\MarketplaceManagement\MerchantManagementController;

use App\Http\Controllers\Admin\MarketplaceManagement\MarketplaceOverviewController;
use App\Http\Controllers\Admin\MarketplaceManagement\MarketplaceActivityController;
use App\Http\Controllers\Admin\MarketplaceManagement\StorefrontManagementController;

/*
|--------------------------------------------------------------------------
| IVISION Marketplace Management
|--------------------------------------------------------------------------
*/

Route::prefix('admin/marketplace')
    ->name('admin.marketplace.')
    ->middleware([
        'auth:sanctum',
        'admin',
        'throttle:120,1',
    ])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Marketplace Overview
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/overview',
            [MarketplaceOverviewController::class, 'index']
        )
            ->middleware(
                'marketplace.permission:marketplace.overview.view'
            )
            ->name('overview');

        /*
        |--------------------------------------------------------------------------
        | Marketplace Activity
        |--------------------------------------------------------------------------
        */

        Route::prefix('activity')
            ->name('activity.')
            ->middleware(
                'marketplace.permission:marketplace.activity.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [MarketplaceActivityController::class, 'index']
                )->name('index');

                Route::get(
                    '/statistics',
                    [MarketplaceActivityController::class, 'statistics']
                )->name('statistics');

                Route::get(
                    '/types',
                    [MarketplaceActivityController::class, 'types']
                )->name('types');

                Route::get(
                    '/{id}',
                    [MarketplaceActivityController::class, 'show']
                )
                    ->whereNumber('id')
                    ->name('show');
            });

        /*
        |--------------------------------------------------------------------------
        | Storefront Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('storefronts')
            ->name('storefronts.')
            ->group(function () {

                /*
                |--------------------------------------------------------------------------
                | Storefront Read Operations
                |--------------------------------------------------------------------------
                */

                Route::middleware(
                    'marketplace.permission:marketplace.stores.view'
                )->group(function () {

                    Route::get(
                        '/',
                        [StorefrontManagementController::class, 'index']
                    )->name('index');

                    Route::get(
                        '/statistics',
                        [StorefrontManagementController::class, 'statistics']
                    )->name('statistics');

                    Route::get(
                        '/categories',
                        [StorefrontManagementController::class, 'categories']
                    )->name('categories');

                    Route::get(
                        '/{store}',
                        [StorefrontManagementController::class, 'show']
                    )
                        ->whereNumber('store')
                        ->name('show');
                });

                /*
                |--------------------------------------------------------------------------
                | Eligible Storefront Owners
                |--------------------------------------------------------------------------
                */

                Route::get(
                    '/eligible-owners',
                    [StorefrontManagementController::class, 'eligibleOwners']
                )
                    ->middleware(
                        'marketplace.permission:marketplace.stores.create'
                    )
                    ->name('eligible-owners');

                /*
                |--------------------------------------------------------------------------
                | Create Storefront
                |--------------------------------------------------------------------------
                */

                Route::post(
                    '/',
                    [StorefrontManagementController::class, 'store']
                )
                    ->middleware([
                        'marketplace.permission:marketplace.stores.create',
                        'throttle:20,1',
                    ])
                    ->name('store');

                /*
                |--------------------------------------------------------------------------
                | Update Storefront
                |--------------------------------------------------------------------------
                */

                Route::patch(
                    '/{store}',
                    [StorefrontManagementController::class, 'update']
                )
                    ->whereNumber('store')
                    ->middleware([
                        'marketplace.permission:marketplace.stores.update',
                        'throttle:30,1',
                    ])
                    ->name('update');

                /*
                |--------------------------------------------------------------------------
                | Approve Storefront
                |--------------------------------------------------------------------------
                */

                Route::post(
                    '/{store}/approve',
                    [StorefrontManagementController::class, 'approve']
                )
                    ->whereNumber('store')
                    ->middleware([
                        'marketplace.permission:marketplace.stores.approve',
                        'throttle:20,1',
                    ])
                    ->name('approve');

                /*
                |--------------------------------------------------------------------------
                | Reject Storefront
                |--------------------------------------------------------------------------
                */

                Route::post(
                    '/{store}/reject',
                    [StorefrontManagementController::class, 'reject']
                )
                    ->whereNumber('store')
                    ->middleware([
                        'marketplace.permission:marketplace.stores.reject',
                        'throttle:20,1',
                    ])
                    ->name('reject');

                /*
                |--------------------------------------------------------------------------
                | Suspend Storefront
                |--------------------------------------------------------------------------
                */

                Route::post(
                    '/{store}/suspend',
                    [StorefrontManagementController::class, 'suspend']
                )
                    ->whereNumber('store')
                    ->middleware([
                        'marketplace.permission:marketplace.stores.suspend',
                        'throttle:20,1',
                    ])
                    ->name('suspend');

                /*
                |--------------------------------------------------------------------------
                | Reactivate Storefront
                |--------------------------------------------------------------------------
                */

                Route::post(
                    '/{store}/reactivate',
                    [StorefrontManagementController::class, 'reactivate']
                )
                    ->whereNumber('store')
                    ->middleware([
                        'marketplace.permission:marketplace.stores.reactivate',
                        'throttle:20,1',
                    ])
                    ->name('reactivate');
            });

        /*
        |--------------------------------------------------------------------------
        | Merchant Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('merchants')
            ->name('merchants.')
            ->middleware(
                'marketplace.permission:marketplace.merchants.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [MerchantManagementController::class, 'index']
                )->name('index');

                Route::get(
                    '/statistics',
                    [MerchantManagementController::class, 'statistics']
                )->name('statistics');

                Route::get(
                    '/categories',
                    [MerchantManagementController::class, 'categories']
                )->name('categories');

                Route::get(
                    '/capabilities',
                    [MerchantManagementController::class, 'capabilities']
                )->name('capabilities');

                Route::get(
                    '/{merchant}/profile',
                    [MerchantManagementController::class, 'profile']
                )
                    ->whereNumber('merchant')
                    ->name('profile');

                Route::patch(
                    '/{merchant}/profile',
                    [MerchantManagementController::class, 'update']
                )
                    ->whereNumber('merchant')
                    ->middleware([
                        'marketplace.permission:marketplace.merchants.update',
                        'throttle:30,1',
                    ])
                    ->name('profile.update');

                Route::get(
                    '/{merchant}',
                    [MerchantManagementController::class, 'show']
                )
                    ->whereNumber('merchant')
                    ->name('show');

            });


        /*
        |--------------------------------------------------------------------------
        | Merchant Verification Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('merchants/{merchant}/verification')
            ->name('merchants.verification.')
            ->where(['merchant' => '[0-9]+'])
            ->middleware(
                'marketplace.permission:marketplace.merchants.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [MerchantVerificationController::class, 'index']
                )
                    ->middleware(
                        'marketplace.permission:marketplace.merchants.verification.view'
                    )
                    ->name('index');

                Route::get(
                    '/{application}',
                    [MerchantVerificationController::class, 'show']
                )
                    ->whereNumber('application')
                    ->middleware(
                        'marketplace.permission:marketplace.merchants.verification.view'
                    )
                    ->name('show');

                Route::post(
                    '/',
                    [MerchantVerificationController::class, 'submit']
                )
                    ->middleware([
                        'marketplace.permission:marketplace.merchants.verification.submit',
                        'throttle:20,1',
                    ])
                    ->name('submit');

                Route::post(
                    '/{application}/approve',
                    [MerchantVerificationController::class, 'approve']
                )
                    ->whereNumber('application')
                    ->middleware([
                        'marketplace.permission:marketplace.merchants.verification.review',
                        'throttle:20,1',
                    ])
                    ->name('approve');

                Route::post(
                    '/{application}/reject',
                    [MerchantVerificationController::class, 'reject']
                )
                    ->whereNumber('application')
                    ->middleware([
                        'marketplace.permission:marketplace.merchants.verification.review',
                        'throttle:20,1',
                    ])
                    ->name('reject');
            });


        /*
        |--------------------------------------------------------------------------
        | Central Merchant Verification Queue
        |--------------------------------------------------------------------------
        */

        Route::prefix('merchant-verification')
            ->name('merchant-verification.')
            ->middleware([
                'marketplace.permission:marketplace.merchants.view',
                'marketplace.permission:marketplace.merchants.verification.view',
            ])
            ->group(function () {

                Route::get(
                    '/queue',
                    [MerchantVerificationQueueController::class, 'index']
                )->name('queue');

                Route::get(
                    '/statistics',
                    [MerchantVerificationQueueController::class, 'statistics']
                )->name('statistics');

            });


        /*
        |--------------------------------------------------------------------------
        | Merchant Lifecycle Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('merchants/{merchant}/lifecycle')
            ->name('merchants.lifecycle.')
            ->where(['merchant' => '[0-9]+'])
            ->middleware(
                'marketplace.permission:marketplace.merchants.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [MerchantLifecycleController::class, 'show']
                )->name('show');

                Route::get(
                    '/history',
                    [MerchantLifecycleController::class, 'history']
                )->name('history');

                Route::post(
                    '/suspend',
                    [MerchantLifecycleController::class, 'suspend']
                )
                    ->middleware([
                        'marketplace.permission:marketplace.merchants.suspend',
                        'throttle:20,1',
                    ])
                    ->name('suspend');

                Route::post(
                    '/reactivate',
                    [MerchantLifecycleController::class, 'reactivate']
                )
                    ->middleware([
                        'marketplace.permission:marketplace.merchants.reactivate',
                        'throttle:20,1',
                    ])
                    ->name('reactivate');

            });


        /*
        |--------------------------------------------------------------------------
        | Business Categories Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('business-categories')
            ->name('business-categories.')
            ->middleware(
                'marketplace.permission:marketplace.business_categories.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [BusinessCategoryManagementController::class, 'index']
                )->name('index');

                Route::get(
                    '/statistics',
                    [BusinessCategoryManagementController::class, 'statistics']
                )->name('statistics');

                Route::get(
                    '/capabilities',
                    [BusinessCategoryManagementController::class, 'capabilities']
                )->name('capabilities');

                Route::get(
                    '/{category}',
                    [BusinessCategoryManagementController::class, 'show']
                )
                    ->whereNumber('category')
                    ->name('show');

                Route::post(
                    '/',
                    [BusinessCategoryManagementController::class, 'store']
                )
                    ->middleware([
                        'marketplace.permission:marketplace.business_categories.create',
                        'throttle:30,1',
                    ])
                    ->name('store');

                Route::patch(
                    '/{category}',
                    [BusinessCategoryManagementController::class, 'update']
                )
                    ->whereNumber('category')
                    ->middleware([
                        'marketplace.permission:marketplace.business_categories.update',
                        'throttle:30,1',
                    ])
                    ->name('update');

                Route::post(
                    '/{category}/activate',
                    [BusinessCategoryManagementController::class, 'activate']
                )
                    ->whereNumber('category')
                    ->middleware([
                        'marketplace.permission:marketplace.business_categories.update',
                        'throttle:20,1',
                    ])
                    ->name('activate');

                Route::post(
                    '/{category}/deactivate',
                    [BusinessCategoryManagementController::class, 'deactivate']
                )
                    ->whereNumber('category')
                    ->middleware([
                        'marketplace.permission:marketplace.business_categories.archive',
                        'throttle:20,1',
                    ])
                    ->name('deactivate');

            });


        /*
        |--------------------------------------------------------------------------
        | Storefront Approvals
        |--------------------------------------------------------------------------
        */

        Route::prefix('storefront-approvals')
            ->name('storefront-approvals.')
            ->middleware(
                'marketplace.permission:marketplace.stores.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [StorefrontApprovalController::class, 'index']
                )->name('index');

                Route::get(
                    '/statistics',
                    [StorefrontApprovalController::class, 'statistics']
                )->name('statistics');

            });


        /*
        |--------------------------------------------------------------------------
        | Product Catalogue Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('products')
            ->name('products.')
            ->middleware(
                'marketplace.permission:marketplace.products.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [ProductCatalogueController::class, 'index']
                )->name('index');

                Route::get(
                    '/statistics',
                    [ProductCatalogueController::class, 'statistics']
                )->name('statistics');

                Route::get(
                    '/options',
                    [ProductCatalogueController::class, 'options']
                )->name('options');

                Route::get(
                    '/capabilities',
                    [ProductCatalogueController::class, 'capabilities']
                )->name('capabilities');

                Route::get(
                    '/{product}',
                    [ProductCatalogueController::class, 'show']
                )
                    ->whereNumber('product')
                    ->name('show');

            });


        /*
        |--------------------------------------------------------------------------
        | Product Write Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('products')
            ->name('products.')
            ->middleware(
                'marketplace.permission:marketplace.products.view'
            )
            ->group(function () {

                Route::post(
                    '/',
                    [ProductWriteController::class, 'store']
                )
                    ->middleware([
                        'marketplace.permission:marketplace.products.create',
                        'throttle:20,1',
                    ])
                    ->name('store');

                Route::patch(
                    '/{product}',
                    [ProductWriteController::class, 'update']
                )
                    ->whereNumber('product')
                    ->middleware([
                        'marketplace.permission:marketplace.products.update',
                        'throttle:20,1',
                    ])
                    ->name('update');

                Route::get(
                    '/{product}/approval-history',
                    [ProductApprovalController::class, 'history']
                )
                    ->whereNumber('product')
                    ->name('approval-history');

                Route::post(
                    '/{product}/approval/{operation}',
                    [ProductApprovalController::class, 'transition']
                )
                    ->whereNumber('product')
                    ->whereIn('operation', [
                        'submit',
                        'approve',
                        'reject',
                        'suspend',
                        'reactivate',
                        'archive',
                    ])
                    ->middleware('throttle:20,1')
                    ->name('approval.transition');

            });

        /*
        |--------------------------------------------------------------------------
        | Central Product Approval Queue
        |--------------------------------------------------------------------------
        */

        Route::prefix('product-approvals')
            ->name('product-approvals.')
            ->middleware(
                'marketplace.permission:marketplace.products.view'
            )
            ->group(function () {

                Route::get(
                    '/',
                    [ProductApprovalController::class, 'index']
                )->name('index');

                Route::get(
                    '/statistics',
                    [ProductApprovalController::class, 'statistics']
                )->name('statistics');

            });


        /*
        |--------------------------------------------------------------------------
        | IVISION PRODUCT CATEGORIES AND BRANDS
        |--------------------------------------------------------------------------
        */


        Route::prefix('product-categories')
            ->name('product-categories.')
            ->middleware('marketplace.permission:marketplace.categories.view')
            ->controller(\App\Http\Controllers\Admin\MarketplaceManagement\ProductCategoryManagementController::class)
            ->group(function () {

                Route::get('/', 'index')->name('index');

                Route::get('/statistics', 'statistics')
                    ->name('statistics');

                Route::get('/options', 'options')
                    ->name('options');

                Route::get('/capabilities', 'capabilities')
                    ->name('capabilities');

                Route::get('/{id}', 'show')
                    ->whereNumber('id')
                    ->name('show');

                Route::post('/', 'store')
                    ->middleware([
                        'marketplace.permission:marketplace.categories.create',
                        'throttle:30,1',
                    ])
                    ->name('store');

                Route::patch('/{id}', 'update')
                    ->whereNumber('id')
                    ->middleware([
                        'marketplace.permission:marketplace.categories.update',
                        'throttle:30,1',
                    ])
                    ->name('update');

                Route::post('/{id}/archive', 'archive')
                    ->whereNumber('id')
                    ->middleware([
                        'marketplace.permission:marketplace.categories.archive',
                        'throttle:20,1',
                    ])
                    ->name('archive');

                Route::post('/{id}/reactivate', 'reactivate')
                    ->whereNumber('id')
                    ->middleware([
                        'marketplace.permission:marketplace.categories.update',
                        'throttle:20,1',
                    ])
                    ->name('reactivate');

            });


        Route::prefix('brands')
            ->name('brands.')
            ->middleware('marketplace.permission:marketplace.brands.view')
            ->controller(\App\Http\Controllers\Admin\MarketplaceManagement\BrandManagementController::class)
            ->group(function () {

                Route::get('/', 'index')->name('index');

                Route::get('/statistics', 'statistics')
                    ->name('statistics');

                Route::get('/options', 'options')
                    ->name('options');

                Route::get('/capabilities', 'capabilities')
                    ->name('capabilities');

                Route::get('/{id}', 'show')
                    ->whereNumber('id')
                    ->name('show');

                Route::post('/', 'store')
                    ->middleware([
                        'marketplace.permission:marketplace.brands.create',
                        'throttle:30,1',
                    ])
                    ->name('store');

                Route::patch('/{id}', 'update')
                    ->whereNumber('id')
                    ->middleware([
                        'marketplace.permission:marketplace.brands.update',
                        'throttle:30,1',
                    ])
                    ->name('update');

                Route::post('/{id}/archive', 'archive')
                    ->whereNumber('id')
                    ->middleware([
                        'marketplace.permission:marketplace.brands.archive',
                        'throttle:20,1',
                    ])
                    ->name('archive');

                Route::post('/{id}/reactivate', 'reactivate')
                    ->whereNumber('id')
                    ->middleware([
                        'marketplace.permission:marketplace.brands.update',
                        'throttle:20,1',
                    ])
                    ->name('reactivate');

            });


        /*
        |--------------------------------------------------------------------------
        | IVISION IMAGE AND VARIANT MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::prefix('product-images')
            ->name('product-images.')
            ->middleware(
                'marketplace.permission:marketplace.products.view'
            )
            ->group(function () {

                Route::get('/', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductImageManagementController::class,
                    'index',
                ])->name('index');

                Route::get('/statistics', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductImageManagementController::class,
                    'statistics',
                ])->name('statistics');

                Route::get('/products/{product}', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductImageManagementController::class,
                    'gallery',
                ])->whereNumber('product')->name('gallery');

                Route::middleware([
                    'marketplace.permission:marketplace.products.update',
                    'throttle:30,1',
                ])->group(function () {

                    Route::post('/products/{product}', [
                        \App\Http\Controllers\Admin\MarketplaceManagement\ProductImageManagementController::class,
                        'store',
                    ])->whereNumber('product')->name('store');

                    Route::patch('/products/{product}/{image}', [
                        \App\Http\Controllers\Admin\MarketplaceManagement\ProductImageManagementController::class,
                        'update',
                    ])->whereNumber(['product', 'image'])->name('update');

                    Route::delete('/products/{product}/{image}', [
                        \App\Http\Controllers\Admin\MarketplaceManagement\ProductImageManagementController::class,
                        'destroy',
                    ])->whereNumber(['product', 'image'])->name('destroy');

                });

            });

        Route::prefix('product-variants')
            ->name('product-variants.')
            ->middleware(
                'marketplace.permission:marketplace.variants.view'
            )
            ->group(function () {

                Route::get('/', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductVariantManagementController::class,
                    'index',
                ])->name('index');

                Route::get('/statistics', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductVariantManagementController::class,
                    'statistics',
                ])->name('statistics');

                Route::get('/{variant}', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductVariantManagementController::class,
                    'show',
                ])->whereNumber('variant')->name('show');

            });


        /*
        |--------------------------------------------------------------------------
        | IVISION INVENTORY MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::prefix('inventory')
            ->name('inventory.')
            ->middleware(
                'marketplace.permission:marketplace.inventory.view'
            )
            ->group(function () {

                Route::get('/', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryManagementController::class,
                    'index',
                ])->name('index');

                Route::get('/statistics', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryManagementController::class,
                    'statistics',
                ])->name('statistics');

                Route::get('/options', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryManagementController::class,
                    'options',
                ])->name('options');

                Route::get('/movements', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryMovementController::class,
                    'index',
                ])->middleware(
                    'marketplace.permission:marketplace.inventory.history'
                )->name('movements');

                Route::get('/{variant}', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryManagementController::class,
                    'show',
                ])->whereNumber('variant')->name('show');

            });


        /*
        |--------------------------------------------------------------------------
        | IVISION PRODUCT VARIANT WRITE OPERATIONS
        |--------------------------------------------------------------------------
        */

        Route::prefix('product-variants')
            ->name('product-variants.')
            ->middleware(
                'marketplace.permission:marketplace.variants.view'
            )
            ->group(function () {

                Route::get('/capabilities', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductVariantWriteController::class,
                    'capabilities',
                ])->name('capabilities');

                Route::post('/', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductVariantWriteController::class,
                    'store',
                ])->middleware([
                    'marketplace.permission:marketplace.variants.create',
                    'marketplace.permission:marketplace.pricing.update',
                    'throttle:30,1',
                ])->name('store');

                Route::patch('/{variant}', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\ProductVariantWriteController::class,
                    'update',
                ])->whereNumber('variant')
                    ->middleware([
                        'marketplace.permission:marketplace.variants.update',
                        'throttle:30,1',
                    ])->name('update');

            });


        /*
        |--------------------------------------------------------------------------
        | IVISION INVENTORY STOCK ADJUSTMENTS
        |--------------------------------------------------------------------------
        */

        Route::prefix('inventory')
            ->name('inventory.')
            ->middleware(
                'marketplace.permission:marketplace.inventory.view'
            )
            ->group(function () {

                Route::get('/capabilities', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryAdjustmentController::class,
                    'capabilities',
                ])->name('capabilities');

                Route::post('/adjustments', [
                    \App\Http\Controllers\Admin\MarketplaceManagement\InventoryAdjustmentController::class,
                    'store',
                ])->middleware([
                    'marketplace.permission:marketplace.inventory.adjust',
                    'throttle:30,1',
                ])->name('adjustments.store');

            });


    /*
    |--------------------------------------------------------------------------
    | IVISION COMMERCE MANAGEMENT DIRECTORY
    |--------------------------------------------------------------------------
    */

    Route::prefix('commerce/{module}')
        ->name('commerce.')
        ->where([
            'module' => 'pricing|promotions|orders|returns|refunds|reviews',
        ])
        ->group(function () {

            Route::get('/', [
                \App\Http\Controllers\Admin\MarketplaceManagement\CommerceDirectoryController::class,
                'index',
            ])->name('index');

            Route::get('/statistics', [
                \App\Http\Controllers\Admin\MarketplaceManagement\CommerceDirectoryController::class,
                'statistics',
            ])->name('statistics');

            Route::get('/{id}', [
                \App\Http\Controllers\Admin\MarketplaceManagement\CommerceDirectoryController::class,
                'show',
            ])->whereNumber('id')->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | IVISION COMMERCE ADMINISTRATIVE OPERATIONS
    |--------------------------------------------------------------------------
    */

    Route::prefix('commerce-operations')
        ->name('commerce-operations.')
        ->controller(
            \App\Http\Controllers\Admin\MarketplaceManagement\CommerceOperationsController::class
        )
        ->group(function () {

            Route::get('/capabilities', 'capabilities')
                ->name('capabilities');

            Route::patch('/pricing/{id}', 'updatePrice')
                ->whereNumber('id')
                ->middleware([
                    'marketplace.permission:marketplace.pricing.update',
                    'throttle:30,1',
                ])
                ->name('pricing.update');

            Route::get('/pricing/{id}/history', 'priceHistory')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.pricing.history'
                )
                ->name('pricing.history');

            Route::post('/promotions', 'createPromotion')
                ->middleware([
                    'marketplace.permission:marketplace.promotions.create',
                    'throttle:30,1',
                ])
                ->name('promotions.create');

            Route::patch('/promotions/{id}', 'updatePromotion')
                ->whereNumber('id')
                ->middleware([
                    'marketplace.permission:marketplace.promotions.update',
                    'throttle:30,1',
                ])
                ->name('promotions.update');

            Route::post('/promotions/{id}/status', 'promotionStatus')
                ->whereNumber('id')
                ->middleware([
                    'marketplace.permission:marketplace.promotions.activate',
                    'throttle:30,1',
                ])
                ->name('promotions.status');

            Route::patch('/orders/{id}', 'updateOrder')
                ->whereNumber('id')
                ->middleware([
                    'marketplace.permission:marketplace.orders.update',
                    'throttle:30,1',
                ])
                ->name('orders.update');

            Route::post('/returns/{id}/decision', 'returnDecision')
                ->whereNumber('id')
                ->middleware('throttle:30,1')
                ->name('returns.decision');

            Route::post('/orders/{id}/refund-request', 'requestRefund')
                ->whereNumber('id')
                ->middleware([
                    'marketplace.permission:marketplace.refunds.process',
                    'throttle:10,1',
                ])
                ->name('refunds.request');

        });


    /*
    |--------------------------------------------------------------------------
    | IVISION COMMERCE COMPLETION
    |--------------------------------------------------------------------------
    */

    Route::prefix('commerce-operations')
        ->name('commerce-completion.')
        ->controller(
            \App\Http\Controllers\Admin\MarketplaceManagement\CommerceCompletionController::class
        )
        ->middleware('throttle:20,1')
        ->group(function () {

            Route::post('/orders/{id}/cancellation-request', 'cancelOrder')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.orders.cancel'
                )
                ->name('orders.cancel');

            Route::post('/orders/{id}/returns', 'createReturn')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.returns.create'
                )
                ->name('returns.create');

            Route::post('/returns/{id}/receive', 'receiveReturn')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.returns.receive'
                )
                ->name('returns.receive');

            Route::patch('/reviews/{id}/moderation', 'moderateReview')
                ->whereNumber('id')
                ->name('reviews.moderate');

        });


    /*
    |--------------------------------------------------------------------------
    | IVISION COMMERCE FINALISATION
    |--------------------------------------------------------------------------
    */

    Route::prefix('commerce-operations')
        ->name('commerce-finalisation.')
        ->controller(
            \App\Http\Controllers\Admin\MarketplaceManagement\CommerceFinalisationController::class
        )
        ->middleware('throttle:20,1')
        ->group(function () {

            Route::post(
                '/promotions/{id}/archive',
                'archivePromotion'
            )
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.promotions.archive'
                )
                ->name('promotions.archive');

            Route::post(
                '/returns/{id}/complete',
                'completeReturn'
            )
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.returns.complete'
                )
                ->name('returns.complete');

        });


    /*
    |--------------------------------------------------------------------------
    | IVISION STRIPE COMMERCE OPERATIONS
    |--------------------------------------------------------------------------
    */

    Route::prefix('commerce-operations')
        ->name('stripe-commerce.')
        ->controller(
            \App\Http\Controllers\Admin\MarketplaceManagement\StripeCommerceController::class
        )
        ->middleware('throttle:10,1')
        ->group(function () {

            Route::post('/orders/{id}/cancel', 'cancel')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.orders.cancel'
                )
                ->name('orders.cancel');

            Route::post('/refunds/{id}/execute', 'executeRefund')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.refunds.process'
                )
                ->name('refunds.execute');

            Route::post('/refunds/{id}/reconcile', 'reconcileRefund')
                ->whereNumber('id')
                ->middleware(
                    'marketplace.permission:marketplace.refunds.process'
                )
                ->name('refunds.reconcile');

        });

});
