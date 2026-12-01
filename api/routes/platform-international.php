<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\International\InternationalOverviewController;
use App\Http\Controllers\Admin\International\CurrencyController;
use App\Http\Controllers\Admin\International\CountryController;
use App\Http\Controllers\Admin\International\ExchangeRateController;
use App\Http\Controllers\Admin\International\InternationalSettingsController;
use App\Http\Controllers\Admin\International\InternationalAuditController;

/*
|--------------------------------------------------------------------------
| IVISION International Administration
|--------------------------------------------------------------------------
|
| These routes must not be registered until the international
| permission middleware has been implemented and tested.
|
*/

Route::prefix('admin/international')
    ->name('admin.international.')
    ->middleware([
        'auth:sanctum',
        'admin',
        'throttle:120,1',
    ])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | International Overview
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/overview',
            [InternationalOverviewController::class, 'index']
        )
            ->middleware(
                'international.permission:international.overview.view'
            )
            ->name('overview');

        /*
        |--------------------------------------------------------------------------
        | Currency Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/currencies',
            [CurrencyController::class, 'index']
        )
            ->middleware(
                'international.permission:international.currencies.view'
            )
            ->name('currencies.index');

        Route::get(
            '/currencies/{currency}',
            [CurrencyController::class, 'show']
        )
            ->whereNumber('currency')
            ->middleware(
                'international.permission:international.currencies.view'
            )
            ->name('currencies.show');

        /*
        |--------------------------------------------------------------------------
        | Country Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/countries',
            [CountryController::class, 'index']
        )
            ->middleware(
                'international.permission:international.countries.view'
            )
            ->name('countries.index');

        Route::get(
            '/countries/{country}',
            [CountryController::class, 'show']
        )
            ->whereNumber('country')
            ->middleware(
                'international.permission:international.countries.view'
            )
            ->name('countries.show');

        /*
        |--------------------------------------------------------------------------
        | Exchange Rate Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/exchange-rates',
            [ExchangeRateController::class, 'index']
        )
            ->middleware(
                'international.permission:international.exchange_rates.view'
            )
            ->name('exchange-rates.index');

        Route::get(
            '/exchange-rates/{rate}',
            [ExchangeRateController::class, 'show']
        )
            ->whereNumber('rate')
            ->middleware(
                'international.permission:international.exchange_rates.view'
            )
            ->name('exchange-rates.show');

        /*
        |--------------------------------------------------------------------------
        | Currency Management Operations
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '/currencies/{currency}',
            [CurrencyController::class, 'update']
        )
            ->whereNumber('currency')
            ->middleware([
                'international.permission:international.currencies.manage',
                'throttle:30,1',
            ])
            ->name('currencies.update');

        /*
        |--------------------------------------------------------------------------
        | Country Management Operations
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '/countries/{country}',
            [CountryController::class, 'update']
        )
            ->whereNumber('country')
            ->middleware([
                'international.permission:international.countries.manage',
                'throttle:30,1',
            ])
            ->name('countries.update');

        /*
        |--------------------------------------------------------------------------
        | Exchange Rate Management Operations
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/exchange-rates',
            [ExchangeRateController::class, 'store']
        )
            ->middleware([
                'international.permission:international.exchange_rates.manage',
                'throttle:20,1',
            ])
            ->name('exchange-rates.store');

        /*
        |--------------------------------------------------------------------------
        | International Settings
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/settings',
            [InternationalSettingsController::class, 'index']
        )
            ->middleware(
                'international.permission:international.settings.view'
            )
            ->name('settings.index');

        /*
        |--------------------------------------------------------------------------
        | International Settings Management
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '/settings',
            [InternationalSettingsController::class, 'update']
        )
            ->middleware([
                'international.permission:international.settings.manage',

                'throttle:20,1',
            ])
            ->name('settings.update');

        /*
        |--------------------------------------------------------------------------
        | International Audit History
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/audit-logs',
            [InternationalAuditController::class, 'index']
        )
            ->middleware(
                'international.permission:international.audit.view'
            )
            ->name('audit-logs.index');

        Route::get(
            '/audit-logs/{log}',
            [InternationalAuditController::class, 'show']
        )
            ->whereNumber('log')
            ->middleware(
                'international.permission:international.audit.view'
            )
            ->name('audit-logs.show');

    });