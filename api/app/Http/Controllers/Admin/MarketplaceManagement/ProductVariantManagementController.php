<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\ProductVariantManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductVariantManagementController extends Controller
{
    public function __construct(
        private readonly ProductVariantManagementService $service
    ) {
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function statistics(Request $request): JsonResponse
    {
        return $this->success(
            $this->service->statistics($request->user())
        );
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'stock_status' => [
                'nullable',
                'in:in_stock,low_stock,out_of_stock',
            ],
            'sort_by' => [
                'nullable',
                'in:sku,price,stock,created_at,updated_at',
            ],
            'sort_direction' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return $this->success(
            $this->service->index($request->user(), $data)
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
