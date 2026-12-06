<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\SubscriptionLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionSelectionController extends Controller
{
    public function store(
        Request $request,
        SubscriptionLifecycleService $lifecycle
    ): JsonResponse {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'max:100'],
            'billing' => ['required', 'in:monthly,annual'],
        ]);

        abort_unless(
            in_array(
                $request->user()->role,
                ['customer', 'seller'],
                true
            ),
            403,
            'Business owner access is required.'
        );

        $store = Store::query()
            ->where('user_id', $request->user()->id)
            ->where('is_main', false)
            ->firstOrFail();

        abort_unless(
            $store->status === 'active'
            && $store->approved_at !== null,
            403,
            'Business approval is required.'
        );

        $subscription = $lifecycle->registerPending(
            $store,
            $validated['plan'],
            $validated['billing'],
            'ecommerce'
        );

        return response()->json([
            'message' => 'Subscription package selected successfully.',
            'subscription' => [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'billing_interval' => $subscription->billing_interval,
                'price_minor' => $subscription->standard_price_minor,
                'currency' => $subscription->pricing_currency,
            ],
            'subscription_eligibility' =>
                $lifecycle->paymentEligibility($store),
            'dashboard_access' =>
                $lifecycle->dashboardAccess($store),
        ], 201);
    }
}
