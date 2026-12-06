<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\MarketplaceManagement\MarketplacePermissionService;

class EnsureMarketplacePermission
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Authentication is required.'
        );

        abort_unless(
            $this->permissions->enabled(),
            403,
            'Marketplace Management is currently unavailable.'
        );

        $this->permissions->authorize(
            $user,
            $permission
        );

        return $next($request);
    }
}
