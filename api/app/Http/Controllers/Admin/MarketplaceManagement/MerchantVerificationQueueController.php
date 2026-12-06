<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\MerchantVerificationQueueRequest;
use App\Services\MarketplaceManagement\MerchantVerificationQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantVerificationQueueController extends Controller
{
    public function __construct(
        private readonly MerchantVerificationQueueService $queue
    ) {
    }

    public function index(
        MerchantVerificationQueueRequest $request
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Verification queue retrieved successfully.',
            'data' => $this->queue->index(
                $request->user(),
                $request->validated()
            ),
        ]);
    }

    public function statistics(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Verification statistics retrieved successfully.',
            'data' => $this->queue->statistics(
                $request->user()
            ),
        ]);
    }
}
