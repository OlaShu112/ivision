<?php

namespace App\Services\Domains\Payments;

use App\Models\DomainOrder;
use App\Models\DomainPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use DomainException;

class DomainPaymentSettlementService
{
    public function __construct(
        private DomainStripePaymentVerificationService $verification
    ) {
    }

    public function reconcile(
        DomainPayment $payment,
        string $sessionId
    ): array {
        $verified = $this->verification->verify(
            $payment,
            $sessionId
        );

        return DB::transaction(function () use (
            $payment,
            $verified
        ) {
            // Maintain order-before-payment locking order.

            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($payment->domain_order_id);

            $locked = DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (
                $locked->amount_minor !== $order->total_minor ||
                $locked->currency !== $order->currency ||
                $locked->stripe_account_id !==
                    $payment->stripe_account_id ||
                $locked->stripe_environment !== $payment->stripe_environment
            ) {
                throw new DomainException(
                    'Settlement identity changed.'
                );
            }

            if (
                $locked->stripe_checkout_session_id &&
                $locked->stripe_checkout_session_id !==
                    $verified['session_id']
            ) {
                throw new DomainException(
                    'Settlement session conflict.'
                );
            }

            if ($verified['state'] === 'pending') {
                if (
                    in_array(
                        $locked->status,
                        ['creating', 'pending'],
                        true
                    )
                ) {
                    $locked->forceFill([
                        'stripe_checkout_session_id' =>
                            $verified['session_id'],
                        'status' => 'pending',
                    ])->save();
                }

                return [
                    'state' => $locked->status,
                ];
            }

            if ($verified['state'] === 'expired') {
                if (
                    !$order->paid_at &&
                    !$locked->settled_at &&
                    in_array(
                        $locked->status,
                        ['creating', 'pending', 'expired'],
                        true
                    )
                ) {
                    $locked->forceFill([
                        'stripe_checkout_session_id' =>
                            $verified['session_id'],
                        'status' => 'expired',
                        'reconciliation_status' => 'reconciled',
                        'reconciled_at' => now(),
                    ])->save();
                }

                return [
                    'state' => $locked->status,
                ];
            }

            if (
                $verified['amount_minor'] !==
                    $locked->amount_minor ||
                $verified['currency'] !==
                    $locked->currency
            ) {
                throw new DomainException(
                    'Verified payment amount mismatch.'
                );
            }

            foreach ([
                'stripe_payment_intent_id',
                'stripe_charge_id',
            ] as $field) {
                $incoming = $field === 'stripe_charge_id'
                    ? $verified['charge_id']
                    : $verified['stripe_payment_intent_id'];

                if (
                    $locked->{$field} &&
                    $locked->{$field} !== $incoming
                ) {
                    throw new DomainException(
                        'Existing settlement identifier conflict.'
                    );
                }
            }

            $firstSettlement = !$locked->settled_at;

            $refunded = max(
                (int) $locked->refunded_minor,
                (int) $verified['refunded_minor']
            );

            // Compare provider refund totals with locally
            // verified successful domain refunds.

            $authorisedRefunds = (int) \App\Models\DomainRefund::query()
                ->where('domain_payment_id', $locked->id)
                ->where('stripe_account_id', $locked->stripe_account_id)
                ->where('stripe_environment', $locked->stripe_environment)
                ->where('currency', $locked->currency)
                ->where('status', 'succeeded')
                ->whereNotNull('stripe_refund_id')
                ->sum('amount_minor');

            $refundMismatch =
                (int) $verified['refunded_minor'] !== $authorisedRefunds ||
                $refunded !== $authorisedRefunds;

            $requiresReview =
                $refundMismatch ||
                $verified['disputed'] ||
                in_array(
                    $order->status,
                    ['cancelled', 'expired'],
                    true
                ) ||
                (
                    $order->status === 'refunded' &&
                    $authorisedRefunds !== $locked->amount_minor
                ) ||
                $locked->status === 'requires_review';

            $paidAt = Carbon::createFromTimestampUTC(
                $verified['charge_created_at']
            );

            $locked->forceFill([
                'stripe_checkout_session_id' =>
                    $verified['session_id'],

                'stripe_payment_intent_id' =>
                    $verified['stripe_payment_intent_id'],

                'stripe_charge_id' =>
                    $verified['charge_id'],

                'stripe_balance_transaction_id' =>
                    $verified['balance_transaction_id']
                    ?? $locked->stripe_balance_transaction_id,

                'fee_minor' =>
                    $verified['fee_minor']
                    ?? $locked->fee_minor,

                'net_minor' =>
                    $verified['net_minor']
                    ?? $locked->net_minor,

                'refunded_minor' => $refunded,

                'status' => $requiresReview
                    ? 'requires_review'
                    : 'paid',

                'settled_at' =>
                    $locked->settled_at ?? $paidAt,

                'reconciled_at' => now(),

                'reconciliation_status' => $requiresReview
                    ? 'requires_review'
                    : (
                        $verified['fee_minor'] === null
                            ? 'awaiting_fees'
                            : 'reconciled'
                    ),

                'reconciliation_error' => $requiresReview
                    ? 'refund_dispute_or_order_conflict'
                    : null,

                'settlement_snapshot' => $verified,
            ])->save();

            if ($requiresReview) {
                $order->forceFill([
                    'paid_at' => $order->paid_at ?? $paidAt,
                    'status' => 'payment_review',
                ])->save();

                return [
                    'state' => 'requires_review',
                    'order_reference' => $order->reference,
                ];
            }

            if (
                $firstSettlement &&
                $order->status === 'pending_payment'
            ) {
                $order->forceFill([
                    'paid_at' => $paidAt,
                    'status' => 'paid',
                ])->save();

                $order->items()
                    ->where('status', 'pending_payment')
                    ->update([
                        'status' => 'paid',
                        'updated_at' => now(),
                    ]);
            }

            return [
                'state' => 'paid',
                'order_reference' => $order->reference,
                'first_settlement' => $firstSettlement,
                'reconciliation_status' =>
                    $locked->reconciliation_status,
            ];
        }, 3);
    }
}
