<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Restricted Role-Based Administrative Access
        |--------------------------------------------------------------------------
        */

        if ($user?->role === 'staff') {

            $routeName = $request->route()?->getName();

            $routes = config(
                'access_management.employee_marketplace_routes',
                []
            );

            $permission = $routes[$routeName] ?? null;

            $token = $user->currentAccessToken();

            abort_unless(
                $permission !== null
                && $token instanceof \Laravel\Sanctum\PersonalAccessToken
                && in_array(
                    'employee:authenticated',
                    $token->abilities ?? [],
                    true
                ),
                403,
                'Restricted employee access.'
            );

            app(
                \App\Services\MarketplaceManagement\MarketplacePermissionService::class
            )->authorize($user, $permission);

            return $next($request);
        }

        if (! $request->user()?->isAdmin()) {
            abort(403, 'Administrator access required.');
        }

        return $next($request);
    }
}
