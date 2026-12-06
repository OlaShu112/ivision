<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\StripeCancellationService;
use App\Services\MarketplaceManagement\StripeRefundExecutionService;
use Illuminate\Http\Request;

class StripeCommerceController extends Controller
{
    public function cancel(
        Request $request,
        int $id,
        StripeCancellationService $service
    ) {
        return response()->json([
            'success' => true,
            'data' => $service->execute(
                $request->user(),
                $id
            ),
        ]);
    }

    public function executeRefund(
        Request $request,
        int $id,
        StripeRefundExecutionService $service
    ) {
        return response()->json([
            'success' => true,
            'data' => $service->execute(
                $request->user(),
                $id
            ),
        ]);
    }

    public function reconcileRefund(
        Request $request,
        int $id,
        StripeRefundExecutionService $service
    ) {
        return response()->json([
            'success' => true,
            'data' => $service->refresh(
                $request->user(),
                $id
            ),
        ]);
    }
}
