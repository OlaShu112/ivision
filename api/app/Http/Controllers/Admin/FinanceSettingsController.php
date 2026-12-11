<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Finance\FinancePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceSettingsController extends Controller
{
    public function show(
        Request $request,
        FinancePermissionService $permissions
    ): JsonResponse {

        $user = $request->user();

        $secret = (string) (app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey() ?? '');

        $stripeMode = match (true) {
            str_starts_with($secret, 'sk_live_'),
            str_starts_with($secret, 'rk_live_') => 'live',

            str_starts_with($secret, 'sk_test_'),
            str_starts_with($secret, 'rk_test_') => 'test',

            $secret === '' => 'not_configured',

            default => 'unknown',
        };

        return response()->json([
            'data' => [

                'environment' => [
                    'livemode' => (bool) config(
                        'finance.default_livemode',
                        false
                    ),

                    'currency' => strtoupper(
                        config('finance.currency', 'gbp')
                    ),

                    'live_operations_enabled' =>
                        (bool) config(
                            'finance.live_operations_enabled',
                            false
                        ),
                ],

                'stripe' => [
                    'configured' => $secret !== '',

                    'mode' => $stripeMode,

                    'webhook_configured' =>
                        !empty(app(\App\Services\Payments\PlatformStripeCredentialService::class)->webhookSecret()),

                    'connect_enabled' =>
                        (bool) config(
                            'financial.stripe_connect.enabled',
                            false
                        ),
                ],

                'refunds' => [
                    'enabled' => (bool) config(
                        'financial.refunds.enabled',
                        false
                    ),

                    'allow_live' => (bool) config(
                        'financial.refunds.allow_live',
                        false
                    ),

                    'partial_refunds' => (bool) config(
                        'financial.refunds.partial_refunds',
                        false
                    ),
                ],

                'payouts' => [
                    'enabled' => (bool) config(
                        'financial.payouts.enabled',
                        false
                    ),

                    'allow_live' => (bool) config(
                        'financial.payouts.allow_live',
                        false
                    ),

                    'minimum_amount_minor' => (int) config(
                        'financial.payouts.minimum_amount_minor',
                        1000
                    ),

                    'holding_period_days' => (int) config(
                        'financial.payouts.holding_period_days',
                        14
                    ),
                ],

                'commissions' => [
                    'default_percentage' => config(
                        'financial.commissions.default_percentage',
                        10
                    ),
                ],

                'permissions' => [
                    'available' => $permissions->available(),

                    'granted' =>
                        $permissions->permissionsFor($user),

                    'profiles' => $permissions->profiles(),
                ],
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
