<?php

namespace App\Http\Middleware;

use App\Services\Currency\InternationalSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoadInternationalSettings
{
    public function __construct(
        private readonly InternationalSettingsService $settings
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Load Persistent International Configuration
    |--------------------------------------------------------------------------
    */

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $original = [];

        foreach (
            $this->settings->configurationPaths()
            as $path
        ) {
            $original[$path] = config($path);
        }

        try {
            /*
             * Load persisted settings before
             * processing the API request.
             */

            $this->settings->apply();

            return $next($request);

        } finally {
            /*
             * Restore the original configuration
             * to prevent request-to-request leakage.
             */

            config($original);
        }
    }
}