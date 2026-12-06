<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\BusinessCategoryIndexRequest;
use App\Http\Requests\MarketplaceManagement\CreateBusinessCategoryRequest;
use App\Http\Requests\MarketplaceManagement\UpdateBusinessCategoryRequest;
use App\Services\MarketplaceManagement\BusinessCategoryManagementService;
use App\Services\MarketplaceManagement\MarketplacePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusinessCategoryManagementController extends Controller
{
    public function __construct(
        private readonly BusinessCategoryManagementService $categories,
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    private function success(
        string $message,
        mixed $data,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public function index(
        BusinessCategoryIndexRequest $request
    ): JsonResponse {
        return $this->success(
            'Business categories retrieved successfully.',
            $this->categories->index(
                $request->validated()
            )
        );
    }

    public function statistics(): JsonResponse
    {
        return $this->success(
            'Business category statistics retrieved.',
            $this->categories->statistics()
        );
    }

    public function show(int $category): JsonResponse
    {
        return $this->success(
            'Business category retrieved successfully.',
            $this->categories->show($category)
        );
    }

    public function store(
        CreateBusinessCategoryRequest $request
    ): JsonResponse {
        return $this->success(
            'Business category created successfully.',
            $this->categories->create(
                $request->user(),
                $request->validated()
            ),
            201
        );
    }

    public function update(
        UpdateBusinessCategoryRequest $request,
        int $category
    ): JsonResponse {
        return $this->success(
            'Business category updated successfully.',
            $this->categories->update(
                $request->user(),
                $category,
                $request->validated()
            )
        );
    }

    public function activate(
        Request $request,
        int $category
    ): JsonResponse {
        return $this->success(
            'Business category activated successfully.',
            $this->categories->changeStatus(
                $request->user(),
                $category,
                true
            )
        );
    }

    public function deactivate(
        Request $request,
        int $category
    ): JsonResponse {
        return $this->success(
            'Business category deactivated successfully.',
            $this->categories->changeStatus(
                $request->user(),
                $category,
                false
            )
        );
    }

    public function capabilities(
        Request $request
    ): JsonResponse {
        $administrator = $request->user();

        return $this->success(
            'Business category permissions retrieved.',
            [
                'can_view' => true,

                'can_create' => $this->permissions->has(
                    $administrator,
                    'marketplace.business_categories.create'
                ),

                'can_update' => $this->permissions->has(
                    $administrator,
                    'marketplace.business_categories.update'
                ),

                'can_activate' => $this->permissions->has(
                    $administrator,
                    'marketplace.business_categories.update'
                ),

                'can_deactivate' => $this->permissions->has(
                    $administrator,
                    'marketplace.business_categories.archive'
                ),
            ]
        );
    }
}
