<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureDomainPermission;
use App\Http\Controllers\Admin\Domains\DomainOverviewController;
use App\Http\Controllers\Admin\Domains\DomainExtensionController;
use App\Http\Controllers\Admin\Domains\DomainRegistrarController;

Route::prefix('admin/domains')
    ->name('admin.domains.')
    ->middleware([
        'auth:sanctum',
        'admin',
        'throttle:60,1',
    ])
    ->group(function () {

        Route::get('/overview', DomainOverviewController::class)
            ->middleware(
                EnsureDomainPermission::class . ':domains.view'
            )
            ->name('overview');

        Route::get('/extensions', [
            DomainExtensionController::class,
            'index',
        ])->middleware(
            EnsureDomainPermission::class . ':domains.extensions.view'
        )->name('extensions.index');

        Route::post('/extensions', [
            DomainExtensionController::class,
            'store',
        ])->middleware(
            EnsureDomainPermission::class . ':domains.extensions.manage'
        )->name('extensions.store');

        Route::put('/extensions/{extension}', [
            DomainExtensionController::class,
            'update',
        ])->middleware(
            EnsureDomainPermission::class . ':domains.extensions.manage'
        )->name('extensions.update');

        Route::delete('/extensions/{extension}', [
            DomainExtensionController::class,
            'destroy',
        ])->middleware(
            EnsureDomainPermission::class . ':domains.extensions.manage'
        )->name('extensions.destroy');

        Route::get('/registrars', [
            DomainRegistrarController::class,
            'index',
        ])->middleware(
            EnsureDomainPermission::class . ':domains.registrar.view'
        )->name('registrars.index');

        Route::put('/registrars/{environment}/credentials', [
            DomainRegistrarController::class,
            'update',
        ])->middleware([
            EnsureDomainPermission::class . ':domains.registrar.manage',
            'throttle:5,1',
        ])->whereIn(
            'environment',
            ['sandbox', 'production']
        )->name('registrars.credentials.update');

    });


/*
|--------------------------------------------------------------------------
| IVISION Registrar Connection Operations
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('admin/domains')
    ->middleware([
        'auth:sanctum',
        'admin',
        \App\Http\Middleware\EnsureRegistrarCredentialSecurity::class,
    ])
    ->group(function () {

        \Illuminate\Support\Facades\Route::post(
            'registrars/{environment}/verify',
            [
                \App\Http\Controllers\Admin\Domains\DomainRegistrarConnectionController::class,
                'verify',
            ]
        )
            ->whereIn('environment', ['sandbox', 'production'])
            ->middleware([
                'throttle:5,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.registrar.verify',
            ])
            ->name('admin.domains.registrars.verify');

        \Illuminate\Support\Facades\Route::get(
            'registrars/{environment}/balance',
            [
                \App\Http\Controllers\Admin\Domains\DomainRegistrarConnectionController::class,
                'balance',
            ]
        )
            ->whereIn('environment', ['sandbox', 'production'])
            ->middleware([
                'throttle:10,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.registrar.view',
            ])
            ->name('admin.domains.registrars.balance');
    });


/*
|--------------------------------------------------------------------------
| IVISION Domain Catalogue Operations
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('admin/domains')
    ->middleware([
        'auth:sanctum',
        'admin',
        \App\Http\Middleware\EnsureRegistrarCredentialSecurity::class,
    ])
    ->group(function () {

        \Illuminate\Support\Facades\Route::post(
            'registrars/{environment}/activate',
            [
                \App\Http\Controllers\Admin\Domains\DomainRegistrarActivationController::class,
                'activate',
            ]
        )
            ->whereIn('environment', ['sandbox', 'production'])
            ->middleware([
                'throttle:5,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.registrar.activate',
            ])
            ->name('admin.domains.registrars.activate');

        \Illuminate\Support\Facades\Route::post(
            'registrars/{environment}/deactivate',
            [
                \App\Http\Controllers\Admin\Domains\DomainRegistrarActivationController::class,
                'deactivate',
            ]
        )
            ->whereIn('environment', ['sandbox', 'production'])
            ->middleware([
                'throttle:5,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.registrar.activate',
            ])
            ->name('admin.domains.registrars.deactivate');

        \Illuminate\Support\Facades\Route::post(
            'extensions/synchronise',
            [
                \App\Http\Controllers\Admin\Domains\DomainCatalogueOperationsController::class,
                'synchronise',
            ]
        )
            ->middleware([
                'throttle:2,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.extensions.manage',
            ])
            ->name('admin.domains.extensions.synchronise');

        \Illuminate\Support\Facades\Route::get(
            'registrar-pricing',
            [
                \App\Http\Controllers\Admin\Domains\DomainCatalogueOperationsController::class,
                'pricing',
            ]
        )
            ->middleware([
                'throttle:10,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.pricing.view',
            ])
            ->name('admin.domains.registrar-pricing');

        \Illuminate\Support\Facades\Route::post(
            'availability',
            [
                \App\Http\Controllers\Admin\Domains\DomainCatalogueOperationsController::class,
                'availability',
            ]
        )
            ->middleware([
                'throttle:20,1',
                \App\Http\Middleware\EnsureDomainPermission::class
                    . ':domains.view',
            ])
            ->name('admin.domains.availability');

    });


/*
|--------------------------------------------------------------------------
| IVISION Domain Retail Pricing and Promotions
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('admin/domains')
    ->middleware(['auth:sanctum', 'admin', 'throttle:30,1'])
    ->group(function () {

        $pricing = \App\Http\Controllers\Admin\Domains\DomainRetailPricingController::class;
        $promotions = \App\Http\Controllers\Admin\Domains\DomainPromotionController::class;
        $permission = \App\Http\Middleware\EnsureDomainPermission::class;

        \Illuminate\Support\Facades\Route::get(
            'prices', [$pricing, 'index']
        )->middleware($permission . ':domains.pricing.view')
         ->name('admin.domains.prices.index');

        \Illuminate\Support\Facades\Route::post(
            'prices', [$pricing, 'store']
        )->middleware($permission . ':domains.pricing.manage')
         ->name('admin.domains.prices.store');

        \Illuminate\Support\Facades\Route::put(
            'prices/{price}', [$pricing, 'update']
        )->middleware($permission . ':domains.pricing.manage')
         ->name('admin.domains.prices.update');

        \Illuminate\Support\Facades\Route::post(
            'prices/{price}/deactivate', [$pricing, 'deactivate']
        )->middleware($permission . ':domains.pricing.activate')
         ->name('admin.domains.prices.deactivate');

        \Illuminate\Support\Facades\Route::get(
            'promotions', [$promotions, 'index']
        )->middleware($permission . ':domains.promotions.manage')
         ->name('admin.domains.promotions.index');

        \Illuminate\Support\Facades\Route::post(
            'promotions', [$promotions, 'store']
        )->middleware($permission . ':domains.promotions.manage')
         ->name('admin.domains.promotions.store');

        \Illuminate\Support\Facades\Route::put(
            'promotions/{promotion}', [$promotions, 'update']
        )->middleware($permission . ':domains.promotions.manage')
         ->name('admin.domains.promotions.update');

    });


/*
|--------------------------------------------------------------------------
| IVISION Public Domain Marketplace
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('domains')
    ->middleware('throttle:30,1')
    ->group(function () {

        $controller =
            \App\Http\Controllers\Domains\PublicDomainController::class;

        \Illuminate\Support\Facades\Route::get(
            'extensions', [$controller, 'extensions']
        )->name('domains.public.extensions');

        \Illuminate\Support\Facades\Route::get(
            'pricing', [$controller, 'pricing']
        )->name('domains.public.pricing');

        \Illuminate\Support\Facades\Route::get(
            'search', [$controller, 'search']
        )->middleware('throttle:5,1')
         ->name('domains.public.search');

    });


/*
|--------------------------------------------------------------------------
| IVISION Domain Retail Price Activation
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::post(
    'admin/domains/prices/{price}/activate',
    [
        \App\Http\Controllers\Admin\Domains\DomainPriceActivationController::class,
        'activate',
    ]
)->middleware([
    'auth:sanctum',
    'admin',
    'throttle:10,1',
    \App\Http\Middleware\EnsureDomainPermission::class
        . ':domains.pricing.activate',
])->name('admin.domains.prices.activate');



/*
|--------------------------------------------------------------------------
| IVISION Domain Pricing Currency Conversion
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::put(
    'admin/domains/prices/{price}/currency-conversion',
    [
        \App\Http\Controllers\Admin\Domains\DomainPriceCurrencyController::class,
        'update',
    ]
)->middleware([
    'auth:sanctum',
    'admin',
    'throttle:10,1',
    \App\Http\Middleware\EnsureDomainPermission::class
        . ':domains.pricing.manage',
    \App\Http\Middleware\EnsureDomainPermission::class
        . ':domains.pricing.activate',
])->name('admin.domains.prices.currency-conversion');



/*
|--------------------------------------------------------------------------
| IVISION Domain Promotion Status Management
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('admin/domains')
    ->middleware([
        'auth:sanctum',
        'admin',
        'throttle:20,1',
        \App\Http\Middleware\EnsureDomainPermission::class
            . ':domains.promotions.manage',
    ])
    ->group(function () {

        $controller =
            \App\Http\Controllers\Admin\Domains\DomainPromotionStatusController::class;

        \Illuminate\Support\Facades\Route::post(
            'promotions/{promotion}/activate',
            [$controller, 'activate']
        )->name('admin.domains.promotions.activate');

        \Illuminate\Support\Facades\Route::post(
            'promotions/{promotion}/deactivate',
            [$controller, 'deactivate']
        )->name('admin.domains.promotions.deactivate');
    });



/*
|--------------------------------------------------------------------------
| IVISION Domain Basket and Quotations
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('domains')
    ->group(function () {

        $controller =
            \App\Http\Controllers\Domains\DomainBasketController::class;

        \Illuminate\Support\Facades\Route::post(
            'quote',
            [$controller, 'quote']
        )->middleware('throttle:5,1')
            ->name('domains.public.quote');

        \Illuminate\Support\Facades\Route::middleware([
            'auth:sanctum',
            'throttle:20,1',
        ])->group(function () use ($controller) {

            \Illuminate\Support\Facades\Route::get(
                'basket',
                [$controller, 'index']
            )->name('domains.basket.index');

            \Illuminate\Support\Facades\Route::post(
                'basket/items',
                [$controller, 'store']
            )->middleware('throttle:5,1')
                ->name('domains.basket.store');

            \Illuminate\Support\Facades\Route::delete(
                'basket/items/{item}',
                [$controller, 'destroy']
            )->whereNumber('item')
                ->name('domains.basket.destroy');

        });
    });



/*
|--------------------------------------------------------------------------
| IVISION Domain Publication and Promotional Pricing
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::get(
    'domains/promotional-pricing',
    [
        \App\Http\Controllers\Domains\DomainPublicPricingController::class,
        'index',
    ]
)->middleware('throttle:20,1')
    ->name('domains.public.promotional-pricing');

\Illuminate\Support\Facades\Route::put(
    'admin/domains/extensions/{extension}/publication',
    [
        \App\Http\Controllers\Admin\Domains\DomainExtensionPublicationController::class,
        'update',
    ]
)->middleware([
    'auth:sanctum',
    'admin',
    'throttle:10,1',
    \App\Http\Middleware\EnsureDomainPermission::class
        . ':domains.extensions.manage',
    \App\Http\Middleware\EnsureDomainPermission::class
        . ':domains.pricing.activate',
])->name('admin.domains.extensions.publication');



/*
|--------------------------------------------------------------------------
| IVISION Domain Registrants and Checkout Review
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('domains')
    ->middleware([
        'auth:sanctum',
        'throttle:20,1',
    ])
    ->group(function () {

        $contacts =
            \App\Http\Controllers\Domains\DomainContactController::class;

        $checkout =
            \App\Http\Controllers\Domains\DomainCheckoutController::class;

        \Illuminate\Support\Facades\Route::get(
            'contacts',
            [$contacts, 'index']
        )->name('domains.contacts.index');

        \Illuminate\Support\Facades\Route::post(
            'contacts',
            [$contacts, 'store']
        )->name('domains.contacts.store');

        \Illuminate\Support\Facades\Route::put(
            'contacts/{contact}',
            [$contacts, 'update']
        )->whereNumber('contact')
            ->name('domains.contacts.update');

        \Illuminate\Support\Facades\Route::delete(
            'contacts/{contact}',
            [$contacts, 'destroy']
        )->whereNumber('contact')
            ->name('domains.contacts.destroy');

        \Illuminate\Support\Facades\Route::post(
            'checkout/review',
            [$checkout, 'review']
        )->middleware('throttle:3,1')
            ->name('domains.checkout.review');
    });



/*
|--------------------------------------------------------------------------
| IVISION Customer Domain Orders
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('domains')
    ->middleware([
        'auth:sanctum',
        'throttle:20,1',
    ])
    ->group(function () {

        $controller =
            \App\Http\Controllers\Domains\DomainOrderController::class;

        \Illuminate\Support\Facades\Route::get(
            'orders',
            [$controller, 'index']
        )->name('domains.orders.index');

        \Illuminate\Support\Facades\Route::get(
            'orders/{reference}',
            [$controller, 'show']
        )->whereUuid('reference')
            ->name('domains.orders.show');

        \Illuminate\Support\Facades\Route::post(
            'orders',
            [$controller, 'store']
        )->middleware('throttle:3,1')
            ->name('domains.orders.store');
    });



/*
|--------------------------------------------------------------------------
| IVISION Domain Payment Sessions
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::prefix('domains')
    ->middleware([
        'auth:sanctum',
        'throttle:20,1',
    ])
    ->group(function () {

        $payments =
            \App\Http\Controllers\Domains\DomainPaymentController::class;

        \Illuminate\Support\Facades\Route::get(
            'payments/readiness',
            [$payments, 'readiness']
        )->name('domains.payments.readiness');

        \Illuminate\Support\Facades\Route::post(
            'orders/{reference}/checkout',
            [$payments, 'checkout']
        )->whereUuid('reference')
            ->middleware('throttle:3,1')
            ->name('domains.payments.checkout');

        \Illuminate\Support\Facades\Route::get(
            'orders/{reference}/payment-status',
            [$payments, 'status']
        )->whereUuid('reference')
            ->name('domains.payments.status');

        \Illuminate\Support\Facades\Route::post(
            'orders/{reference}/recover',
            [
                \App\Http\Controllers\Domains\DomainOrderRecoveryController::class,
                'recover',
            ]
        )->whereUuid('reference')
            ->middleware('throttle:5,1')
            ->name('domains.orders.recover');
    });



/*
|--------------------------------------------------------------------------
| IVISION Domain Stripe Webhook
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Route::post(
    'stripe/domain-webhook',
    [
        \App\Http\Controllers\Domains\DomainStripeWebhookController::class,
        'handle',
    ]
)->name('stripe.domain.webhook');

