<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStripeCredentialSecurity
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        if (
            !app()->environment('local', 'testing')
            && !$request->isSecure()
        ) {

            return response()->json([
                'message' =>
                    'A secure HTTPS connection is required.',
            ], 403)->header(
                'Cache-Control',
                'no-store'
            );
        }

        if (
            !$request->isMethodSafe()
            && config('app.debug') !== false
        ) {

            return response()->json([
                'message' =>
                    'Disable application debug mode before '
                    . 'submitting payment credentials.',
            ], 403)->header(
                'Cache-Control',
                'no-store'
            );
        }

        $response = $next($request);

        $response->headers->set(
            'Cache-Control',
            'no-store, private, max-age=0'
        );

        $response->headers->set(
            'Pragma',
            'no-cache'
        );

        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        return $response;
    }
}
