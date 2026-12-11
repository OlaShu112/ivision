<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use App\Services\Domains\Payments\DomainStripeSettlementConnection;
use Illuminate\Support\Facades\DB;
use DomainException;

class DomainRefundRecoveryService
{
    public function __construct(
        private readonly DomainStripeSettlementConnection $connection,
        private readonly DomainRefundService $refunds,
        private readonly DomainOrderLifecycleService $lifecycle
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Recover interrupted Stripe refunds
    |--------------------------------------------------------------------------
    */

    public function recover(int $refundId): array
    {
        $refund = DomainRefund::query()
            ->findOrFail($refundId);

        if ($refund->status === 'succeeded') {
            return [
                'status' => 'already_succeeded',
                'refund_id' => $refund->id,
            ];
        }

        if (
            $refund->status !== 'requires_review' ||
            !$refund->submitted_at
        ) {
            throw new DomainException(
                'Refund is not eligible for recovery.'
            );
        }

        $payment = DomainPayment::query()
            ->findOrFail($refund->domain_payment_id);

        $item = DomainOrderItem::query()
            ->findOrFail($refund->domain_order_item_id);

        $order = DomainOrder::query()
            ->findOrFail($payment->domain_order_id);

        $this->assertIdentity(
            $refund,
            $payment,
            $item,
            $order
        );

        /*
        |--------------------------------------------------------------------------
        | Reconcile an already identified Stripe refund
        |--------------------------------------------------------------------------
        */

        if ($refund->stripe_refund_id) {

            $this->refunds->reconcile($refund->id);

            $this->lifecycle->refresh($order->id);

            return [
                'status' => $refund->fresh()->status,
                'refund_id' => $refund->id,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Locate the original Stripe refund
        |--------------------------------------------------------------------------
        |
        | This is a read-only Stripe operation.
        | Never create another refund during recovery.
        |
        */

        $client = $this->connection->client();

        $matches = [];

        $inspected = 0;

        $collection = $client->refunds->all([
            'charge' => $payment->stripe_charge_id,
            'limit' => 100,
        ]);

        foreach ($collection->autoPagingIterator() as $result) {

            $inspected++;

            if ($inspected > 1000) {
                throw new DomainException(
                    'Refund search requires manual investigation.'
                );
            }

            if (
                ($result->metadata->domain_refund_reference ?? null)
                    !== $refund->reference
            ) {
                continue;
            }

            if (!$this->matchesRefund(
                $result,
                $refund,
                $payment
            )) {
                throw new DomainException(
                    'Conflicting Stripe refund evidence.'
                );
            }

            $matches[] = $result;
        }

        if (count($matches) === 0) {
            return [
                'status' => 'manual_review_required',
                'refund_id' => $refund->id,
                'reason' => 'original_refund_not_found',
                'new_refund_submitted' => false,
            ];
        }

        if (count($matches) !== 1) {
            throw new DomainException(
                'Multiple matching Stripe refunds detected.'
            );
        }

        $providerRefund = $matches[0];

        /*
        |--------------------------------------------------------------------------
        | Restore the missing Stripe refund reference
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $order,
            $payment,
            $item,
            $refund,
            $providerRefund
        ) {

            $lockedOrder = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $lockedPayment = DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $lockedItem = DomainOrderItem::query()
                ->lockForUpdate()
                ->findOrFail($item->id);

            $lockedRefund = DomainRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            $this->assertIdentity(
                $lockedRefund,
                $lockedPayment,
                $lockedItem,
                $lockedOrder
            );

            if (
                $lockedRefund->status !== 'requires_review' ||
                !$lockedRefund->submitted_at ||
                !$this->matchesRefund(
                    $providerRefund,
                    $lockedRefund,
                    $lockedPayment
                )
            ) {
                throw new DomainException(
                    'Refund recovery conditions have changed.'
                );
            }

            if (
                $lockedRefund->stripe_refund_id &&
                $lockedRefund->stripe_refund_id !==
                    $providerRefund->id
            ) {
                throw new DomainException(
                    'Existing Stripe refund reference conflicts.'
                );
            }

            $conflict = DomainRefund::query()
                ->where(
                    'stripe_refund_id',
                    $providerRefund->id
                )
                ->where('id', '!=', $lockedRefund->id)
                ->exists();

            if ($conflict) {
                throw new DomainException(
                    'Stripe refund belongs to another local record.'
                );
            }

            $lockedRefund->forceFill([
                'stripe_refund_id' => $providerRefund->id,
                'failure_code' =>
                    'provider_refund_recovered',
            ])->save();
        });

        /*
        |--------------------------------------------------------------------------
        | Reconcile through the existing refund service
        |--------------------------------------------------------------------------
        */

        $this->refunds->reconcile($refund->id);

        $this->lifecycle->refresh($order->id);

        return [
            'status' => $refund->fresh()->status,
            'refund_id' => $refund->id,
            'stripe_refund_id' => $providerRefund->id,
            'new_refund_submitted' => false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Verify provider refund identity
    |--------------------------------------------------------------------------
    */

    public function matchesRefund(
        object $result,
        DomainRefund $refund,
        DomainPayment $payment
    ): bool {

        return
            is_string($result->id ?? null) &&

            preg_match(
                '/^re_[A-Za-z0-9]+$/D',
                $result->id
            ) === 1 &&

            ($result->charge ?? null) ===
                $payment->stripe_charge_id &&

            ($result->amount ?? null) ===
                $refund->amount_minor &&

            ($result->currency ?? null) === 'gbp' &&

            ($result->metadata->purchase_type ?? null)
                === 'domain' &&

            ($result->metadata->domain_refund_reference ?? null)
                === $refund->reference &&

            ($result->metadata->domain_payment_reference ?? null)
                === $payment->reference;
    }

    /*
    |--------------------------------------------------------------------------
    | Verify local refund and payment associations
    |--------------------------------------------------------------------------
    */

    private function assertIdentity(
        DomainRefund $refund,
        DomainPayment $payment,
        DomainOrderItem $item,
        DomainOrder $order
    ): void {

        if (
            (int) $refund->domain_payment_id !==
                (int) $payment->id ||
            (int) $refund->domain_order_item_id !==
                (int) $item->id ||
            (int) $payment->domain_order_id !==
                (int) $order->id ||
            (int) $item->domain_order_id !==
                (int) $order->id ||
            $order->environment !== 'production' ||
            $order->currency !== 'GBP' ||
            !$order->paid_at ||
            !$payment->settled_at ||
            $payment->stripe_environment !== 'live' ||
            $refund->stripe_environment !== 'live' ||
            $payment->stripe_account_id !==
                $refund->stripe_account_id ||
            $refund->stripe_account_id !==
                $this->connection->accountId() ||
            $payment->currency !== 'GBP' ||
            $refund->currency !== 'GBP' ||
            !$payment->stripe_charge_id ||
            $payment->amount_minor !==
                $order->total_minor ||
            $refund->amount_minor <= 0 ||
            $refund->amount_minor !==
                $item->total_minor ||
            $refund->amount_minor >
                $payment->amount_minor ||
            $item->domain_id ||
            $item->registered_at ||
            $item->status !== 'registration_failed'
        ) {
            throw new DomainException(
                'Refund recovery identity verification failed.'
            );
        }

        $attempt = DomainRegistrationAttempt::query()
            ->where('domain_order_item_id', $item->id)
            ->firstOrFail();

        if (
            $attempt->status !== 'failed' ||
            !$attempt->resolved_at ||
            $attempt->submitted_at ||
            $attempt->registrar_domain_id ||
            $attempt->failure_code !==
                'domain_unavailable_before_submission'
        ) {
            throw new DomainException(
                'Registration failure evidence is inconsistent.'
            );
        }
    }
}
