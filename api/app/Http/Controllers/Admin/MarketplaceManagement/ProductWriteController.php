<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\CreateProductRequest;
use App\Http\Requests\MarketplaceManagement\UpdateProductRequest;
use App\Services\MarketplaceManagement\ProductWriteService;
use Illuminate\Http\JsonResponse;

class ProductWriteController extends Controller
{
    public function __construct(
        private readonly ProductWriteService $products
    ) {
    }

    public function store(
        CreateProductRequest $request
    ): JsonResponse {
        $product = $this->products->create(
            $request->user(),
            $request->validated(),
            $request->file('image')
        );

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully.',
            'data' => $product,
        ], 201);
    }

    public function update(
        UpdateProductRequest $request,
        int $product
    ): JsonResponse {
        $updated = $this->products->update(
            $request->user(),
            $product,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully.',
            'data' => $updated,
        ]);
    }
}
