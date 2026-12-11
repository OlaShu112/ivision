<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainPayment;
use DomainException;

class DomainFulfilmentEligibilityService
{
    public function assertEligible(
        DomainOrder $order,
        DomainPayment $payment
    ): void {
        if (
            $order->environment !== 'production' ||
            $order->currency !== 'GBP' ||
            !$order->paid_at ||
            !$order->confirmed_at ||
            !in_array(
                $order->status,
                ['paid', 'processing'],
                true
            )
        ) {
            throw new DomainException(
                'Order is not eligible for fulfilment.'
            );
        }

        if (
            (int) $payment->domain_order_id !== (int) $order->id ||
            $payment->stripe_environment !== 'live' ||
            $payment->currency !== 'GBP' ||
            $payment->amount_minor !== $order->total_minor ||
            $payment->status !== 'paid' ||
            !$payment->settled_at ||
            !$payment->stripe_checkout_session_id ||
            !$payment->stripe_payment_intent_id ||
            !$payment->stripe_charge_id ||
            $payment->refunded_minor !== 0 ||
            $payment->reconciliation_status !== 'reconciled'
        ) {
            throw new DomainException(
                'Payment is not eligible for fulfilment.'
            );
        }

        $snapshot = $payment->settlement_snapshot;

        if (
            !is_array($snapshot) ||
            ($snapshot['state'] ?? null) !== 'paid' ||
            ($snapshot['disputed'] ?? null) !== false ||
            ($snapshot['refunded_minor'] ?? null) !== 0 ||
            ($snapshot['charge_id'] ?? null) !==
                $payment->stripe_charge_id ||
            ($snapshot['stripe_payment_intent_id'] ?? null) !==
                $payment->stripe_payment_intent_id
        ) {
            throw new DomainException(
                'Verified payment evidence is unavailable.'
            );
        }
    }
}
