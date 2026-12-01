<?php

namespace App\Http\Middleware;

use App\Services\Currency\InternationalPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInternationalPermission
{
    public function __construct(
        private readonly InternationalPermissionService $permissions
    ) {
    }

    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $administrator = $request->user();

        abort_unless(
            $administrator,
            401,
            'Authentication required.'
        );

        abort_unless(
            $administrator->role === 'admin',
            403,
            'Administrator access required.'
        );

        abort_unless(
            array_key_exists(
                $permission,
                config('international.permissions', [])
            ),
            403,
            'Invalid international management permission.'
        );

        abort_unless(
            $this->permissions->hasPermission(
                $administrator,
                $permission
            ),
            403,
            'You do not have permission to perform this international management operation.'
        );

        return $next($request);
    }
}