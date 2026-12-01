<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Employee\EmployeeOnboardingController;

/*
|--------------------------------------------------------------------------
| IVISION Employee Onboarding
|--------------------------------------------------------------------------
|
| Public token-based employee onboarding endpoints.
|
| These endpoints do not issue administrative access
| tokens or grant platform permissions.
|
*/

Route::prefix('employee/onboarding')

    ->name('employee.onboarding.')

    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Inspect Invitation
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/inspect',

            [
                EmployeeOnboardingController::class,
                'inspect',
            ]

        )

            ->middleware('throttle:10,1')

            ->name('inspect');

        /*
        |--------------------------------------------------------------------------
        | Accept Invitation
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/accept',

            [
                EmployeeOnboardingController::class,
                'accept',
            ]

        )

            ->middleware('throttle:5,1')

            ->name('accept');

    });