<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\InventoryAdjustmentRequest;
use App\Services\MarketplaceManagement\InventoryAdjustmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryAdjustmentController extends Controller
{
    public function __construct(
        private readonly InventoryAdjustmentService $service
    ) {
    }

    public function capabilities(
        Request $request
    ): JsonResponse {
        return response()->json([
            'success' => true,

            'data' => $this->service->capabilities(
                $request->user()
            ),
        ]);
    }

    public function store(
        InventoryAdjustmentRequest $request
    ): JsonResponse {
        $result = $this->service->adjust(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,

            'message' => $result['duplicate_request']
                ? 'This adjustment has already been recorded.'
                : 'Stock adjustment recorded successfully.',

            'data' => $result,

        ], $result['duplicate_request'] ? 200 : 201);
    }
}
