<?php

namespace App\Http\Controllers\Admin\International;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\SubscriptionPlanPrice;
use Illuminate\Http\JsonResponse;

class InternationalOverviewController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [

                'currencies' => [
                    'total' => Currency::count(),

                    'active' => Currency::active()->count(),

                    'inactive' => Currency::where(
                        'is_active',
                        false
                    )->count(),

                    'payment_enabled' =>
                        Currency::paymentEnabled()->count(),

                    'conversion_enabled' =>
                        Currency::conversionEnabled()->count(),
                ],

                'countries' => [
                    'total' => Country::count(),

                    'active' => Country::active()->count(),

                    'inactive' => Country::where(
                        'is_active',
                        false
                    )->count(),

                    'registration_enabled' =>
                        Country::registrationEnabled()->count(),

                    'payment_enabled' =>
                        Country::paymentEnabled()->count(),
                ],

                'exchange_rates' => [
                    'total' => ExchangeRate::count(),

                    'current' =>
                        ExchangeRate::current()->count(),

                    'manual' =>
                        ExchangeRate::manual()->count(),

                    'automatic' =>
                        ExchangeRate::automatic()->count(),

                    'last_updated_at' =>
                        ExchangeRate::max('created_at'),
                ],

                'regional_pricing' => [
                    'total' =>
                        SubscriptionPlanPrice::count(),

                    'active' =>
                        SubscriptionPlanPrice::active()->count(),

                    'test_mode' =>
                        SubscriptionPlanPrice::where(
                            'livemode',
                            false
                        )->count(),

                    'live_mode' =>
                        SubscriptionPlanPrice::where(
                            'livemode',
                            true
                        )->count(),
                ],

                'settings' => [
                    'default_currency' =>
                        config('currencies.default', 'GBP'),

                    'reporting_currency' =>
                        config(
                            'currencies.reporting_currency',
                            'GBP'
                        ),

                    'exchange_rate_provider' =>
                        config(
                            'currencies.exchange_rates.provider',
                            'manual'
                        ),

                    'exchange_rates_enabled' =>
                        config(
                            'currencies.exchange_rates.enabled',
                            false
                        ),

                    'automatic_conversion_enabled' =>
                        config(
                            'currencies.pricing.allow_automatic_conversion',
                            false
                        ),

                    'manual_selection_enabled' =>
                        config(
                            'currencies.resolution.allow_manual_selection',
                            true
                        ),

                    'ip_geolocation_enabled' =>
                        config(
                            'currencies.resolution.use_ip_geolocation',
                            false
                        ),
                ],
            ],
        ]);
    }
}