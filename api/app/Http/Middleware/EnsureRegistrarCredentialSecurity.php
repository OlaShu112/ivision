<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrarCredentialSecurity
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        abort_if(
            config('app.debug'),
            503,
            'Registrar credential operations require debug mode to be disabled.'
        );

        abort_unless(
            app()->environment(['local', 'testing'])
                || $request->isSecure(),
            403,
            'A secure HTTPS connection is required.'
        );

        $response = $next($request);

        $response->headers->set(
            'Cache-Control',
            'no-store, private'
        );

        $response->headers->set(
            'Pragma',
            'no-cache'
        );

        return $response;
    }
}
