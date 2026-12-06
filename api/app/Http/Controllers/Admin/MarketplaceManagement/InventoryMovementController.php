<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\InventoryMovementIndexRequest;
use App\Services\MarketplaceManagement\InventoryMovementService;
use Illuminate\Http\JsonResponse;

class InventoryMovementController extends Controller
{
    public function __construct(
        private readonly InventoryMovementService $service
    ) {
    }

    public function index(
        InventoryMovementIndexRequest $request
    ): JsonResponse {
        return response()->json([
            'success' => true,

            'data' => $this->service->index(
                $request->user(),
                $request->validated()
            ),
        ]);
    }
}
