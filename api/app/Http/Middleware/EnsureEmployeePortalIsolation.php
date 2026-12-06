<?php

namespace App\Http\Middleware;

use Closure;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use Laravel\Sanctum\PersonalAccessToken;

use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeePortalIsolation
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Portal Isolation
    |--------------------------------------------------------------------------
    |
    | Prevents employee identities and employee-specific
    | tokens from accessing unrelated platform API routes.
    |
    */

    private const ALLOWED_ROUTES = [

        'employee.authentication.me',

        'employee.authentication.logout',

    ];

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = Auth::guard('sanctum')->user();

        if (!$user) {

            return $next($request);

        }

        $token = $user->currentAccessToken();

        $isEmployeeToken =

            $token instanceof PersonalAccessToken

            && (

                $token->name === 'ivision-employee'

                || in_array(

                    'employee:authenticated',

                    $token->abilities ?? [],

                    true

                )

            );

        $isEmployee =

            $user->role === 'staff'

            || $isEmployeeToken;

        if (!$isEmployee) {

            return $next($request);

        }

        $routeName = $request->route()?->getName();

        /*
        |--------------------------------------------------------------------------
        | Restricted Marketplace Employee Access
        |--------------------------------------------------------------------------
        */

        $marketplaceRoutes = config(
            'access_management.employee_marketplace_routes',
            []
        );

        if (isset($marketplaceRoutes[$routeName])) {

            abort_unless(
                $user->role === 'staff'
                && $isEmployeeToken
                && in_array(
                    'employee:authenticated',
                    $token->abilities ?? [],
                    true
                ),
                403,
                'Valid employee authentication is required.'
            );

            $permissions = app(
                \App\Services\MarketplaceManagement\MarketplacePermissionService::class
            );

            $permissions->authorize(
                $user,
                $marketplaceRoutes[$routeName]
            );

            return $next($request);
        }


        abort_unless(

            in_array(

                $routeName,

                self::ALLOWED_ROUTES,

                true

            ),

            403,

            'Employee authentication cannot be used to access this endpoint.'

        );

        return $next($request);
    }
}