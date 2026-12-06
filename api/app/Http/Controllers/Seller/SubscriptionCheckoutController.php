<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\SubscriptionCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionCheckoutController extends Controller
{
    public function store(
        Request $request,
        SubscriptionCheckoutService $checkout
    ): JsonResponse {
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

        return response()->json(
            $checkout->createSession($store)
        );
    }
}
