<?php

namespace App\Http\Controllers\Admin\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Services\WebsiteTemplatePricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TemplatePricingController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplatePricingService $pricing
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Template Pricing
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.view');

        $filters = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $filters['livemode'] = false;
        $filters['currency'] = 'gbp';

        $prices = $this->pricing->getPrices(
            $template,
            $request->user(),
            $filters
        );

        return response()->json([
            'success' => true,
            'data' => $prices->items(),
            'meta' => [
                'current_page' => $prices->currentPage(),
                'last_page' => $prices->lastPage(),
                'per_page' => $prices->perPage(),
                'total' => $prices->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Price
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $template,
        int $price
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.view');

        return response()->json([
            'success' => true,
            'data' => $this->pricing->getPrice(
                $template,
                $price,
                $request->user()
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.view');

        return response()->json([
            'success' => true,
            'data' => $this->pricing->getPricingStatistics(
                $template,
                $request->user(),
                'gbp',
                false
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing History
    |--------------------------------------------------------------------------
    */

    public function history(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.history');

        $filters = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $history = $this->pricing->getPricingHistory(
            $template,
            $request->user(),
            $filters
        );

        return response()->json([
            'success' => true,
            'data' => $history->items(),
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'total' => $history->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Discount Calculator
    |--------------------------------------------------------------------------
    */

    public function calculateDiscount(
        Request $request
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.manage');

        $data = $request->validate([
            'original_price_minor' =>
                'required|integer|min:1|max:99999999',

            'sale_price_minor' =>
                'required|integer|min:0|lte:original_price_minor',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->pricing->calculateDiscount(
                (int) $data['original_price_minor'],
                (int) $data['sale_price_minor']
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Promotional Price Calculator
    |--------------------------------------------------------------------------
    */

    public function calculatePromotion(
        Request $request
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.manage');

        $data = $request->validate([
            'original_price_minor' =>
                'required|integer|min:1|max:99999999',

            'discount_basis_points' =>
                'required|integer|min:0|max:10000',
        ]);

        $original = (int) $data['original_price_minor'];

        $sale = $this->pricing->calculatePromotionalPrice(
            $original,
            (int) $data['discount_basis_points']
        );

        return response()->json([
            'success' => true,
            'data' => [
                'original_price_minor' => $original,
                'sale_price_minor' => $sale,
                'discount_minor' => $original - $sale,
                'currency' => 'gbp',
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Price
    |--------------------------------------------------------------------------
    */

    public function activate(
        Request $request,
        int $template,
        int $price
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.activate');

        $data = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ]);

        $record = $this->pricing->activatePrice(
            $template,
            $price,
            $request->user(),
            $data['reason']
        );

        return response()->json([
            'success' => true,
            'message' => 'Price activated successfully.',
            'data' => $this->pricing->getPriceSnapshot($record),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Deactivate Price
    |--------------------------------------------------------------------------
    */

    public function deactivate(
        Request $request,
        int $template,
        int $price
    ): JsonResponse {

        Gate::authorize('website_templates.pricing.activate');

        $data = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ]);

        $record = $this->pricing->deactivatePrice(
            $template,
            $price,
            $request->user(),
            $data['reason']
        );

        return response()->json([
            'success' => true,
            'message' => 'Price deactivated successfully.',
            'data' => $this->pricing->getPriceSnapshot($record),
        ]);
    }
}