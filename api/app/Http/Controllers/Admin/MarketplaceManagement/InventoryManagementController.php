<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\InventoryIndexRequest;
use App\Services\MarketplaceManagement\InventoryManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryManagementController extends Controller
{
    public function __construct(
        private readonly InventoryManagementService $service
    ) {
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function index(
        InventoryIndexRequest $request
    ): JsonResponse {
        return $this->success(
            $this->service->index(
                $request->user(),
                $request->validated()
            )
        );
    }

    public function statistics(
        Request $request
    ): JsonResponse {
        return $this->success(
            $this->service->statistics(
                $request->user()
            )
        );
    }

    public function options(
        Request $request
    ): JsonResponse {
        return $this->success(
            $this->service->options(
                $request->user()
            )
        );
    }

    public function show(
        Request $request,
        int $variant
    ): JsonResponse {
        return $this->success(
            $this->service->show(
                $request->user(),
                $variant
            )
        );
    }
}
