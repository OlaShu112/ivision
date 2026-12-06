<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\CreateProductVariantRequest;
use App\Http\Requests\MarketplaceManagement\UpdateProductVariantRequest;
use App\Services\MarketplaceManagement\ProductVariantWriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductVariantWriteController extends Controller
{
    public function __construct(
        private readonly ProductVariantWriteService $service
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
        CreateProductVariantRequest $request
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $this->service->create(
                $request->user(),
                $request->validated()
            ),
        ], 201);
    }

    public function update(
        UpdateProductVariantRequest $request,
        int $variant
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $this->service->update(
                $request->user(),
                $variant,
                $request->validated()
            ),
        ]);
    }
}
