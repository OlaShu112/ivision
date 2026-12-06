<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\ProductImageManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductImageManagementController extends Controller
{
    public function __construct(
        private readonly ProductImageManagementService $service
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return $this->success(
            $this->service->index($request->user(), $data)
        );
    }

    public function gallery(
        Request $request,
        int $product
    ): JsonResponse {
        return $this->success(
            $this->service->gallery(
                $request->user(),
                $product
            )
        );
    }

    public function store(
        Request $request,
        int $product
    ): JsonResponse {
        $data = $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:max_width=6000,max_height=6000',
            ],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
            'approval_version' => ['required', 'integer', 'min:0'],
        ]);

        return $this->success(
            $this->service->upload(
                $request->user(),
                $product,
                $request->file('image'),
                $data
            ),
            201
        );
    }

    public function update(
        Request $request,
        int $product,
        int $image
    ): JsonResponse {
        $data = $request->validate([
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'is_primary' => ['sometimes', 'accepted'],
            'approval_version' => ['required', 'integer', 'min:0'],
        ]);

        return $this->success(
            $this->service->update(
                $request->user(),
                $product,
                $image,
                $data
            )
        );
    }

    public function destroy(
        Request $request,
        int $product,
        int $image
    ): JsonResponse {
        $data = $request->validate([
            'approval_version' => ['required', 'integer', 'min:0'],
        ]);

        $this->service->remove(
            $request->user(),
            $product,
            $image,
            (int) $data['approval_version']
        );

        return $this->success([
            'message' => 'Product image removed successfully.',
        ]);
    }
}
