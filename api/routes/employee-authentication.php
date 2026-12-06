<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Employee\EmployeeAuthController;
use App\Http\Controllers\Employee\EmployeeMfaController;

use App\Http\Middleware\EnsureEmployeeAuthenticated;

/*
|--------------------------------------------------------------------------
| IVISION Employee Authentication
|--------------------------------------------------------------------------
*/

Route::prefix('employee/authentication')

    ->name('employee.authentication.')

    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Employee Login
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/login',

            [
                EmployeeAuthController::class,
                'login',
            ]

        )

            ->middleware('throttle:10,1')

            ->name('login');

        /*
        |--------------------------------------------------------------------------
        | Employee MFA Setup
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/mfa/setup',

            [
                EmployeeMfaController::class,
                'setup',
            ]

        )

            ->middleware('throttle:10,1')

            ->name('mfa.setup');

        /*
        |--------------------------------------------------------------------------
        | Employee MFA Confirmation
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/mfa/confirm',

            [
                EmployeeMfaController::class,
                'confirm',
            ]

        )

            ->middleware('throttle:10,1')

            ->name('mfa.confirm');

        /*
        |--------------------------------------------------------------------------
        | Employee MFA Verification
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/mfa/verify',

            [
                EmployeeMfaController::class,
                'verify',
            ]

        )

            ->middleware('throttle:10,1')

            ->name('mfa.verify');

        /*
        |--------------------------------------------------------------------------
        | Authenticated Employee Routes
        |--------------------------------------------------------------------------
        */

        Route::middleware([

            'auth:sanctum',

            EnsureEmployeeAuthenticated::class,

            'throttle:60,1',

        ])->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Current Employee
            |--------------------------------------------------------------------------
            */

            Route::get(

                '/me',

                [
                    EmployeeAuthController::class,
                    'me',
                ]

            )->name('me');

        });

        /*
        |--------------------------------------------------------------------------
        | Employee Logout
        |--------------------------------------------------------------------------
        |
        | Logout remains available even when employee
        | platform access has been disabled.
        |
        */

        Route::post(

            '/logout',

            [
                EmployeeAuthController::class,
                'logout',
            ]

        )

            ->middleware([

                'auth:sanctum',

                'throttle:20,1',

            ])

            ->name('logout');

    });