<?php

namespace App\Services\Domains\Payments;

use App\Models\DomainOrder;
use App\Models\DomainPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use DomainException;

class DomainStripeCheckoutService
{
    public function __construct(
        private DomainPaymentReadinessService $readiness,
        private DomainOrderPaymentValidationService $validation
    ) {
    }

    public function create(
        User $user,
        string $reference
    ): array {
        $this->readiness->assertReady();

        $order = DomainOrder::query()
            ->where('user_id', $user->id)
            ->where('reference', $reference)
            ->where('environment', 'production')
            ->firstOrFail();

        if (
            $order->status !== 'pending_payment' ||
            $order->paid_at
        ) {
            throw new DomainException(
                'This order cannot accept another payment.'
            );
        }

        $existing = DomainPayment::query()
            ->where('domain_order_id', $order->id)
            ->first();

        if (!$existing) {
            $this->validation->validate($order);
        }

        $client = $this->readiness->client();

        $payment = DB::transaction(function () use ($order) {
            $locked = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (
                $locked->status !== 'pending_payment' ||
                $locked->paid_at
            ) {
                throw new DomainException(
                    'The order is no longer payable.'
                );
            }

            $existing = DomainPayment::query()
                ->where('domain_order_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            if (
                !$locked->quote_expires_at ||
                $locked->quote_expires_at->lte(now())
            ) {
                throw new DomainException(
                    'The confirmed order has expired.'
                );
            }

            $frontend = rtrim(
                (string) config('stripe.frontend_url'),
                '/'
            );

            if (
                !filter_var($frontend, FILTER_VALIDATE_URL) ||
                !str_starts_with($frontend, 'https://')
            ) {
                throw new DomainException(
                    'A secure checkout return URL is required.'
                );
            }

            $reference = (string) Str::uuid();

            $expiresAt = now()->addMinutes(31);

            $metadata = [
                'purchase_type' => 'domain',
                'domain_order_reference' => $locked->reference,
                'domain_payment_reference' => $reference,
            ];

            $lineItems = $locked->items()
                ->orderBy('id')
                ->get()
                ->map(fn ($item) => [
                    'quantity' => 1,

                    'price_data' => [
                        'currency' => 'gbp',

                        'unit_amount' =>
                            $item->total_minor,

                        'product_data' => [
                            'name' =>
                                $item->domain_name
                                . ' — '
                                . $item->registration_years
                                . ' year registration',
                        ],
                    ],
                ])->values()->all();

            $params = [
                'mode' => 'payment',

                'payment_method_types' => ['card'],

                'line_items' => $lineItems,

                'automatic_tax' => [
                    'enabled' => false,
                ],

                'allow_promotion_codes' => false,

                'client_reference_id' =>
                    $locked->reference,

                'customer_email' =>
                    $locked->billing_snapshot['email'],

                'billing_address_collection' =>
                    'required',

                'metadata' => $metadata,

                'payment_intent_data' => [
                    'metadata' => $metadata,
                ],

                'expires_at' =>
                    $expiresAt->timestamp,

                'success_url' =>
                    $frontend
                    . '/domains/search?payment=returned'
                    . '&order=' . $locked->reference,

                'cancel_url' =>
                    $frontend
                    . '/domains/search?payment=cancelled'
                    . '&order=' . $locked->reference,
            ];

            $payment = new DomainPayment();

            $payment->forceFill([
                'reference' => $reference,

                'domain_order_id' => $locked->id,

                'stripe_environment' => app(\App\Services\Domains\Payments\DomainPaymentModeService::class)->environment(),

                'stripe_account_id' => config(
                    'domain-payments.stripe_account_id'
                ),

                'currency' => 'GBP',

                'amount_minor' =>
                    $locked->total_minor,

                'idempotency_key' =>
                    'ivision-domain-' . $reference,

                'checkout_request' => $params,

                'checkout_expires_at' => $expiresAt,

                'status' => 'creating',
            ])->save();

            return $payment;
        }, 3);

        if (
            $payment->stripe_environment !== app(\App\Services\Domains\Payments\DomainPaymentModeService::class)->environment() ||
            $payment->stripe_account_id !== config(
                'domain-payments.stripe_account_id'
            ) ||
            $payment->amount_minor !== $order->total_minor
        ) {
            throw new DomainException(
                'Payment account or amount mismatch.'
            );
        }

        if (!in_array(
            $payment->status,
            ['creating', 'pending'],
            true
        )) {
            throw new DomainException(
                'This payment is no longer available.'
            );
        }

        try {
            if ($payment->stripe_checkout_session_id) {
                $session = $client->checkout->sessions->retrieve(
                    $payment->stripe_checkout_session_id
                );
            } else {
                if (
                    !$payment->checkout_expires_at ||
                    $payment->checkout_expires_at->lte(now())
                ) {
                    throw new DomainException(
                        'Payment recovery is required.'
                    );
                }

                $session = $client->checkout->sessions->create(
                    $payment->checkout_request,
                    [
                        'idempotency_key' =>
                            $payment->idempotency_key,
                    ]
                );
            }
        } catch (ApiErrorException $exception) {
            // Preserve the payment attempt and its idempotency key.
            // A network error does not prove that Stripe failed.
            throw new DomainException(
                'Payment session could not be confirmed. Retry the same order.'
            );
        }

        if (
            $session->livemode !== app(\App\Services\Domains\Payments\DomainPaymentModeService::class)->livemode() ||
            $session->currency !== 'gbp' ||
            $session->amount_total !== $payment->amount_minor ||
            $session->client_reference_id !== $order->reference ||
            ($session->metadata->domain_payment_reference ?? null)
                !== $payment->reference
        ) {
            throw new DomainException(
                'Stripe payment session verification failed.'
            );
        }

        DB::transaction(function () use ($payment, $session) {
            $locked = DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (
                $locked->stripe_checkout_session_id &&
                $locked->stripe_checkout_session_id !== $session->id
            ) {
                throw new DomainException(
                    'Payment session conflict.'
                );
            }

            $locked->forceFill([
                'stripe_checkout_session_id' => $session->id,

                'checkout_created_at' =>
                    $locked->checkout_created_at ?? now(),
            ])->save();

            if ($locked->status === 'creating') {
                $locked->forceFill([
                    'status' => 'pending',
                ])->save();
            }
        }, 3);

        if (
            $session->status !== 'open' ||
            $session->payment_status !== 'unpaid' ||
            !$session->url
        ) {
            throw new DomainException(
                'This session is no longer open. Check your order status.'
            );
        }

        return [
            'order_reference' => $order->reference,
            'payment_reference' => $payment->reference,
            'checkout_url' => $session->url,
            'currency' => 'GBP',
            'amount_minor' => $payment->amount_minor,
            'expires_at' => $session->expires_at,
        ];
    }
}
