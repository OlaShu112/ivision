<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WebsiteTemplates\TemplateCatalogueController;

/*
|--------------------------------------------------------------------------
| IVISION Public Website Template Catalogue
|--------------------------------------------------------------------------
*/

Route::prefix('website-templates')
    ->middleware('throttle:60,1')
    ->group(function () {

        Route::get(
            '/',
            [TemplateCatalogueController::class, 'index']
        );

        Route::get(
            '/featured',
            [TemplateCatalogueController::class, 'featured']
        );

        Route::get(
            '/categories',
            [TemplateCatalogueController::class, 'categories']
        );

        Route::get(
            '/{slug}',
            [TemplateCatalogueController::class, 'show']
        )->where('slug', '[a-z0-9-]+');
    });


/*
|--------------------------------------------------------------------------
| IVISION Administrative Website Template Licence Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'admin',
    'throttle:60,1',
])
    ->prefix('admin/website-templates/licenses')
    ->controller(
        \App\Http\Controllers\Admin\WebsiteTemplates\TemplateLicenseController::class
    )
    ->group(function () {

        Route::get('/', 'index');

        Route::get('/statistics', 'statistics');

        Route::get(
            '/{license}',
            'show'
        )->whereNumber('license');

        Route::get(
            '/{license}/impact',
            'impact'
        )->whereNumber('license');
    });

/*
|--------------------------------------------------------------------------
| IVISION Website Template Assignment Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'seller',
    'throttle:60,1',
])
    ->prefix('seller/website-templates/assignments')
    ->controller(
        \App\Http\Controllers\Seller\WebsiteTemplates\TemplateAssignmentController::class
    )
    ->group(function () {

        Route::get('/', 'index');

        Route::get('/published', 'published');

        Route::get('/changes', 'changes');

        Route::get('/available-upgrade', 'availableUpgrade');

        Route::get(
            '/{template}/switch-report',
            'switchReport'
        )->whereNumber('template');

        Route::post(
            '/select',
            'select'
        )->middleware('throttle:10,1');

        Route::post(
            '/switch',
            'switch'
        )->middleware('throttle:10,1');

        Route::put(
            '/configuration',
            'updateConfiguration'
        )->middleware('throttle:30,1');
    });

/*
|--------------------------------------------------------------------------
| IVISION Administrative Website Template Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'admin',
    'throttle:60,1',
])
    ->prefix('admin/website-templates')
    ->controller(
        \App\Http\Controllers\Admin\WebsiteTemplates\TemplateAdminController::class
    )
    ->group(function () {

        Route::get('/', 'index');

        Route::get('/statistics', 'statistics');

        Route::get('/definitions', 'definitions');

        Route::get(
            '/registration-status',
            'registrationStatus'
        );

        Route::get(
            '/{template}',
            'show'
        )->whereNumber('template');
    });

/*
|--------------------------------------------------------------------------
| IVISION Official Template Registration
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'admin',
    'throttle:10,1',
])
    ->prefix('admin/website-templates')
    ->group(function () {

        Route::post(
            '/register-official',
            [
                \App\Http\Controllers\Admin\WebsiteTemplates\TemplateRegistrationController::class,
                'register'
            ]
        );
    });

/*
|--------------------------------------------------------------------------
| IVISION Draft Template Pricing Management
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'admin',
    'throttle:30,1',
])
    ->prefix('admin/website-templates/{template}/prices')
    ->whereNumber('template')
    ->controller(
        \App\Http\Controllers\Admin\WebsiteTemplates\TemplatePriceWriteController::class
    )
    ->group(function () {

        Route::post(
            '/',
            'store'
        );

        Route::put(
            '/{price}',
            'update'
        )->whereNumber('price');
    });

/*
|--------------------------------------------------------------------------
| IVISION Administrative Template Pricing
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'admin',
    'throttle:60,1',
])
    ->prefix('admin/website-templates')
    ->group(function () {

        Route::controller(
            \App\Http\Controllers\Admin\WebsiteTemplates\TemplatePricingController::class
        )->group(function () {

            Route::post(
                '/pricing/calculate-discount',
                'calculateDiscount'
            );

            Route::post(
                '/pricing/calculate-promotion',
                'calculatePromotion'
            );

            Route::prefix('{template}/prices')
                ->whereNumber('template')
                ->group(function () {

                    Route::get('/', 'index');

                    Route::get('/statistics', 'statistics');

                    Route::get('/history', 'history');

                    Route::get(
                        '/{price}',
                        'show'
                    )->whereNumber('price');

                    Route::post(
                        '/{price}/activate',
                        'activate'
                    )->whereNumber('price')
                     ->middleware('throttle:10,1');

                    Route::post(
                        '/{price}/deactivate',
                        'deactivate'
                    )->whereNumber('price')
                     ->middleware('throttle:10,1');
                });
        });

        /*
        |--------------------------------------------------------------------------
        | Template Version Management
        |--------------------------------------------------------------------------
        */

        Route::controller(
            \App\Http\Controllers\Admin\WebsiteTemplates\TemplateVersionController::class
        )
            ->prefix('{template}/versions')
            ->whereNumber('template')
            ->group(function () {

                Route::get('/', 'index');

                Route::get('/statistics', 'statistics');

                Route::get('/suggest', 'suggest');

                Route::get(
                    '/{version}',
                    'show'
                )->whereNumber('version');

                Route::get(
                    '/{version}/usage',
                    'usage'
                )->whereNumber('version');

                Route::get(
                    '/{version}/configuration',
                    'configuration'
                )->whereNumber('version');

                Route::get(
                    '/{version}/readiness',
                    'readiness'
                )->whereNumber('version');

                Route::post(
                    '/{version}/duplicate',
                    'duplicate'
                )->whereNumber('version')
                 ->middleware('throttle:10,1');
            });
    });
/*
|--------------------------------------------------------------------------
| IVISION Protected Seller Website Template Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'seller',
    'throttle:60,1',
])
    ->prefix('seller/website-templates')
    ->group(function () {

        Route::get(
            '/',
            [
                \App\Http\Controllers\Seller\WebsiteTemplates\TemplateMarketplaceController::class,
                'index'
            ]
        );

        Route::get(
            '/licenses',
            [
                \App\Http\Controllers\Seller\WebsiteTemplates\TemplateMarketplaceController::class,
                'licenses'
            ]
        );

        Route::get(
            '/{template}/entitlement',
            [
                \App\Http\Controllers\Seller\WebsiteTemplates\TemplateMarketplaceController::class,
                'entitlement'
            ]
        )->whereNumber('template');

        Route::get(
            '/{template}/quote',
            [
                \App\Http\Controllers\Seller\WebsiteTemplates\TemplateMarketplaceController::class,
                'quote'
            ]
        )->whereNumber('template');

        /*
        |--------------------------------------------------------------------------
        | Website Editor
        |--------------------------------------------------------------------------
        */

        Route::prefix('editor')->group(function () {

            Route::get(
                '/draft',
                [
                    \App\Http\Controllers\Seller\WebsiteTemplates\TemplateEditorController::class,
                    'draft'
                ]
            );

            Route::get(
                '/schema',
                [
                    \App\Http\Controllers\Seller\WebsiteTemplates\TemplateEditorController::class,
                    'schema'
                ]
            );

            Route::get(
                '/report',
                [
                    \App\Http\Controllers\Seller\WebsiteTemplates\TemplateEditorController::class,
                    'report'
                ]
            );

            Route::get(
                '/readiness',
                [
                    \App\Http\Controllers\Seller\WebsiteTemplates\TemplateEditorController::class,
                    'readiness'
                ]
            );
        });
    });