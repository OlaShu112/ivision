<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\ProductCatalogueIndexRequest;
use App\Services\MarketplaceManagement\ProductCatalogueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductCatalogueController extends Controller
{
    public function __construct(
        private readonly ProductCatalogueService $catalogue
    ) {
    }

    private function success(
        mixed $data,
        string $message
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public function index(
        ProductCatalogueIndexRequest $request
    ): JsonResponse {
        return $this->success(
            $this->catalogue->index(
                $request->user(),
                $request->validated()
            ),
            'Product catalogue retrieved successfully.'
        );
    }

    public function statistics(
        Request $request
    ): JsonResponse {
        return $this->success(
            $this->catalogue->statistics(
                $request->user()
            ),
            'Product statistics retrieved successfully.'
        );
    }

    public function show(
        Request $request,
        int $product
    ): JsonResponse {
        return $this->success(
            $this->catalogue->show(
                $request->user(),
                $product
            ),
            'Product details retrieved successfully.'
        );
    }

    public function options(
        Request $request
    ): JsonResponse {
        return $this->success(
            $this->catalogue->options(
                $request->user()
            ),
            'Product catalogue options retrieved.'
        );
    }

    public function capabilities(
        Request $request
    ): JsonResponse {
        return $this->success(
            $this->catalogue->capabilities(
                $request->user()
            ),
            'Product catalogue permissions retrieved.'
        );
    }
}
