<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionLifecycleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeller
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $store = $request->user()?->store;

        if (!$store) {
            return response()->json([
                'message' => 'No business application found.',
                'code' => 'BUSINESS_REQUIRED',
            ], 403);
        }

        $access = app(
            SubscriptionLifecycleService::class
        )->dashboardAccess($store);

        if (($access['allowed'] ?? false) !== true) {
            return response()->json([
                'message' =>
                    'Complete your business activation requirements before accessing the dashboard.',

                'code' => 'BUSINESS_ACTIVATION_REQUIRED',

                'dashboard_access' => $access,
            ], 403);
        }

        $request->attributes->set('store', $store);

        return $next($request);
    }
}
