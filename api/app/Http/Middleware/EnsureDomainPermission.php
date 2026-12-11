<?php

namespace App\Http\Middleware;

use App\Services\Domains\DomainPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDomainPermission
{
    public function __construct(
        private DomainPermissionService $permissions
    ) {}

    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $user = $request->user();

        abort_unless($user, 401);

        $this->permissions->authorise(
            $user,
            'domains.view'
        );

        $this->permissions->authorise(
            $user,
            $permission
        );

        return $next($request);
    }
}
