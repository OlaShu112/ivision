<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceManagement\CommerceDirectoryService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CommerceDirectoryController extends Controller
{
    public function __construct(
        private CommerceDirectoryService $commerce
    ) {}

    public function index(
        Request $request,
        string $module
    ): JsonResponse {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'max:50'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->commerce->index(
                $request->user(),
                $module,
                $filters
            ),
        ]);
    }

    public function statistics(
        Request $request,
        string $module
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $this->commerce->statistics(
                $request->user(),
                $module
            ),
        ]);
    }

    public function show(
        Request $request,
        string $module,
        int $id
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $this->commerce->show(
                $request->user(),
                $module,
                $id
            ),
        ]);
    }
}
