<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\MarketplaceManagement\MarketplaceOverviewService;
use App\Services\MarketplaceManagement\MarketplacePermissionService;

class MarketplaceOverviewController extends Controller
{
    public function __construct(
        private readonly MarketplaceOverviewService $overview,
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Marketplace Overview
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Authentication is required.'
        );

        $this->permissions->authorize(
            $user,
            'marketplace.overview.view'
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Marketplace overview retrieved successfully.',

            'data' => $this->overview->overview(),
        ]);
    }
}
