<?php

namespace App\Http\Controllers\Admin\WebsiteTemplates;

use App\Http\Controllers\Controller;
use App\Models\WebsiteTemplatePrice;
use App\Services\WebsiteTemplatePricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TemplatePriceWriteController extends Controller
{
    public function __construct(
        private readonly WebsiteTemplatePricingService $pricing
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Draft Price
    |--------------------------------------------------------------------------
    */

    private function validatePrice(
        Request $request
    ): array {

        return $request->validate([

            'price_minor' => [
                'required',
                'integer',
                'min:0',
                'max:99999999',
            ],

            'sale_price_minor' => [
                'nullable',
                'integer',
                'min:0',
                'lt:price_minor',
            ],

            'starts_at' => [
                'nullable',
                'date',
            ],

            'ends_at' => [
                'nullable',
                'date',
                'after:starts_at',
            ],

            'sale_starts_at' => [
                'nullable',
                'date',
            ],

            'sale_ends_at' => [
                'nullable',
                'date',
                'after:sale_starts_at',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'livemode' => ['prohibited'],

            'is_active' => ['prohibited'],

            'stripe_product_id' => ['prohibited'],

            'stripe_price_id' => ['prohibited'],

            'stripe_sale_price_id' => ['prohibited'],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Draft Price
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        int $template
    ): JsonResponse {

        Gate::authorize(
            'website_templates.pricing.manage'
        );

        $data = $this->validatePrice($request);

        $reason = $data['reason'];

        unset($data['reason']);

        $data['currency'] = 'gbp';
        $data['livemode'] = false;
        $data['is_active'] = false;

        $price = $this->pricing->createPrice(
            $template,
            $data,
            $request->user(),
            $reason
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Draft template price created successfully.',

            'data' =>
                $this->pricing->getPriceSnapshot($price),

            'checkout_enabled' => false,

        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Existing Draft Price
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        int $template,
        int $price
    ): JsonResponse {

        Gate::authorize(
            'website_templates.pricing.manage'
        );

        $data = $this->validatePrice($request);

        $reason = $data['reason'];

        unset($data['reason']);

        $data['currency'] = 'gbp';
        $data['livemode'] = false;
        $data['is_active'] = false;

        $updated = DB::transaction(function () use (
            $request,
            $template,
            $price,
            $data,
            $reason
        ) {

            $record = WebsiteTemplatePrice::query()
                ->where('website_template_id', $template)
                ->where('livemode', false)
                ->findOrFail($price);

            abort_if(
                $record->is_active,
                422,
                'Active prices cannot be edited directly.'
            );

            return $this->pricing->updatePrice(
                $template,
                $price,
                $data,
                $request->user(),
                $reason
            );

        }, 3);

        return response()->json([
            'success' => true,

            'message' =>
                'Draft template price updated successfully.',

            'data' =>
                $this->pricing->getPriceSnapshot($updated),

            'checkout_enabled' => false,
        ]);
    }
}