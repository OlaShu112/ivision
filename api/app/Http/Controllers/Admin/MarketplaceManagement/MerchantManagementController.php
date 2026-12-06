<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketplaceManagement\MerchantIndexRequest;
use App\Http\Requests\MarketplaceManagement\UpdateMerchantRequest;
use App\Models\User;
use App\Services\MarketplaceManagement\MerchantManagementService;
use App\Services\MarketplaceManagement\MerchantProfileService;
use App\Services\MarketplaceManagement\MarketplacePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantManagementController extends Controller
{
    public function __construct(
        private readonly MerchantManagementService $merchants,
        private readonly MerchantProfileService $profiles,
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Authentication
    |--------------------------------------------------------------------------
    */

    private function administrator(
        Request $request
    ): User {
        $administrator = $request->user();

        abort_unless(
            $administrator instanceof User,
            401,
            'Authentication required.'
        );

        abort_unless(
            $administrator->isAdmin(),
            403,
            'Administrative access required.'
        );

        return $administrator;
    }

    private function authorizeView(
        Request $request
    ): User {
        $administrator = $this->administrator(
            $request
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.view'
        );

        return $administrator;
    }

    /*
    |--------------------------------------------------------------------------
    | Standard API Response
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | Merchant Directory
    |--------------------------------------------------------------------------
    */

    public function index(
        MerchantIndexRequest $request
    ): JsonResponse {
        $this->authorizeView($request);

        return $this->success(
            'Merchants retrieved successfully.',
            $this->merchants->index(
                $request->validated()
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        Request $request
    ): JsonResponse {
        $this->authorizeView($request);

        return $this->success(
            'Merchant statistics retrieved successfully.',
            $this->merchants->statistics()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Details
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $merchant
    ): JsonResponse {
        $this->authorizeView($request);

        return $this->success(
            'Merchant details retrieved successfully.',
            $this->merchants->show($merchant)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Categories
    |--------------------------------------------------------------------------
    */

    public function categories(
        Request $request
    ): JsonResponse {
        $this->authorizeView($request);

        return $this->success(
            'Business categories retrieved successfully.',
            $this->merchants->categories()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Governance Profile
    |--------------------------------------------------------------------------
    */

    public function profile(
        Request $request,
        int $merchant
    ): JsonResponse {
        $administrator = $this->authorizeView(
            $request
        );

        return $this->success(
            'Merchant profile retrieved successfully.',
            $this->profiles->show(
                $administrator,
                $merchant
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Merchant Profile
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateMerchantRequest $request,
        int $merchant
    ): JsonResponse {
        $administrator = $this->authorizeView(
            $request
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.update'
        );

        $profile = $this->profiles->update(
            $administrator,
            $merchant,
            $request->validated()
        );

        return $this->success(
            'Merchant profile updated successfully.',
            $this->profiles->present($profile)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Administrative Capabilities
    |--------------------------------------------------------------------------
    */

    public function capabilities(
        Request $request
    ): JsonResponse {
        $administrator = $this->authorizeView(
            $request
        );

        return $this->success(
            'Merchant capabilities retrieved successfully.',
            [
                'can_view' => true,

                'can_update' => $this->permissions->has(
                    $administrator,
                    'marketplace.merchants.update'
                ),

                /*
                 * Lifecycle and verification operations
                 * remain unavailable until implemented.
                 */

                'can_suspend' => false,
                'can_reactivate' => false,
                'can_verify' => false,
                'can_reject_verification' => false,
            ]
        );
    }
}
