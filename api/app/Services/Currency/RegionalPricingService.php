<?php

namespace App\Services\Currency;

use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanPrice;
use App\Models\Currency;
use Illuminate\Validation\ValidationException;

class RegionalPricingService
{
    public function __construct(
        private readonly CurrencyService $currencies,
        private readonly MoneyService $money,
        private readonly ExchangeRateService $exchangeRates
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Subscription Price
    |--------------------------------------------------------------------------
    */

    public function resolveSubscriptionPrice(
        SubscriptionPlan $plan,
        string $interval,
        string $currencyCode,
        bool $livemode = false
    ): array {
        $this->validateInterval($interval);

        if (!$plan->is_active) {
            throw ValidationException::withMessages([
                'plan' =>
                    'The subscription plan is unavailable.',
            ]);
        }

        $targetCurrency = $this->currencies
            ->requireActiveCurrency($currencyCode);

        $baseCurrency = $this->currencies
            ->requireActiveCurrency($plan->currency);

        /*
        |--------------------------------------------------------------------------
        | Configured Regional Price
        |--------------------------------------------------------------------------
        */

        if (
            config(
                'currencies.pricing.allow_regional_overrides',
                true
            )
        ) {
            $regionalPrice = SubscriptionPlanPrice::query()
                ->where(
                    'subscription_plan_id',
                    $plan->id
                )
                ->where(
                    'currency_id',
                    $targetCurrency->id
                )
                ->forEnvironment($livemode)
                ->first();

            if ($regionalPrice) {
                if (!$regionalPrice->isAvailable()) {
                    return $this->basePrice(
                        $plan,
                        $interval,
                        $baseCurrency,
                        $targetCurrency->code
                    );
                }

                return $this->regionalPrice(
                    $plan,
                    $regionalPrice,
                    $targetCurrency,
                    $interval
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Existing Base Currency Price
        |--------------------------------------------------------------------------
        */

        if ($baseCurrency->id === $targetCurrency->id) {
            return $this->basePrice(
                $plan,
                $interval,
                $baseCurrency,
                $targetCurrency->code
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Automatic Currency Conversion
        |--------------------------------------------------------------------------
        */

        if (
            config(
                'currencies.pricing.allow_automatic_conversion',
                false
            )
            && config(
                'currencies.exchange_rates.enabled',
                false
            )
            && $targetCurrency->supportsAutomaticConversion()
        ) {
            $rate = $this->exchangeRates->getLatestRate(
                $baseCurrency,
                $targetCurrency
            );

            if ($rate && $rate->isUsable()) {
                $conversion = $this->exchangeRates
                    ->convert(
                        $plan->priceFor($interval),
                        $baseCurrency->code,
                        $targetCurrency->code
                    );

                return [
                    'subscription_plan_id' => $plan->id,

                    'plan_name' => $plan->name,

                    'billing_interval' => $interval,

                    'requested_currency' =>
                        $targetCurrency->code,

                    'currency' => $targetCurrency->code,

                    'price' => $this->money->describe(
                        $conversion['converted_amount_minor'],
                        $targetCurrency
                    ),

                    'pricing_source' => 'automatic_conversion',

                    'exchange_rate_id' =>
                        $conversion['exchange_rate_id'],

                    'exchange_rate' =>
                        $conversion['exchange_rate'],

                    'is_estimated' => true,

                    'is_fallback' => false,

                    'stripe_price_id' => null,

                    'checkout_ready' => false,
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Safe Base Currency Fallback
        |--------------------------------------------------------------------------
        */

        return $this->basePrice(
            $plan,
            $interval,
            $baseCurrency,
            $targetCurrency->code
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Configured Regional Price Response
    |--------------------------------------------------------------------------
    */

    private function regionalPrice(
        SubscriptionPlan $plan,
        SubscriptionPlanPrice $regionalPrice,
        Currency $currency,
        string $interval
    ): array {
        return [
            'subscription_plan_id' => $plan->id,

            'plan_name' => $plan->name,

            'regional_price_id' => $regionalPrice->id,

            'billing_interval' => $interval,

            'requested_currency' => $currency->code,

            'currency' => $currency->code,

            'price' => $this->money->describe(
                $regionalPrice->priceFor($interval),
                $currency
            ),

            'pricing_source' =>
                $regionalPrice->pricing_source,

            'exchange_rate_id' =>
                $regionalPrice->exchange_rate_id,

            'is_estimated' => false,

            'is_fallback' => false,

            'stripe_price_id' =>
                $regionalPrice->stripePriceFor($interval),

            'checkout_ready' => false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Base Price Response
    |--------------------------------------------------------------------------
    */

    private function basePrice(
        SubscriptionPlan $plan,
        string $interval,
        Currency $currency,
        string $requestedCurrency
    ): array {
        $stripePriceId = match ($interval) {
            'monthly' => $plan->stripe_monthly_price_id,

            'annual' => $plan->stripe_annual_price_id,
        };

        return [
            'subscription_plan_id' => $plan->id,

            'plan_name' => $plan->name,

            'billing_interval' => $interval,

            'requested_currency' => $requestedCurrency,

            'currency' => $currency->code,

            'price' => $this->money->describe(
                $plan->priceFor($interval),
                $currency
            ),

            'pricing_source' => 'base_price',

            'exchange_rate_id' => null,

            'is_estimated' => false,

            'is_fallback' =>
                $requestedCurrency !== $currency->code,

            'stripe_price_id' => $stripePriceId,

            'checkout_ready' => false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Billing Interval
    |--------------------------------------------------------------------------
    */

    private function validateInterval(
        string $interval
    ): void {
        if (
            !in_array(
                $interval,
                ['monthly', 'annual'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'billing_interval' =>
                    'Invalid subscription billing interval.',
            ]);
        }
    }
}