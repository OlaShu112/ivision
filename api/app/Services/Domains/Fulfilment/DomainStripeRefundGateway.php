<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainRefund;
use App\Services\Domains\Payments\DomainStripeSettlementConnection;
use DomainException;

class DomainStripeRefundGateway
{
    public function __construct(
        private DomainStripeSettlementConnection $connection
    ) {}

    public function submit(DomainRefund $refund): array
    {
        if (
            config('domain-fulfilment.automatic_refunds') !== true
        ) {
            throw new DomainException(
                'Automatic domain refunds are disabled.'
            );
        }

        $payment = $refund->payment;

        if (
            !$payment ||
            !$payment->settled_at ||
            $refund->stripe_environment !== 'live' ||
            $payment->stripe_environment !== 'live' ||
            $refund->stripe_account_id !==
                $this->connection->accountId() ||
            $payment->stripe_account_id !==
                $refund->stripe_account_id ||
            $refund->currency !== 'GBP' ||
            $payment->currency !== 'GBP' ||
            !$payment->stripe_charge_id ||
            $refund->amount_minor <= 0 ||
            $refund->amount_minor > $payment->amount_minor ||
            $refund->status !== 'submitting' ||
            $refund->stripe_refund_id
        ) {
            throw new DomainException(
                'Refund identity verification failed.'
            );
        }

        $client = $this->connection->client();

        $charge = $client->charges->retrieve(
            $payment->stripe_charge_id,
            []
        );

        if (
            $charge->livemode !== true ||
            $charge->paid !== true ||
            $charge->captured !== true ||
            $charge->disputed ||
            $charge->currency !== 'gbp' ||
            $charge->amount !== $payment->amount_minor ||
            $charge->payment_intent !==
                $payment->stripe_payment_intent_id ||
            $refund->amount_minor >
                $charge->amount - $charge->amount_refunded
        ) {
            throw new DomainException(
                'Stripe charge is not eligible for refund.'
            );
        }

        $result = $client->refunds->create(
            [
                'charge' => $payment->stripe_charge_id,
                'amount' => $refund->amount_minor,

                'metadata' => [
                    'purchase_type' => 'domain',
                    'domain_refund_reference' =>
                        $refund->reference,
                    'domain_payment_reference' =>
                        $payment->reference,
                ],
            ],
            [
                'idempotency_key' =>
                    $refund->idempotency_key,
            ]
        );

        return $this->verify($refund, $result);
    }

    public function retrieve(DomainRefund $refund): array
    {
        if (
            !$refund->stripe_refund_id ||
            $refund->stripe_environment !== 'live' ||
            $refund->stripe_account_id !==
                $this->connection->accountId()
        ) {
            throw new DomainException(
                'Refund reconciliation identity mismatch.'
            );
        }

        $result = $this->connection
            ->client()
            ->refunds
            ->retrieve($refund->stripe_refund_id, []);

        return $this->verify($refund, $result);
    }

    private function verify(
        DomainRefund $refund,
        object $result
    ): array {
        $payment = $refund->payment;

        if (
            !$payment ||
            $result->charge !== $payment->stripe_charge_id ||
            $result->amount !== $refund->amount_minor ||
            $result->currency !== 'gbp' ||
            ($result->metadata->domain_refund_reference ?? null)
                !== $refund->reference ||
            ($result->metadata->domain_payment_reference ?? null)
                !== $payment->reference ||
            (
                $refund->stripe_refund_id &&
                $refund->stripe_refund_id !== $result->id
            )
        ) {
            throw new DomainException(
                'Stripe refund verification failed.'
            );
        }

        return [
            'stripe_refund_id' => $result->id,

            'status' => match ($result->status) {
                'succeeded' => 'succeeded',
                'pending' => 'processing',
                'failed', 'canceled' => 'failed',
                default => 'requires_review',
            },
        ];
    }
}
