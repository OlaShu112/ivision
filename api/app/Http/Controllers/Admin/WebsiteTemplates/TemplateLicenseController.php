<?php

namespace App\Http\Controllers\Admin\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Services\WebsiteTemplateEntitlementService;
use App\Services\WebsiteTemplatePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TemplateLicenseController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateEntitlementService $entitlements
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Licence Listing
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        Gate::authorize(
            WebsiteTemplatePermissionService::LICENSES_VIEW
        );

        $filters = $request->validate([
            'store_id' => 'nullable|integer|min:1',

            'website_template_id' =>
                'nullable|integer|min:1',

            'status' =>
                'nullable|in:pending,active,suspended,revoked,expired',

            'source' =>
                'nullable|in:legacy,free,purchase,subscription,administrator',

            'per_page' =>
                'nullable|integer|min:1|max:50',

            'page' =>
                'nullable|integer|min:1',
        ]);

        $filters['livemode'] = false;

        $licenses = $this->entitlements->getLicenses(
            $request->user(),
            $filters
        );

        return response()->json([
            'success' => true,

            'data' => $licenses->items(),

            'meta' => [
                'current_page' =>
                    $licenses->currentPage(),

                'last_page' =>
                    $licenses->lastPage(),

                'per_page' =>
                    $licenses->perPage(),

                'total' =>
                    $licenses->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Licence
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $license
    ): JsonResponse {
        Gate::authorize(
            WebsiteTemplatePermissionService::LICENSES_VIEW
        );

        return response()->json([
            'success' => true,

            'data' => $this->entitlements->getLicense(
                $license,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        Request $request
    ): JsonResponse {
        Gate::authorize(
            WebsiteTemplatePermissionService::LICENSES_VIEW
        );

        $data = $request->validate([
            'template_id' =>
                'nullable|integer|min:1',
        ]);

        return response()->json([
            'success' => true,

            'data' => $this->entitlements->getLicenseStatistics(
                $request->user(),
                false,
                isset($data['template_id'])
                    ? (int) $data['template_id']
                    : null
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Impact Report
    |--------------------------------------------------------------------------
    */

    public function impact(
        Request $request,
        int $license
    ): JsonResponse {
        Gate::authorize(
            WebsiteTemplatePermissionService::LICENSES_VIEW
        );

        return response()->json([
            'success' => true,

            'data' => $this->entitlements->getLicenseImpact(
                $license,
                $request->user()
            ),
        ]);
    }
}