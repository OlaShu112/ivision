<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Services\SubscriptionPricingService;
use App\Services\SubscriptionPromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class SubscriptionPricingController extends Controller
{
    public function __construct(
        private readonly SubscriptionPricingService $pricing,
        private readonly SubscriptionPromotionService $promotions
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Public Subscription Catalogue
    |--------------------------------------------------------------------------
    |
    | Returns active subscription plans and publicly advertised
    | promotional pricing configured by IVISION Super Admin.
    |
    | All monetary values are returned in minor units.
    |
    */

    public function index(): JsonResponse
    {
        $plans = SubscriptionPlan::query()
            ->active()
            ->whereRaw('LOWER(currency) = ?', ['gbp'])
            ->orderBy('monthly_price_minor')
            ->orderBy('id')
            ->get()
            ->map(fn (SubscriptionPlan $plan) =>
                $this->formatPlan($plan)
            )
            ->values();

        return response()->json([
            'success' => true,

            'data' => $plans,

            'meta' => [
                'total' => $plans->count(),
                'currency' => 'GBP',
                'billing_intervals' => [
                    'monthly',
                    'annual',
                ],
                'prices_in_minor_units' => true,
                'promotional_eligibility_required' => true,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Format Public Subscription Plan
    |--------------------------------------------------------------------------
    */

    private function formatPlan(
        SubscriptionPlan $plan
    ): array {
        return [
            'id' => $plan->id,

            'name' => $plan->name,

            'slug' => $plan->slug,

            'description' => $plan->description,

            'currency' => strtoupper(
                $plan->currency
            ),

            'monthly_price_minor' =>
                $plan->monthly_price_minor,

            'annual_price_minor' =>
                $plan->annual_price_minor,

            'product_limit' =>
                $plan->product_limit,

            'storage_limit_bytes' =>
                $plan->storage_limit_bytes,

            'ai_monthly_limit' =>
                $plan->ai_monthly_limit,

            'features' =>
                $plan->features ?? [],

            'pricing' => [
                'monthly' => $this->formatPricing(
                    $plan,
                    'monthly'
                ),

                'annual' => $this->formatPricing(
                    $plan,
                    'annual'
                ),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Standard and Promotional Pricing
    |--------------------------------------------------------------------------
    */

    private function formatPricing(
        SubscriptionPlan $plan,
        string $interval
    ): array {
        $standardPricing = $this->pricing->calculate(
            $plan,
            $interval
        );

        $offers = $this->promotions->publicOffers(
            $plan,
            $interval
        );

        $publicOffers = $offers
            ->map(function ($offer) use (
                $plan,
                $interval
            ) {
                try {
                    $calculated = $this->pricing->calculate(
                        $plan,
                        $interval,
                        $offer
                    );

                    if (!$calculated['has_discount']) {
                        return null;
                    }

                    return [
                        'id' => $offer->id,

                        'name' => $offer->name,

                        'eligibility' =>
                            $offer->eligibility,

                        'billing_interval' =>
                            $interval,

                        'currency' =>
                            strtoupper(
                                $calculated['currency']
                            ),

                        'standard_price_minor' =>
                            $calculated[
                                'standard_price_minor'
                            ],

                        'discounted_price_minor' =>
                            $calculated[
                                'discounted_price_minor'
                            ],

                        'renewal_price_minor' =>
                            $calculated[
                                'renewal_price_minor'
                            ],

                        'discount_amount_minor' =>
                            $calculated[
                                'discount_amount_minor'
                            ],

                        'discount_percentage' =>
                            $calculated[
                                'discount_percentage'
                            ],

                        'discount_duration_type' =>
                            $calculated[
                                'discount_duration_type'
                            ],

                        'discount_duration_periods' =>
                            $calculated[
                                'discount_duration_periods'
                            ],

                        'requires_eligibility_check' =>
                            true,
                    ];

                } catch (ValidationException $exception) {
                    report($exception);

                    return null;
                }
            })
            ->filter()
            ->sortBy('discounted_price_minor')
            ->values();

        return [
            'billing_interval' => $interval,

            'currency' => strtoupper(
                $standardPricing['currency']
            ),

            'standard_price_minor' =>
                $standardPricing[
                    'standard_price_minor'
                ],

            'renewal_price_minor' =>
                $standardPricing[
                    'renewal_price_minor'
                ],

            'has_public_offer' =>
                $publicOffers->isNotEmpty(),

            'best_public_offer' =>
                $publicOffers->first(),

            'offers' =>
                $publicOffers,
        ];
    }
}