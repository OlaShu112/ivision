<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\MarketplaceActivityIndexRequest;
use App\Services\MarketplaceManagement\MarketplaceActivityService;
use App\Services\MarketplaceManagement\MarketplacePermissionService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceActivityController extends Controller
{
    public function __construct(
        private readonly MarketplaceActivityService $activity,
        private readonly MarketplacePermissionService $permissions
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Activity Listing
    |--------------------------------------------------------------------------
    */

    public function index(
        MarketplaceActivityIndexRequest $request
    ): JsonResponse {
        $this->authorizeActivity($request);

        return response()->json([
            'success' => true,
            'message' => 'Marketplace activities retrieved successfully.',
            'data' => $this->activity->index(
                $request->validated()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Activity Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        Request $request
    ): JsonResponse {
        $this->authorizeActivity($request);

        return response()->json([
            'success' => true,
            'message' => 'Marketplace activity statistics retrieved successfully.',
            'data' => $this->activity->statistics(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Available Activity Types
    |--------------------------------------------------------------------------
    */

    public function types(
        Request $request
    ): JsonResponse {
        $this->authorizeActivity($request);

        return response()->json([
            'success' => true,
            'message' => 'Marketplace activity types retrieved successfully.',
            'data' => $this->activity->activityTypes(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Activity Details
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $id
    ): JsonResponse {
        $this->authorizeActivity($request);

        return response()->json([
            'success' => true,
            'message' => 'Marketplace activity retrieved successfully.',
            'data' => $this->activity->show($id),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Marketplace Activity Authorisation
    |--------------------------------------------------------------------------
    */

    private function authorizeActivity(
        Request $request
    ): void {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Authentication required.'
        );

        $this->permissions->authorize(
            $user,
            'marketplace.activity.view'
        );
    }
}
