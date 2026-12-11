<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(

        web: __DIR__ . '/../routes/web.php',

        api: __DIR__ . '/../routes/api.php',

        commands: __DIR__ . '/../routes/console.php',

        health: '/up',
    )

    ->withMiddleware(
        function (Middleware $middleware): void {

            /*
            |--------------------------------------------------------------------------
            | Runtime International Settings
            |--------------------------------------------------------------------------
            */

            $middleware->api(prepend: [
                \App\Http\Middleware\LoadInternationalSettings::class,
            ]);

            /*
            |--------------------------------------------------------------------------
            | IVISION Employee Portal Isolation
            |--------------------------------------------------------------------------
            */

            $middleware->api(prepend: [

                \App\Http\Middleware\EnsureEmployeePortalIsolation::class,

            ]);

            $middleware->alias([

                /*
                |--------------------------------------------------------------------------
                | Marketplace Management Middleware
                |--------------------------------------------------------------------------
                */

                'marketplace.permission' =>
                    \App\Http\Middleware\EnsureMarketplacePermission::class,


                /*
                |--------------------------------------------------------------------------
                | Administrator Middleware
                |--------------------------------------------------------------------------
                */

                'admin' =>
                    \App\Http\Middleware\EnsureAdmin::class,

                /*
                |--------------------------------------------------------------------------
                | Seller Middleware
                |--------------------------------------------------------------------------
                */

                'seller' =>
                    \App\Http\Middleware\EnsureSeller::class,

                /*
                |--------------------------------------------------------------------------
                | Finance Middleware
                |--------------------------------------------------------------------------
                */

                'finance.permission' =>
                    \App\Http\Middleware\EnsureFinancePermission::class,

                'finance.audit' =>
                    \App\Http\Middleware\AuditFinanceOperation::class,

                /*
                |--------------------------------------------------------------------------
                | Communication Middleware
                |--------------------------------------------------------------------------
                */

                'communication.permission' =>
                    \App\Http\Middleware\EnsureCommunicationPermission::class,

                /*
                |--------------------------------------------------------------------------
                | International Management Middleware
                |--------------------------------------------------------------------------
                */

                'international.permission' =>
                    \App\Http\Middleware\EnsureInternationalPermission::class,

            ]);
        }
    )

    ->withExceptions(
        function (Exceptions $exceptions): void {

            $exceptions->dontFlash([
            'first_name',
            'last_name',
            'organisation',
            'email',
            'telephone',
            'address_line_one',
            'address_line_two',
            'city',
            'region',
            'postal_code',
                'publishable_key',
                'secret_key',
                'webhook_secret',
            'subscription_webhook_secret',
            'api_username',
            'api_key',
            'account_username',
            'client_ip',
        ]);


            $exceptions->shouldRenderJsonWhen(

                fn (Request $request) =>

                    $request->is('api/*')
                    || $request->expectsJson(),
            );
        }
    )

    ->create();