<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\MerchantStatusRequest;
use App\Services\MarketplaceManagement\MerchantLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantLifecycleController extends Controller
{
    public function __construct(
        private readonly MerchantLifecycleService $lifecycle
    ) {
    }

    private function success(
        string $message,
        mixed $data
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public function show(
        Request $request,
        int $merchant
    ): JsonResponse {
        return $this->success(
            'Merchant lifecycle information retrieved.',
            $this->lifecycle->show(
                $request->user(),
                $merchant
            )
        );
    }

    public function history(
        Request $request,
        int $merchant
    ): JsonResponse {
        return $this->success(
            'Merchant status history retrieved.',
            $this->lifecycle->history(
                $request->user(),
                $merchant
            )
        );
    }

    public function suspend(
        MerchantStatusRequest $request,
        int $merchant
    ): JsonResponse {
        return $this->success(
            'Merchant status changed to suspended.',
            $this->lifecycle->transition(
                $request->user(),
                $merchant,
                'suspend',
                $request->validated()
            )
        );
    }

    public function reactivate(
        MerchantStatusRequest $request,
        int $merchant
    ): JsonResponse {
        return $this->success(
            'Merchant status changed to active.',
            $this->lifecycle->transition(
                $request->user(),
                $merchant,
                'reactivate',
                $request->validated()
            )
        );
    }
}
