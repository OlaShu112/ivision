<?php

namespace App\Http\Controllers\Seller\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\WebsiteTemplateCatalogueService;
use App\Services\WebsiteTemplateEntitlementService;
use App\Services\WebsiteTemplatePurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateMarketplaceController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplateCatalogueService $catalogue,
        private readonly WebsiteTemplateEntitlementService $entitlements,
        private readonly WebsiteTemplatePurchaseService $purchases
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Authenticated Business
    |--------------------------------------------------------------------------
    */

    private function currentStore(Request $request): Store
    {
        $store = $request->attributes->get('store');

        abort_unless(
            $store instanceof Store
            && $request->user() !== null
            && (int) $store->user_id === (int) $request->user()->id
            && $store->status === 'active',
            403,
            'An authorised active business is required.'
        );

        return $store;
    }

    /*
    |--------------------------------------------------------------------------
    | Business Template Marketplace
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        $filters = $request->validate([
            'search' => 'nullable|string|max:150',
            'category' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        $filters['business_type'] =
            $store->businessCategory?->slug
            ?? $store->type
            ?? 'general';

        $templates = $this->catalogue->getPublicCatalogue(
            $filters,
            'gbp',
            false
        );

        return response()->json([
            'success' => true,
            'data' => $templates->items(),
            'meta' => [
                'current_page' => $templates->currentPage(),
                'last_page' => $templates->lastPage(),
                'per_page' => $templates->perPage(),
                'total' => $templates->total(),
            ],
            'checkout_enabled' => false,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Template Entitlement
    |--------------------------------------------------------------------------
    */

    public function entitlement(
        Request $request,
        int $template
    ): JsonResponse {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,
            'data' => $this->entitlements->getEntitlementStatus(
                $store->id,
                $template,
                $request->user(),
                'gbp'
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Template Licences
    |--------------------------------------------------------------------------
    */

    public function licenses(Request $request): JsonResponse
    {
        $store = $this->currentStore($request);

        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        $licenses = $this->entitlements->getStoreLicenses(
            $store->id,
            $request->user(),
            (int) ($validated['per_page'] ?? 20)
        );

        return response()->json([
            'success' => true,
            'data' => $licenses->items(),
            'meta' => [
                'current_page' => $licenses->currentPage(),
                'last_page' => $licenses->lastPage(),
                'per_page' => $licenses->perPage(),
                'total' => $licenses->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Purchase Quote
    |--------------------------------------------------------------------------
    */

    public function quote(
        Request $request,
        int $template
    ): JsonResponse {
        $store = $this->currentStore($request);

        return response()->json([
            'success' => true,
            'data' => $this->purchases->getPurchaseQuote(
                $store->id,
                $template,
                $request->user(),
                'gbp'
            ),
            'checkout_enabled' => false,
        ]);
    }
}