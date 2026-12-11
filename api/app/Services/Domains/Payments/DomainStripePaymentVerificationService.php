<?php

namespace App\Services\Domains\Payments;

use App\Models\DomainPayment;
use DomainException;

class DomainStripePaymentVerificationService
{
    public function __construct(
        private DomainStripeSettlementConnection $connection
    ) {
    }

    public function verify(
        DomainPayment $payment,
        string $sessionId
    ): array {
        $order = $payment->order;

        if (
            !$order ||
            $payment->stripe_environment !== $this->connection->environment() ||
            $payment->stripe_account_id !==
                $this->connection->accountId() ||
            $payment->currency !== 'GBP' ||
            $order->currency !== 'GBP' ||
            $order->environment !== 'production' ||
            $payment->amount_minor !== $order->total_minor
        ) {
            throw new DomainException(
                'Payment identity verification failed.'
            );
        }

        if (
            $payment->stripe_checkout_session_id &&
            $payment->stripe_checkout_session_id !== $sessionId
        ) {
            throw new DomainException(
                'Checkout session identity mismatch.'
            );
        }

        $client = $this->connection->client();

        $session = $client->checkout->sessions->retrieve(
            $sessionId,
            [
                'expand' => [
                    'payment_intent.latest_charge.balance_transaction',
                ],
            ]
        );

        if (
            $session->livemode !== $this->connection->livemode() ||
            $session->mode !== 'payment' ||
            $session->currency !== 'gbp' ||
            $session->amount_total !== $payment->amount_minor ||
            $session->client_reference_id !== $order->reference ||
            ($session->metadata->purchase_type ?? null) !== 'domain' ||
            ($session->metadata->domain_order_reference ?? null)
                !== $order->reference ||
            ($session->metadata->domain_payment_reference ?? null)
                !== $payment->reference
        ) {
            throw new DomainException(
                'Stripe checkout verification failed.'
            );
        }

        if (
            $session->status === 'expired' &&
            $session->payment_status === 'unpaid' &&
            (
                !$session->payment_intent ||
                (
                    is_object($session->payment_intent) &&
                    $session->payment_intent->status === 'canceled'
                )
            )
        ) {
            return [
                'state' => 'expired',
                'session_id' => $session->id,
            ];
        }

        if (
            $session->status !== 'complete' ||
            $session->payment_status !== 'paid'
        ) {
            return [
                'state' => 'pending',
                'session_id' => $session->id,
            ];
        }

        $intent = $session->payment_intent;

        if (
            !is_object($intent) ||
            $intent->livemode !== $this->connection->livemode() ||
            $intent->status !== 'succeeded' ||
            $intent->currency !== 'gbp' ||
            $intent->amount !== $payment->amount_minor ||
            $intent->amount_received !== $payment->amount_minor ||
            ($intent->metadata->domain_payment_reference ?? null)
                !== $payment->reference ||
            ($intent->metadata->domain_order_reference ?? null)
                !== $order->reference
        ) {
            throw new DomainException(
                'Payment Intent verification failed.'
            );
        }

        $charge = $intent->latest_charge;

        if (
            !is_object($charge) ||
            $charge->livemode !== $this->connection->livemode() ||
            $charge->paid !== true ||
            $charge->captured !== true ||
            $charge->status !== 'succeeded' ||
            $charge->currency !== 'gbp' ||
            $charge->amount !== $payment->amount_minor ||
            $charge->amount_captured !== $payment->amount_minor ||
            $charge->payment_intent !== $intent->id
        ) {
            throw new DomainException(
                'Stripe charge verification failed.'
            );
        }

        $balance = $charge->balance_transaction;

        $fee = null;
        $net = null;
        $balanceId = null;

        if (is_object($balance)) {
            if (
                $balance->currency !== 'gbp' ||
                $balance->amount !== $payment->amount_minor ||
                $balance->fee < 0 ||
                $balance->net !==
                    $balance->amount - $balance->fee
            ) {
                throw new DomainException(
                    'Stripe balance transaction requires reconciliation.'
                );
            }

            $fee = $balance->fee;
            $net = $balance->net;
            $balanceId = $balance->id;
        }

        return [
            'state' => 'paid',

            'session_id' => $session->id,

            'stripe_payment_intent_id' => $intent->id,

            'charge_id' => $charge->id,

            'balance_transaction_id' => $balanceId,

            'currency' => 'GBP',

            'amount_minor' => $charge->amount,

            'fee_minor' => $fee,

            'net_minor' => $net,

            'refunded_minor' => $charge->amount_refunded,

            'disputed' => (bool) $charge->disputed,

            'charge_created_at' => $charge->created,

            'verified_at' => now()->toIso8601String(),
        ];
    }
}
