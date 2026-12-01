<?php

namespace App\Http\Middleware;

use App\Services\AccessManagement\PermissionRegistryService;
use App\Services\AccessManagement\PermissionResolverService;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformPermission
{
    public function __construct(
        private readonly PermissionRegistryService $registry,

        private readonly PermissionResolverService $resolver
    ) {
    }

    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {

        if (!config(
            'access_management.enabled',
            false
        )) {

            abort(
                403,
                'Access Management is currently disabled.'
            );
        }

        $user = $request->user();

        if (!$user) {

            abort(
                401,
                'Authentication is required.'
            );
        }

        if (!$this->registry->exists($permission)) {

            abort(
                403,
                'The requested permission is not registered.'
            );
        }

        if (!$this->registry->isVerified($permission)) {

            abort(
                403,
                'The requested permission is not available.'
            );
        }

        if (!$this->resolver->has(
            $user,
            $permission
        )) {

            abort(
                403,
                'You do not have permission to perform this operation.'
            );
        }

        return $next($request);
    }
}