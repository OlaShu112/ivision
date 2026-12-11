<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionLifecycleService
{
    /**
     * Register a pending subscription.
     *
     * Registration does not authorise payment
     * or activate commercial access.
     */
    public function registerPending(
        Store $store,
        string $planSlug,
        string $billingInterval,
        string $websiteType
    ): StoreSubscription {

        if (
            ($store->website_type ?? 'ecommerce') !== 'ecommerce' ||
            !in_array(
                $store->preferred_template,
                [null, 'ivision-classic'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'website_type' =>
                    'Your selected website is awaiting activation.',
            ]);
        }

        if ($websiteType !== 'ecommerce') {
            throw ValidationException::withMessages([
                'website_type' =>
                    'This website solution is not yet available.',
            ]);
        }

        if (!in_array(
            $billingInterval,
            ['monthly', 'annual'],
            true
        )) {
            throw ValidationException::withMessages([
                'billing' => 'Invalid billing interval.',
            ]);
        }

        return DB::transaction(function () use (
            $store,
            $planSlug,
            $billingInterval,
            $websiteType
        ) {
            $lockedStore = Store::query()
                ->lockForUpdate()
                ->findOrFail($store->id);

            $approvedAndVerified =
                $lockedStore->status === 'active'
                && $lockedStore->approved_at !== null
                && \App\Models\MarketplaceMerchantProfile::query()
                    ->where('user_id', $lockedStore->user_id)
                    ->where('status', 'active')
                    ->where('verification_status', 'verified')
                    ->exists();

            if (
                $lockedStore->is_main ||
                (
                    $lockedStore->status !== 'pending'
                    && !$approvedAndVerified
                )
            ) {
                throw ValidationException::withMessages([
                    'store' =>
                        'This business is not eligible for registration.',
                ]);
            }

            $plan = SubscriptionPlan::query()
                ->active()
                ->where('slug', $planSlug)
                ->where('currency', 'gbp')
                ->lockForUpdate()
                ->first();

            if (!$plan) {
                throw ValidationException::withMessages([
                    'plan' =>
                        'The selected subscription plan is unavailable.',
                ]);
            }

            $existing = StoreSubscription::query()
                ->where('store_id', $lockedStore->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'plan' =>
                        'This business already has a subscription record.',
                ]);
            }

            $price = $plan->priceFor($billingInterval);

            return StoreSubscription::create([
                'store_id' => $lockedStore->id,

                'subscription_plan_id' => $plan->id,

                'status' => 'pending',

                'billing_interval' => $billingInterval,

                'standard_price_minor' => $price,

                'renewal_price_minor' => $price,

                'pricing_currency' => $plan->currency,

                'pricing_snapshot' => [
                    'website_type' => $websiteType,
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'plan_slug' => $plan->slug,
                    'billing_interval' => $billingInterval,
                    'price_minor' => $price,
                    'currency' => $plan->currency,
                    'captured_at' => now()->toIso8601String(),
                    'price_confirmed' => false,
                ],

                'pricing_agreed_at' => null,

                'current_period_start' => null,

                'current_period_end' => null,

                'stripe_customer_id' => null,

                'stripe_subscription_id' => null,
            ]);
        }, 3);
    }

    /**
     * Determine whether a business is eligible
     * to proceed to subscription payment.
     */
    public function paymentEligibility(Store $store): array
    {
        $subscription = StoreSubscription::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->latest('id')
            ->first();

        $verified = \App\Models\MarketplaceMerchantProfile::query()
            ->where('user_id', $store->user_id)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->exists();

        $approved =
            !$store->is_main
            && $store->status === 'active'
            && $store->approved_at !== null
            && $verified;

        $planAvailable =
            $subscription !== null
            && $subscription->plan !== null
            && $subscription->plan->is_active;

        $eligible =
            $approved
            && $planAvailable
            && $subscription->status === 'pending'
            && empty($subscription->stripe_subscription_id);

        return [
            'business_status' => $store->status,
            'merchant_verified' => $verified,
            'business_approved' => $approved,
            'subscription_status' =>
                $subscription?->status,
            'subscription_id' =>
                $subscription?->id,
            'plan_available' => $planAvailable,
            'eligible_for_payment' => $eligible,
            'checkout_enabled' =>
                $eligible
                && config('subscriptions.checkout_enabled', false)
                && self::paymentModeConfigured()
                && config('subscriptions.settlement_ready', false)
                && str_starts_with(
                    (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->subscriptionWebhookSecret(),
                    'whsec_'
                )
                && self::paymentModeConfigured()
                && str_starts_with(
                    (string) (
                        $subscription->billing_interval === 'annual'
                            ? $subscription->plan->stripe_annual_price_id
                            : $subscription->plan->stripe_monthly_price_id
                    ),
                    'price_'
                ),
        ];
    }


    /**
     * Determine whether a business can access its dashboard.
     */
    public function dashboardAccess(
        \App\Models\Store $store
    ): array {
        $result = [
            'allowed' => false,
            'reason' => null,
        ];

        if ($store->status !== 'active') {
            $result['reason'] = 'BUSINESS_NOT_ACTIVE';

            return $result;
        }

        // Preserve IVISION's own platform storefront.
        if ($store->is_main) {
            $result['allowed'] = true;

            return $result;
        }

        if (!$store->approved_at) {
            $result['reason'] = 'BUSINESS_APPROVAL_REQUIRED';

            return $result;
        }

        $verified = \App\Models\MarketplaceMerchantProfile::query()
            ->where('user_id', $store->user_id)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->exists();

        if (!$verified) {
            $result['reason'] = 'MERCHANT_VERIFICATION_REQUIRED';

            return $result;
        }

        $subscription = \App\Models\StoreSubscription::query()
            ->where('store_id', $store->id)
            ->latest('id')
            ->first();

        if (!$subscription) {
            $result['reason'] = 'SUBSCRIPTION_REQUIRED';

            return $result;
        }

        if (
            $subscription->status !== 'active'
            || empty($subscription->stripe_subscription_id)
            || !$subscription->current_period_start
            || $subscription->current_period_start->isFuture()
            || !$subscription->current_period_end
            || !$subscription->current_period_end->isFuture()
            || $subscription->current_period_end->lessThanOrEqualTo(
                $subscription->current_period_start
            )
        ) {
            $result['reason'] = 'ACTIVE_SUBSCRIPTION_REQUIRED';

            return $result;
        }

        $paid = \App\Models\SubscriptionPayment::query()
            ->where('store_id', $store->id)
            ->where('store_subscription_id', $subscription->id)
            ->where('provider', 'stripe')
            ->where('status', 'succeeded')
            ->where('livemode', self::expectedLiveMode())
            ->where('paid_at', '>=', $subscription->current_period_start)
            ->where('paid_at', '<=', now())
            ->exists();

        if (!$subscription->current_period_start || !$paid) {
            $result['reason'] = 'PAYMENT_CONFIRMATION_REQUIRED';

            return $result;
        }

        $result['allowed'] = true;

        return $result;
    }


    /*
    |--------------------------------------------------------------------------
    | IVISION Subscription Payment Mode
    |--------------------------------------------------------------------------
    */

    public static function testPaymentMode(): bool
    {
        return app()->environment('local', 'testing')
            && config('subscriptions.test_payments_enabled') === true
            && config('subscriptions.live_payments_enabled') === false
            && config('finance.default_livemode') === false
            && config('finance.live_operations_enabled') === false
            && str_starts_with(
                (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey(),
                'sk_test_'
            );
    }

    public static function paymentModeConfigured(): bool
    {
        return self::testPaymentMode()
            || (
                config('subscriptions.live_payments_enabled') === true
                && config('subscriptions.test_payments_enabled') === false
                && str_starts_with(
                    (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey(),
                    'sk_live_'
                )
            );
    }

    public static function expectedLiveMode(): bool
    {
        return !self::testPaymentMode();
    }

    public static function acceptsPaymentMode($livemode): bool
    {
        return self::paymentModeConfigured()
            && is_bool($livemode)
            && $livemode === self::expectedLiveMode();
    }

}
