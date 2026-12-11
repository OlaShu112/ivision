<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\MarketplaceMerchantProfile;
use Stripe\StripeClient;

class SubscriptionCheckoutService
{
    public function __construct(
        private readonly SubscriptionLifecycleService $lifecycle
    ) {
    }

    public function createSession(Store $store): array
    {
        abort_unless(
            config('subscriptions.checkout_enabled', false),
            503,
            'Subscription checkout is currently unavailable.'
        );

        abort_unless(
            SubscriptionLifecycleService::paymentModeConfigured(),
            503,
            'Subscription payment mode is not enabled.'
        );

        abort_unless(
            !empty(app(\App\Services\Payments\PlatformStripeCredentialService::class)->subscriptionWebhookSecret()),
            503,
            'Payment confirmation is not configured.'
        );

        $eligibility = $this->lifecycle
            ->paymentEligibility($store);

        abort_unless(
            $eligibility['eligible_for_payment'] === true,
            403,
            'Your business is not eligible for subscription payment.'
        );

        abort_unless(
            MarketplaceMerchantProfile::query()
                ->where('user_id', $store->user_id)
                ->where('status', 'active')
                ->where('verification_status', 'verified')
                ->exists(),
            403,
            'Merchant verification is required.'
        );

        $subscription = StoreSubscription::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->latest('id')
            ->firstOrFail();

        $plan = $subscription->plan;

        abort_unless(
            $plan && $plan->is_active,
            422,
            'The selected subscription plan is unavailable.'
        );

        abort_unless(
            in_array(
                $subscription->billing_interval,
                ['monthly', 'annual'],
                true
            ),
            422,
            'Invalid subscription billing interval.'
        );

        abort_unless(
            $subscription->status === 'pending'
            && empty($subscription->stripe_subscription_id),
            409,
            'This subscription cannot be purchased.'
        );

        abort_if(
            $subscription->subscription_offer_id
            || $subscription->subscription_coupon_id,
            422,
            'Promotional pricing requires confirmation.'
        );

        $annual =
            $subscription->billing_interval === 'annual';

        $priceId = $annual
            ? $plan->stripe_annual_price_id
            : $plan->stripe_monthly_price_id;

        abort_unless(
            $priceId && str_starts_with($priceId, 'price_'),
            503,
            'Subscription payment pricing is not configured.'
        );

        $secret = (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey();

        abort_unless(
            SubscriptionLifecycleService::paymentModeConfigured(),
            503,
            'Valid Stripe payment configuration is required.'
        );

        $stripe = new StripeClient($secret);

        $price = $stripe->prices->retrieve($priceId);

        $expectedAmount = $annual
            ? $plan->annual_price_minor
            : $plan->monthly_price_minor;

        abort_unless(
            $price->active
            && SubscriptionLifecycleService::acceptsPaymentMode($price->livemode)
            && $price->type === 'recurring'
            && $price->currency === 'gbp'
            && $price->billing_scheme === 'per_unit'
            && $price->recurring->usage_type === 'licensed'
            && $price->unit_amount === $expectedAmount
            && $price->recurring->interval ===
                ($annual ? 'year' : 'month')
            && $price->recurring->interval_count === 1
            && $subscription->standard_price_minor ===
                $expectedAmount
            && $subscription->renewal_price_minor ===
                $expectedAmount
            && strtolower(
                (string) $subscription->pricing_currency
            ) === 'gbp',
            409,
            'Subscription pricing requires confirmation.'
        );

        abort_unless(
            config('subscriptions.settlement_ready', false),
            503,
            'Subscription payment settlement is not ready.'
        );

        $frontend = rtrim(
            (string) config('stripe.frontend_url'),
            '/'
        );

        abort_unless(
            filter_var($frontend, FILTER_VALIDATE_URL),
            503,
            'Frontend URL is not configured.'
        );

        $attempt = \Illuminate\Support\Facades\DB::transaction(
            function () use ($store, $subscription, $priceId) {

                $lockedStore = Store::query()
                    ->lockForUpdate()
                    ->findOrFail($store->id);

                $locked = StoreSubscription::query()
                    ->lockForUpdate()
                    ->findOrFail($subscription->id);

                abort_unless(
                    $locked->store_id === $lockedStore->id
                    && $locked->status === 'pending'
                    && !$locked->stripe_subscription_id
                    && $this->lifecycle
                        ->paymentEligibility($lockedStore)
                        ['eligible_for_payment'] === true,
                    409,
                    'Subscription is no longer eligible.'
                );

                abort_unless(
                    MarketplaceMerchantProfile::query()
                        ->where('user_id', $lockedStore->user_id)
                        ->where('status', 'active')
                        ->where('verification_status', 'verified')
                        ->exists(),
                    403,
                    'Merchant verification is required.'
                );

                if ($locked->checkout_attempt_key) {

                    abort_unless(
                        ($locked->pricing_snapshot[
                            'checkout_price_id'
                        ] ?? null) === $priceId,
                        409,
                        'Existing checkout requires reconciliation.'
                    );

                    return $locked;
                }

                $snapshot = $locked->pricing_snapshot ?? [];

                $snapshot['checkout_price_id'] = $priceId;

                $locked->update([
                    'checkout_attempt_key' =>
                        (string) \Illuminate\Support\Str::uuid(),

                    'checkout_attempted_at' => now(),

                    'checkout_expires_at' =>
                        now()->addHours(2),

                    'pricing_snapshot' => $snapshot,
                ]);

                return $locked->refresh();
            }
        );

        if ($attempt->stripe_checkout_session_id) {

            $existing = $stripe->checkout->sessions->retrieve(
                $attempt->stripe_checkout_session_id
            );

            abort_unless(
                SubscriptionLifecycleService::acceptsPaymentMode($existing->livemode)
                && $existing->mode === 'subscription'
                && $existing->client_reference_id ===
                    (string) $attempt->id
                && ($existing->metadata->store_id ?? null) ===
                    (string) $store->id
                && $existing->status === 'open'
                && $existing->payment_status === 'unpaid'
                && $existing->url,
                409,
                'Existing checkout requires confirmation.'
            );

            return [
                'checkout_url' => $existing->url,
                'url' => $existing->url,
                'session_id' => $existing->id,
            ];
        }

        abort_unless(
            $attempt->checkout_expires_at
            && $attempt->checkout_expires_at
                ->greaterThan(now()->addMinutes(31)),
            409,
            'Checkout attempt requires reconciliation.'
        );

        $metadata = [
            'platform' => 'ivision',
            'purpose' => 'business_subscription',

            'store_id' =>
                (string) $store->id,

            'store_subscription_id' =>
                (string) $attempt->id,

            'subscription_plan_id' =>
                (string) $attempt->subscription_plan_id,
        ];

        $parameters = [
            'mode' => 'subscription',

            'allowed_payment_method_types' => ['card'],

            'billing_address_collection' => 'required',

            'client_reference_id' =>
                (string) $attempt->id,

            'line_items' => [
                [
                    'price' => $priceId,
                    'quantity' => 1,
                ],
            ],

            'metadata' => $metadata,

            'subscription_data' => [
                'metadata' => $metadata,
            ],

            'allow_promotion_codes' => false,

            'success_url' =>
                $frontend . '/open-store?payment=success',

            'cancel_url' =>
                $frontend . '/open-store?payment=cancelled',

            'expires_at' =>
                $attempt->checkout_expires_at->timestamp,
        ];

        $session = $stripe->checkout->sessions->create(
            $parameters,
            [
                'idempotency_key' =>
                    'ivision-subscription-'
                    . $attempt->checkout_attempt_key,
            ]
        );

        abort_unless(
            SubscriptionLifecycleService::acceptsPaymentMode($session->livemode)
            && $session->mode === 'subscription'
            && $session->client_reference_id ===
                (string) $attempt->id
            && $session->url,
            503,
            'Invalid Stripe checkout session.'
        );

        \Illuminate\Support\Facades\DB::transaction(
            function () use ($attempt, $session) {

                $locked = StoreSubscription::query()
                    ->lockForUpdate()
                    ->findOrFail($attempt->id);

                abort_unless(
                    $locked->checkout_attempt_key ===
                        $attempt->checkout_attempt_key
                    && (
                        !$locked->stripe_checkout_session_id
                        || $locked->stripe_checkout_session_id
                            === $session->id
                    ),
                    409,
                    'Checkout reconciliation required.'
                );

                $locked->update([
                    'stripe_checkout_session_id' =>
                        $session->id,
                ]);
            }
        );

        return [
            'checkout_url' => $session->url,
            'url' => $session->url,
            'session_id' => $session->id,
        ];
    }
}
