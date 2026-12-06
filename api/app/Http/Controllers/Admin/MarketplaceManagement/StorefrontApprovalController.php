<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\StorefrontApprovalIndexRequest;
use App\Services\MarketplaceManagement\StorefrontApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontApprovalController extends Controller
{
    public function __construct(
        private readonly StorefrontApprovalService $approvals
    ) {
    }

    public function index(
        StorefrontApprovalIndexRequest $request
    ): JsonResponse {
        return response()->json([
            'success' => true,

            'message' =>
                'Storefront applications retrieved successfully.',

            'data' => $this->approvals->index(
                $request->user(),
                $request->validated()
            ),
        ]);
    }

    public function statistics(
        Request $request
    ): JsonResponse {
        return response()->json([
            'success' => true,

            'message' =>
                'Storefront approval statistics retrieved.',

            'data' => $this->approvals->statistics(
                $request->user()
            ),
        ]);
    }
}
