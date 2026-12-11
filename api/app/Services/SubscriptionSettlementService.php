<?php

namespace App\Services;

use App\Models\StoreSubscription;
use App\Services\Finance\SubscriptionPaymentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Stripe\Event;
use Stripe\StripeClient;
use RuntimeException;

class SubscriptionSettlementService
{
    public function __construct(
        private readonly SubscriptionPaymentService $payments,
        private readonly StoreNotificationService $notifications
    ) {
    }

    public function handle(Event $event): void
    {
        if (!SubscriptionLifecycleService::acceptsPaymentMode($event->livemode)) {
            return;
        }

        if ($event->type === 'checkout.session.completed') {

            $session = $this->stripeClient()
                ->checkout->sessions->retrieve(
                    $event->data->object->id
                );

            if (
                !SubscriptionLifecycleService::acceptsPaymentMode($session->livemode)
                || $session->mode !== 'subscription'
                || ($session->metadata->platform ?? null) !== 'ivision'
                || ($session->metadata->purpose ?? null) !== 'business_subscription'
                || $session->status !== 'complete'
                || $session->payment_status !== 'paid'
                || !$session->subscription
                || !$session->invoice
            ) {
                return;
            }

            $this->settleInvoice(
                $session->invoice
            );

            return;
        }

        if ($event->type === 'invoice.paid') {
            $this->settleInvoice(
                $event->data->object->id
            );

            return;
        }

        if ($event->type === 'checkout.session.expired') {
            $this->releaseExpiredCheckout(
                $event->data->object->id
            );

            return;
        }

        if ($event->type === 'invoice.payment_failed') {

            $invoice = $event->data->object;

            $subscriptionId =
                $invoice->parent
                    ?->subscription_details
                    ?->subscription
                ?? $invoice->subscription
                ?? null;

            if ($subscriptionId) {
                $this->synchroniseSubscription(
                    $subscriptionId
                );
            }

            return;
        }

        if (in_array($event->type, [
            'customer.subscription.updated',
            'customer.subscription.deleted',
        ], true)) {

            $this->synchroniseSubscription(
                $event->data->object->id
            );
        }
    }

    private function settleInvoice(
        string $invoiceId
    ): void {

        $secret = (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey();

        if (!SubscriptionLifecycleService::paymentModeConfigured()) {
            throw new RuntimeException(
                'Valid Stripe payment configuration required.'
            );
        }

        $stripe = new StripeClient($secret);

        $invoice = $stripe->invoices->retrieve(
            $invoiceId
        );

        $stripeSubscriptionId =
            $invoice->parent
                ?->subscription_details
                ?->subscription
            ?? $invoice->subscription
            ?? null;

        if (!$stripeSubscriptionId) {
            return;
        }

        $remote = $stripe->subscriptions->retrieve(
            $stripeSubscriptionId
        );

        if (
            ($remote->metadata->platform ?? null)
                !== 'ivision'
            || ($remote->metadata->purpose ?? null)
                !== 'business_subscription'
        ) {
            return;
        }

        $localId =
            $remote->metadata->store_subscription_id
            ?? null;

        if (
            !$localId
            || !SubscriptionLifecycleService::acceptsPaymentMode($invoice->livemode)
            || !SubscriptionLifecycleService::acceptsPaymentMode($remote->livemode)
            || $invoice->status !== 'paid'
            || $invoice->paid_out_of_band
            || $invoice->currency !== 'gbp'
            || $invoice->amount_paid <= 0
            || $invoice->amount_remaining !== 0
            || !in_array($invoice->billing_reason, [
                'subscription_create',
                'subscription_cycle',
            ], true)
        ) {
            throw new RuntimeException(
                'Subscription invoice validation failed.'
            );
        }

        $subscription = StoreSubscription::query()
            ->with('store')
            ->findOrFail($localId);

        if (
            !$subscription->stripe_checkout_session_id
        ) {
            throw new RuntimeException(
                'Checkout session reconciliation required.'
            );
        }

        $session = $stripe->checkout->sessions->retrieve(
            $subscription->stripe_checkout_session_id
        );

        if (
            !SubscriptionLifecycleService::acceptsPaymentMode($session->livemode)
            || $session->mode !== 'subscription'
            || $session->status !== 'complete'
            || $session->subscription !== $remote->id
            || $session->customer !== $remote->customer
            || $session->client_reference_id !==
                (string) $subscription->id
            || $invoice->customer !== $remote->customer
            || ($remote->metadata->store_id ?? null) !==
                (string) $subscription->store_id
            || ($remote->metadata->subscription_plan_id ?? null)
                !== (string) $subscription->subscription_plan_id
        ) {
            throw new RuntimeException(
                'Subscription ownership validation failed.'
            );
        }

        $items = $remote->items->data;

        if (count($items) !== 1) {
            throw new RuntimeException(
                'Unexpected subscription items.'
            );
        }

        $item = $items[0];

        $priceId =
            $subscription->pricing_snapshot[
                'checkout_price_id'
            ] ?? null;

        $expectedAmount =
            $subscription->renewal_price_minor;

        if (
            !$priceId
            || $item->price->id !== $priceId
            || $item->quantity !== 1
            || $item->price->currency !== 'gbp'
            || $item->price->unit_amount !== $expectedAmount
            || $invoice->amount_paid !== $expectedAmount
            || $invoice->total !== $expectedAmount
        ) {
            throw new RuntimeException(
                'Subscription payment amount mismatch.'
            );
        }

        $lines = $stripe->invoices->allLines(
            $invoiceId,
            ['limit' => 10]
        );

        if (
            $lines->has_more
            || count($lines->data) !== 1
        ) {
            throw new RuntimeException(
                'Unexpected invoice lines.'
            );
        }

        $line = $lines->data[0];

        $linePriceId =
            $line->pricing?->price_details?->price
            ?? $line->price?->id
            ?? null;

        if (
            $linePriceId !== $priceId
            || $line->amount !== $expectedAmount
            || $line->quantity !== 1
        ) {
            throw new RuntimeException(
                'Invoice line pricing mismatch.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | IVISION Stripe Payment Verification
        |--------------------------------------------------------------------------
        */

        $invoicePayments = $stripe->invoicePayments->all([
            'invoice' => $invoiceId,
            'limit' => 100,
        ]);

        if ($invoicePayments->has_more) {
            throw new RuntimeException(
                'Invoice payment reconciliation required.'
            );
        }

        $paidPayments = array_values(array_filter(
            $invoicePayments->data,
            fn ($payment) => $payment->status === 'paid'
        ));

        if (count($paidPayments) !== 1) {
            throw new RuntimeException(
                'Expected one successful invoice payment.'
            );
        }

        $invoicePayment = $paidPayments[0];

        if (
            $invoicePayment->invoice !== $invoiceId
            || !SubscriptionLifecycleService::acceptsPaymentMode($invoicePayment->livemode)
            || $invoicePayment->currency !== 'gbp'
            || $invoicePayment->amount_paid !== $expectedAmount
            || ($invoicePayment->payment->type ?? null)
                !== 'payment_intent'
        ) {
            throw new RuntimeException(
                'Invoice payment verification failed.'
            );
        }

        $paymentIntentId =
            $invoicePayment->payment->payment_intent ?? null;

        if (
            !is_string($paymentIntentId)
            || !str_starts_with($paymentIntentId, 'pi_')
        ) {
            throw new RuntimeException(
                'PaymentIntent reference is missing.'
            );
        }

        $intent = $stripe->paymentIntents->retrieve(
            $paymentIntentId,
            ['expand' => ['latest_charge']]
        );

        if (
            !SubscriptionLifecycleService::acceptsPaymentMode($intent->livemode)
            || $intent->status !== 'succeeded'
            || $intent->currency !== 'gbp'
            || $intent->amount_received !== $expectedAmount
            || $intent->customer !== $remote->customer
        ) {
            throw new RuntimeException(
                'Stripe PaymentIntent verification failed.'
            );
        }

        $charge = $intent->latest_charge;

        if (
            !$charge
            || !is_object($charge)
            || !SubscriptionLifecycleService::acceptsPaymentMode($charge->livemode)
            || !$charge->paid
            || !$charge->captured
            || $charge->status !== 'succeeded'
            || $charge->currency !== 'gbp'
            || $charge->amount !== $expectedAmount
            || $charge->amount_captured !== $expectedAmount
            || $charge->payment_intent !== $intent->id
            || $charge->customer !== $remote->customer
            || $charge->refunded
            || $charge->amount_refunded !== 0
            || $charge->disputed
            || ($charge->payment_method_details->type ?? null)
                !== 'card'
        ) {
            throw new RuntimeException(
                'Successful card charge could not be verified.'
            );
        }

        $start = $line->period->start ?? null;
        $end = $line->period->end ?? null;
        $paidAt = $invoice->status_transitions->paid_at
            ?? null;

        if (!$start || !$end || !$paidAt || $end <= $start) {
            throw new RuntimeException(
                'Invalid subscription billing period.'
            );
        }

        DB::transaction(function () use (
            $subscription,
            $remote,
            $invoice,
            $expectedAmount,
            $start,
            $end,
            $paidAt
        ) {

            $locked = StoreSubscription::query()
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            if (
                $locked->stripe_subscription_id
                && $locked->stripe_subscription_id !==
                    $remote->id
            ) {
                throw new RuntimeException(
                    'Conflicting Stripe subscription.'
                );
            }

            if (
                $locked->stripe_customer_id
                && $locked->stripe_customer_id !==
                    $remote->customer
            ) {
                throw new RuntimeException(
                    'Conflicting Stripe customer.'
                );
            }

            $payment = $this->payments
                ->recordSuccessfulPayment([
                    'store_id' => $locked->store_id,

                    'store_subscription_id' =>
                        $locked->id,

                    'provider_payment_id' =>
                        $invoice->id,

                    'amount_minor' => $expectedAmount,

                    'currency' => 'gbp',

                    'livemode' => $invoice->livemode,

                    'paid_at' =>
                        Carbon::createFromTimestamp(
                            $paidAt
                        ),
                ]);

            if (
                $payment->status !== 'succeeded'
                || $remote->status !== 'active'
                || !in_array(
                    $locked->status,
                    ['pending', 'active', 'past_due'],
                    true
                )
            ) {
                return;
            }

            if (
                $locked->current_period_end
                && $locked->current_period_end->timestamp
                    > $end
            ) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | IVISION Subscription Activation Protection
            |--------------------------------------------------------------------------
            */

            $firstActivation =
                !$locked->stripe_subscription_id
                && $locked->status === 'pending';

            $locked->update([
                'stripe_customer_id' =>
                    $remote->customer,

                'stripe_subscription_id' =>
                    $remote->id,

                'status' => 'active',

                'current_period_start' =>
                    Carbon::createFromTimestamp($start),

                'current_period_end' =>
                    Carbon::createFromTimestamp($end),

                'cancel_at_period_end' =>
                    (bool) $remote->cancel_at_period_end,

                'pricing_agreed_at' =>
                    $locked->pricing_agreed_at
                    ?? Carbon::createFromTimestamp(
                        $paidAt
                    ),
            ]);

            if ($firstActivation) {
                DB::afterCommit(function () use ($locked) {
                    $this->notifications
                        ->subscriptionActivated(
                            $locked->store
                        );
                });
            }
        });
    }

    /**
     * Synchronise subscription status using current Stripe data.
     */
    private function synchroniseSubscription(
        string $stripeSubscriptionId
    ): void {

        $stripe = $this->stripeClient();

        $remote = $stripe->subscriptions->retrieve(
            $stripeSubscriptionId
        );

        if (
            !SubscriptionLifecycleService::acceptsPaymentMode($remote->livemode)
            || ($remote->metadata->platform ?? null)
                !== 'ivision'
            || ($remote->metadata->purpose ?? null)
                !== 'business_subscription'
        ) {
            return;
        }

        DB::transaction(function () use ($remote) {

            $subscription = StoreSubscription::query()
                ->where(
                    'stripe_subscription_id',
                    $remote->id
                )
                ->lockForUpdate()
                ->first();

            if (!$subscription) {
                return;
            }

            if (
                $subscription->stripe_customer_id
                    !== $remote->customer
                || ($remote->metadata->store_id ?? null)
                    !== (string) $subscription->store_id
                || ($remote->metadata->store_subscription_id ?? null)
                    !== (string) $subscription->id
            ) {
                throw new RuntimeException(
                    'Subscription ownership mismatch.'
                );
            }

            $subscription->cancel_at_period_end =
                (bool) $remote->cancel_at_period_end;

            switch ($remote->status) {

                case 'canceled':
                case 'incomplete_expired':

                    $subscription->status = 'cancelled';

                    $subscription->cancelled_at =
                        $remote->ended_at
                            ? Carbon::createFromTimestamp(
                                $remote->ended_at
                            )
                            : now();

                    break;

                case 'unpaid':
                case 'paused':

                    $subscription->status = 'past_due';

                    break;

                case 'past_due':

                    if (
                        !$subscription->current_period_end
                        || !$subscription->current_period_end
                            ->isFuture()
                    ) {
                        $subscription->status = 'past_due';
                    }

                    break;

                case 'active':

                    // Do not grant access based on status alone.
                    // Only verified invoice settlement can activate
                    // or extend a paid subscription.

                    break;
            }

            $subscription->save();
        });
    }

    /**
     * Release a verified expired Checkout session.
     */
    private function releaseExpiredCheckout(
        string $sessionId
    ): void {

        $session = $this->stripeClient()
            ->checkout->sessions->retrieve($sessionId);

        if (
            !SubscriptionLifecycleService::acceptsPaymentMode($session->livemode)
            || $session->mode !== 'subscription'
            || ($session->metadata->platform ?? null)
                !== 'ivision'
            || ($session->metadata->purpose ?? null)
                !== 'business_subscription'
            || $session->status !== 'expired'
            || $session->payment_status !== 'unpaid'
            || !empty($session->subscription)
        ) {
            return;
        }

        DB::transaction(function () use ($session) {

            $subscription = StoreSubscription::query()
                ->where(
                    'stripe_checkout_session_id',
                    $session->id
                )
                ->lockForUpdate()
                ->first();

            if (!$subscription) {
                return;
            }

            if (
                $subscription->status !== 'pending'
                || $subscription->stripe_subscription_id
                || $session->client_reference_id
                    !== (string) $subscription->id
                || ($session->metadata->store_id ?? null)
                    !== (string) $subscription->store_id
            ) {
                return;
            }

            $subscription->update([
                'stripe_checkout_session_id' => null,
                'checkout_attempt_key' => null,
                'checkout_attempted_at' => null,
                'checkout_expires_at' => null,
            ]);
        });
    }

    private function stripeClient(): StripeClient
    {
        $secret = (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey();

        if (!SubscriptionLifecycleService::paymentModeConfigured()) {
            throw new RuntimeException(
                'Valid Stripe payment configuration required.'
            );
        }

        return new StripeClient($secret);
    }

}
