<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\ProductCategoryIndexRequest;
use App\Http\Requests\MarketplaceManagement\CreateProductCategoryRequest;
use App\Http\Requests\MarketplaceManagement\UpdateProductCategoryRequest;
use App\Http\Requests\MarketplaceManagement\CatalogueStatusRequest;
use App\Services\MarketplaceManagement\ProductCategoryManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductCategoryManagementController extends Controller
{
    private const RESOURCE = 'categories';

    public function __construct(
        private readonly ProductCategoryManagementService $service
    ) {
    }

    private function success(
        mixed $data,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $data,
        ], $status);
    }

    public function index(
        ProductCategoryIndexRequest $request
    ): JsonResponse {
        return $this->success(
            $this->service->index(
                $request->user(),
                self::RESOURCE,
                $request->validated()
            )
        );
    }

    public function statistics(Request $request): JsonResponse
    {
        return $this->success(
            $this->service->statistics(
                $request->user(),
                self::RESOURCE
            )
        );
    }

    public function options(Request $request): JsonResponse
    {
        return $this->success(
            $this->service->options(
                $request->user(),
                self::RESOURCE
            )
        );
    }

    public function capabilities(Request $request): JsonResponse
    {
        return $this->success(
            $this->service->capabilities(
                $request->user(),
                self::RESOURCE
            )
        );
    }

    public function show(
        Request $request,
        int $id
    ): JsonResponse {
        return $this->success(
            $this->service->show(
                $request->user(),
                self::RESOURCE,
                $id
            )
        );
    }

    public function store(
        CreateProductCategoryRequest $request
    ): JsonResponse {
        return $this->success(
            $this->service->create(
                $request->user(),
                self::RESOURCE,
                $request->validated()
            ),
            201
        );
    }

    public function update(
        UpdateProductCategoryRequest $request,
        int $id
    ): JsonResponse {
        return $this->success(
            $this->service->update(
                $request->user(),
                self::RESOURCE,
                $id,
                $request->validated()
            )
        );
    }

    public function archive(
        CatalogueStatusRequest $request,
        int $id
    ): JsonResponse {
        return $this->success(
            $this->service->changeStatus(
                $request->user(),
                self::RESOURCE,
                $id,
                false,
                (int) $request->validated('status_version')
            )
        );
    }

    public function reactivate(
        CatalogueStatusRequest $request,
        int $id
    ): JsonResponse {
        return $this->success(
            $this->service->changeStatus(
                $request->user(),
                self::RESOURCE,
                $id,
                true,
                (int) $request->validated('status_version')
            )
        );
    }
}
