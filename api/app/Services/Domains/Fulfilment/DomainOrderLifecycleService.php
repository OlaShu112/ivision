<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use Illuminate\Support\Facades\DB;

class DomainOrderLifecycleService
{
    /*
    |--------------------------------------------------------------------------
    | Recalculate domain order lifecycle
    |--------------------------------------------------------------------------
    */

    public function refresh(int $orderId): DomainOrder
    {
        return DB::transaction(function () use ($orderId) {

            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            /*
             * Never override unpaid, cancelled or disputed orders.
             */

            if (
                !$order->paid_at ||
                in_array($order->status, [
                    'pending_payment',
                    'payment_review',
                    'cancelled',
                    'expired',
                ], true)
            ) {
                return $order;
            }

            $payment = DomainPayment::query()
                ->where('domain_order_id', $order->id)
                ->lockForUpdate()
                ->sole();

            /*
             * Stripe test payments must never enter
             * production domain fulfilment.
             */

            if ($payment->stripe_environment === 'test') {
                return $order;
            }

            $items = DomainOrderItem::query()
                ->where('domain_order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $refunds = DomainRefund::query()
                ->where('domain_payment_id', $payment->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $attempts = DomainRegistrationAttempt::query()
                ->whereIn(
                    'domain_order_item_id',
                    $items->pluck('id')
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
            |--------------------------------------------------------------------------
            | Validate financial integrity
            |--------------------------------------------------------------------------
            */

            if (
                $items->isEmpty() ||
                $order->environment !== 'production' ||
                $order->currency !== 'GBP' ||
                $payment->currency !== $order->currency ||
                $payment->stripe_environment !== 'live' ||
                !$payment->settled_at ||
                !in_array($payment->status, [
                    'paid',
                    'refunded',
                ], true) ||
                $payment->amount_minor !==
                    $order->total_minor ||
                (int) $items->sum('total_minor') !==
                    $order->total_minor ||
                $payment->refunded_minor < 0 ||
                $payment->refunded_minor >
                    $payment->amount_minor ||
                $payment->reconciliation_status ===
                    'requires_review'
            ) {
                return $this->transition(
                    $order,
                    'payment_review'
                );
            }

            $snapshot = $payment->settlement_snapshot;

            if (
                !is_array($snapshot) ||
                ($snapshot['state'] ?? null) !== 'paid' ||
                ($snapshot['disputed'] ?? null) !== false ||
                ($snapshot['charge_id'] ?? null) !==
                    $payment->stripe_charge_id
            ) {
                return $this->transition(
                    $order,
                    'payment_review'
                );
            }

            $succeededRefunds = $refunds
                ->where('status', 'succeeded');

            $refundedAmount = (int) $succeededRefunds
                ->sum('amount_minor');

            if (
                $refundedAmount !==
                    $payment->refunded_minor
            ) {
                return $this->transition(
                    $order,
                    'payment_review'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Registration review takes priority
            |--------------------------------------------------------------------------
            */

            if (
                $items->contains(
                    'status',
                    'registration_review'
                ) ||
                $attempts->contains(
                    'status',
                    'requires_review'
                )
            ) {
                return $this->transition(
                    $order,
                    'registration_review'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Refund review
            |--------------------------------------------------------------------------
            */

            if (
                $refunds->contains(
                    fn ($refund) => in_array(
                        $refund->status,
                        ['failed', 'requires_review'],
                        true
                    )
                )
            ) {
                return $this->transition(
                    $order,
                    'refund_review'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Validate individual fulfilment evidence
            |--------------------------------------------------------------------------
            */

            foreach ($items as $item) {

                if ($item->status === 'registered') {

                    $attempt = $attempts->firstWhere(
                        'domain_order_item_id',
                        $item->id
                    );

                    if (
                        !$item->domain_id ||
                        !$item->registered_at ||
                        !$attempt ||
                        $attempt->status !== 'registered' ||
                        !$attempt->registrar_domain_id ||
                        !$attempt->resolved_at
                    ) {
                        return $this->transition(
                            $order,
                            'registration_review'
                        );
                    }
                }

                if ($item->status === 'refunded') {

                    $refund = $succeededRefunds->firstWhere(
                        'domain_order_item_id',
                        $item->id
                    );

                    if (
                        !$refund ||
                        !$refund->stripe_refund_id ||
                        !$refund->succeeded_at ||
                        $refund->amount_minor !==
                            $item->total_minor ||
                        $refund->stripe_account_id !==
                            $payment->stripe_account_id ||
                        $refund->stripe_environment !==
                            $payment->stripe_environment ||
                        $refund->currency !==
                            $payment->currency ||
                        $item->domain_id ||
                        $item->registered_at
                    ) {
                        return $this->transition(
                            $order,
                            'refund_review'
                        );
                    }
                }
            }

            /*
             * Every successful refund must belong to a refunded item.
             */

            foreach ($succeededRefunds as $refund) {

                $item = $items->firstWhere(
                    'id',
                    $refund->domain_order_item_id
                );

                if (
                    !$item ||
                    $item->status !== 'refunded'
                ) {
                    return $this->transition(
                        $order,
                        'refund_review'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Calculate final order status
            |--------------------------------------------------------------------------
            */

            $total = $items->count();

            $registered = $items
                ->where('status', 'registered')
                ->count();

            $refunded = $items
                ->where('status', 'refunded')
                ->count();

            $openRefunds = $refunds->contains(
                fn ($refund) => in_array(
                    $refund->status,
                    ['pending', 'submitting', 'processing'],
                    true
                )
            );

            $outstandingRegistration =
                $items->contains('status', 'paid') ||
                $items->contains('status', 'registering');

            if ($outstandingRegistration) {

                $submittedRefund = $refunds->contains(
                    fn ($refund) =>
                        $refund->submitted_at !== null ||
                        $refund->stripe_refund_id !== null ||
                        in_array(
                            $refund->status,
                            ['submitting', 'processing', 'succeeded'],
                            true
                        )
                );

                if ($submittedRefund) {
                    return $this->transition(
                        $order,
                        'refund_review'
                    );
                }

                return $this->transition(
                    $order,
                    'processing'
                );
            }

            if ($openRefunds) {
                return $this->transition(
                    $order,
                    'refund_pending'
                );
            }

            if (
                $registered === $total &&
                $refundedAmount === 0
            ) {
                return $this->transition(
                    $order,
                    'completed'
                );
            }

            if (
                $refunded === $total &&
                $refundedAmount === $payment->amount_minor
            ) {
                return $this->transition(
                    $order,
                    'refunded'
                );
            }

            if (
                $registered > 0 &&
                $refunded > 0 &&
                $registered + $refunded === $total
            ) {
                return $this->transition(
                    $order,
                    'partially_completed'
                );
            }

            if (
                $items->contains('status', 'paid') ||
                $items->contains('status', 'registering')
            ) {
                return $this->transition(
                    $order,
                    'processing'
                );
            }

            if (
                $items->contains(
                    'status',
                    'registration_failed'
                )
            ) {
                return $this->transition(
                    $order,
                    'refund_pending'
                );
            }

            /*
             * Unknown or inconsistent states must not be completed.
             */

            return $this->transition(
                $order,
                'registration_review'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Apply lifecycle transition
    |--------------------------------------------------------------------------
    */

    private function transition(
        DomainOrder $order,
        string $status
    ): DomainOrder {

        $terminal = in_array($status, [
            'completed',
            'partially_completed',
            'refunded',
        ], true);

        $order->forceFill([
            'status' => $status,
            'completed_at' => $terminal
                ? ($order->completed_at ?? now())
                : null,
        ]);

        if ($order->isDirty()) {
            $order->save();
        }

        return $order;
    }
}
