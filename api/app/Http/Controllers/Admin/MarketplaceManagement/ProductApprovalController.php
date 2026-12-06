<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\ProductCatalogueIndexRequest;
use App\Http\Requests\MarketplaceManagement\ProductApprovalRequest;
use App\Services\MarketplaceManagement\ProductApprovalService;
use App\Services\MarketplaceManagement\ProductLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductApprovalController extends Controller
{
    public function __construct(
        private readonly ProductApprovalService $approvals,
        private readonly ProductLifecycleService $lifecycle
    ) {
    }

    public function index(
        ProductCatalogueIndexRequest $request
    ): JsonResponse {
        return response()->json([
            'success' => true,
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
            'data' => $this->approvals->statistics(
                $request->user()
            ),
        ]);
    }

    public function history(
        Request $request,
        int $product
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $this->approvals->history(
                $request->user(),
                $product
            ),
        ]);
    }

    public function transition(
        ProductApprovalRequest $request,
        int $product,
        string $operation
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Product approval status updated.',
            'data' => $this->lifecycle->transition(
                $request->user(),
                $product,
                $operation,
                $request->validated()
            ),
        ]);
    }
}
