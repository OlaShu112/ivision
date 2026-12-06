<?php

namespace App\Http\Controllers\Admin\MarketplaceManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\MarketplaceManagement\StorefrontIndexRequest;
use App\Http\Requests\MarketplaceManagement\CreateStorefrontRequest;
use App\Http\Requests\MarketplaceManagement\UpdateStorefrontRequest;
use App\Http\Requests\MarketplaceManagement\StorefrontStatusRequest;

use App\Models\User;

use App\Services\MarketplaceManagement\MarketplacePermissionService;
use App\Services\MarketplaceManagement\StorefrontManagementService;
use App\Services\MarketplaceManagement\StorefrontWriteService;
use App\Services\MarketplaceManagement\StorefrontLifecycleService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontManagementController extends Controller
{
    public function __construct(
        private readonly StorefrontManagementService $storefronts,
        private readonly MarketplacePermissionService $permissions,
        private readonly StorefrontWriteService $writes,
        private readonly StorefrontLifecycleService $lifecycle
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticated Administrator
    |--------------------------------------------------------------------------
    */

    private function administrator(
        Request $request
    ): User {

        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Unauthenticated.'
        );

        abort_unless(
            $user->isAdmin(),
            403,
            'Administrator access required.'
        );

        return $user;
    }

    private function authorizeView(
        Request $request
    ): void {

        $this->permissions->authorize(
            $this->administrator($request),
            'marketplace.stores.view'
        );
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
    | Storefront Directory
    |--------------------------------------------------------------------------
    */

    public function index(
        StorefrontIndexRequest $request
    ): JsonResponse {

        $this->authorizeView($request);

        return $this->success(
            'Storefronts retrieved successfully.',
            $this->storefronts->index(
                $request->validated()
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        Request $request
    ): JsonResponse {

        $this->authorizeView($request);

        return $this->success(
            'Storefront statistics retrieved successfully.',
            $this->storefronts->statistics()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Details
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $store
    ): JsonResponse {

        $this->authorizeView($request);

        return $this->success(
            'Storefront details retrieved successfully.',
            $this->storefronts->show($store)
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
            $this->storefronts->categories()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Eligible Business Owners
    |--------------------------------------------------------------------------
    */

    public function eligibleOwners(
        Request $request
    ): JsonResponse {

        $data = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],
        ]);

        return $this->success(
            'Eligible business owners retrieved successfully.',

            $this->writes->eligibleOwners(
                $this->administrator($request),
                $data['search'] ?? ''
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Create Storefront
    |--------------------------------------------------------------------------
    */

    public function store(
        CreateStorefrontRequest $request
    ): JsonResponse {

        $store = $this->writes->create(
            $this->administrator($request),
            $request->validated()
        );

        return $this->success(
            'Storefront created and awaiting approval.',

            [
                'id' => $store->id,
                'name' => $store->name,
                'status' => $store->status,
                'status_version' => $store->status_version,
            ],

            201
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Storefront
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateStorefrontRequest $request,
        int $store
    ): JsonResponse {

        $updated = $this->writes->update(
            $this->administrator($request),
            $store,
            $request->validated()
        );

        return $this->success(
            'Storefront updated successfully.',

            [
                'id' => $updated->id,
                'tagline' => $updated->tagline,
                'accent' => $updated->accent,
                'updated_at' => $updated->updated_at,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Lifecycle Operations
    |--------------------------------------------------------------------------
    */

    private function transition(
        StorefrontStatusRequest $request,
        int $store,
        string $operation
    ): JsonResponse {

        $updated = $this->lifecycle->transition(
            $this->administrator($request),
            $store,
            $operation,
            $request->validated()
        );

        return $this->success(
            match ($operation) {

                'approve' =>
                    'Storefront approved successfully.',

                'reject' =>
                    'Storefront application rejected.',

                'suspend' =>
                    'Storefront suspended successfully.',

                'reactivate' =>
                    'Storefront reactivated successfully.',
            },

            [
                'id' => $updated->id,
                'name' => $updated->name,
                'status' => $updated->status,
                'status_version' => $updated->status_version,
                'updated_at' => $updated->updated_at,
            ]
        );
    }

    public function approve(
        StorefrontStatusRequest $request,
        int $store
    ): JsonResponse {

        return $this->transition(
            $request,
            $store,
            'approve'
        );
    }

    public function reject(
        StorefrontStatusRequest $request,
        int $store
    ): JsonResponse {

        return $this->transition(
            $request,
            $store,
            'reject'
        );
    }

    public function suspend(
        StorefrontStatusRequest $request,
        int $store
    ): JsonResponse {

        return $this->transition(
            $request,
            $store,
            'suspend'
        );
    }

    public function reactivate(
        StorefrontStatusRequest $request,
        int $store
    ): JsonResponse {

        return $this->transition(
            $request,
            $store,
            'reactivate'
        );
    }
}
