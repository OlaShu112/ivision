<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use Illuminate\Support\Facades\DB;
use DomainException;
use Throwable;

class DomainRefundService
{
    public function __construct(
        private readonly DomainRefundPreparationService $preparation,
        private readonly DomainStripeRefundGateway $gateway
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Prepare an eligible refund
    |--------------------------------------------------------------------------
    */

    public function prepare(int $itemId): DomainRefund
    {
        return $this->preparation->prepare($itemId);
    }

    /*
    |--------------------------------------------------------------------------
    | Process a prepared refund
    |--------------------------------------------------------------------------
    */

    public function process(int $refundId): array
    {
        if (
            config('domain-fulfilment.automatic_refunds') !== true
        ) {
            throw new DomainException(
                'Automatic domain refunds are disabled.'
            );
        }

        $refund = DomainRefund::query()
            ->findOrFail($refundId);

        $payment = DomainPayment::query()
            ->findOrFail($refund->domain_payment_id);

        $claimed = DB::transaction(function () use (
            $refund,
            $payment
        ) {
            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($payment->domain_order_id);

            $lockedPayment = DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $item = DomainOrderItem::query()
                ->lockForUpdate()
                ->findOrFail($refund->domain_order_item_id);

            $lockedRefund = DomainRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            $attempt = DomainRegistrationAttempt::query()
                ->where('domain_order_item_id', $item->id)
                ->lockForUpdate()
                ->sole();

            if ($lockedRefund->status !== 'pending') {
                return null;
            }

            if (
                $order->environment !== 'production' ||
                $order->currency !== 'GBP' ||
                !$order->paid_at ||
                !in_array($order->status, [
                    'paid',
                    'processing',
                    'refund_pending',
                ], true) ||
                $lockedPayment->status !== 'paid' ||
                !$lockedPayment->settled_at ||
                $lockedPayment->stripe_environment !== 'live' ||
                $lockedPayment->currency !== 'GBP' ||
                !$lockedPayment->stripe_charge_id ||
                $lockedPayment->amount_minor !==
                    $order->total_minor ||
                (int) $item->domain_order_id !==
                    (int) $order->id ||
                (int) $lockedRefund->domain_payment_id !==
                    (int) $lockedPayment->id ||
                $lockedRefund->stripe_account_id !==
                    $lockedPayment->stripe_account_id ||
                $lockedRefund->stripe_environment !== 'live' ||
                $lockedRefund->currency !== 'GBP' ||
                $lockedRefund->stripe_refund_id ||
                $lockedRefund->submitted_at ||
                $item->domain_id ||
                $item->registered_at ||
                $item->status !== 'registration_failed' ||
                $attempt->status !== 'failed' ||
                !$attempt->resolved_at ||
                $attempt->submitted_at ||
                $attempt->registrar_domain_id ||
                $attempt->failure_code !==
                    'domain_unavailable_before_submission' ||
                $lockedRefund->amount_minor <= 0 ||
                $lockedRefund->amount_minor !==
                    $item->total_minor
            ) {
                throw new DomainException(
                    'Refund eligibility verification failed.'
                );
            }

            $snapshot = $lockedPayment->settlement_snapshot;

            if (
                !is_array($snapshot) ||
                ($snapshot['state'] ?? null) !== 'paid' ||
                ($snapshot['disputed'] ?? null) !== false ||
                ($snapshot['charge_id'] ?? null) !==
                    $lockedPayment->stripe_charge_id
            ) {
                throw new DomainException(
                    'Verified payment evidence is unavailable.'
                );
            }

            /*
             * Finish all registration decisions before refunding.
             */

            $unfinished = DomainOrderItem::query()
                ->where('domain_order_id', $order->id)
                ->whereNotIn('status', [
                    'registered',
                    'registration_failed',
                    'refunded',
                ])
                ->exists();

            if ($unfinished) {
                throw new DomainException(
                    'Registration decisions remain outstanding.'
                );
            }

            /*
             * Only one unresolved refund per payment.
             */

            $unresolved = DomainRefund::query()
                ->where('domain_payment_id', $lockedPayment->id)
                ->where('id', '!=', $lockedRefund->id)
                ->whereIn('status', [
                    'submitting',
                    'processing',
                    'requires_review',
                ])
                ->exists();

            if ($unresolved) {
                throw new DomainException(
                    'Another refund requires resolution.'
                );
            }

            $succeeded = (int) DomainRefund::query()
                ->where('domain_payment_id', $lockedPayment->id)
                ->where('status', 'succeeded')
                ->sum('amount_minor');

            if (
                $lockedPayment->refunded_minor !== $succeeded ||
                $succeeded + $lockedRefund->amount_minor >
                    $lockedPayment->amount_minor
            ) {
                throw new DomainException(
                    'Refund totals require reconciliation.'
                );
            }

            $lockedRefund->forceFill([
                'status' => 'submitting',
                'submitted_at' => now(),
                'failure_code' => null,
            ])->save();

            $order->forceFill([
                'status' => 'refund_pending',
            ])->save();

            return $lockedRefund;
        });

        if (!$claimed) {
            return [
                'status' => 'already_claimed',
                'refund_id' => $refundId,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Submit to Stripe outside the database transaction
        |--------------------------------------------------------------------------
        */

        try {
            $result = $this->gateway->submit($claimed);

            return $this->applyResult(
                $claimed->id,
                $result
            );

        } catch (Throwable $exception) {
            $this->markForReview(
                $claimed->id,
                'refund_submission_unconfirmed'
            );

            report(new DomainException(
                'Domain refund requires reconciliation.'
            ));

            return [
                'status' => 'requires_review',
                'refund_id' => $claimed->id,
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Reconcile an existing Stripe refund
    |--------------------------------------------------------------------------
    */

    public function reconcile(int $refundId): array
    {
        $refund = DomainRefund::query()
            ->findOrFail($refundId);

        if (
            !$refund->stripe_refund_id ||
            !in_array($refund->status, [
                'processing',
                'requires_review',
            ], true)
        ) {
            throw new DomainException(
                'Refund is not eligible for reconciliation.'
            );
        }

        $result = $this->gateway->retrieve($refund);

        return $this->applyResult(
            $refund->id,
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Apply verified Stripe evidence
    |--------------------------------------------------------------------------
    */

    private function applyResult(
        int $refundId,
        array $result
    ): array {
        $providerId = $result['stripe_refund_id'] ?? null;
        $status = $result['status'] ?? null;

        if (
            !is_string($providerId) ||
            !str_starts_with($providerId, 're_') ||
            !in_array($status, [
                'succeeded',
                'processing',
                'failed',
                'requires_review',
            ], true)
        ) {
            throw new DomainException(
                'Invalid Stripe refund evidence.'
            );
        }

        $refund = DomainRefund::query()
            ->findOrFail($refundId);

        $payment = DomainPayment::query()
            ->findOrFail($refund->domain_payment_id);

        return DB::transaction(function () use (
            $refund,
            $payment,
            $providerId,
            $status
        ) {
            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($payment->domain_order_id);

            $lockedPayment = DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $item = DomainOrderItem::query()
                ->lockForUpdate()
                ->findOrFail($refund->domain_order_item_id);

            $lockedRefund = DomainRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if (
                $lockedRefund->stripe_refund_id &&
                $lockedRefund->stripe_refund_id !== $providerId
            ) {
                throw new DomainException(
                    'Stripe refund identity mismatch.'
                );
            }

            if ($lockedRefund->status === 'succeeded') {
                return [
                    'status' => 'succeeded',
                    'refund_id' => $lockedRefund->id,
                ];
            }

            if (!in_array($lockedRefund->status, [
                'submitting',
                'processing',
                'requires_review',
            ], true)) {
                throw new DomainException(
                    'Unexpected refund state.'
                );
            }

            $succeeded = (int) DomainRefund::query()
                ->where('domain_payment_id', $lockedPayment->id)
                ->where('id', '!=', $lockedRefund->id)
                ->where('status', 'succeeded')
                ->sum('amount_minor');

            if (
                $status === 'succeeded' &&
                $succeeded + $lockedRefund->amount_minor >
                    $lockedPayment->amount_minor
            ) {
                throw new DomainException(
                    'Refund exceeds original payment.'
                );
            }

            $lockedRefund->forceFill([
                'stripe_refund_id' => $providerId,
                'status' => $status,
                'reconciled_at' => now(),
                'succeeded_at' => $status === 'succeeded'
                    ? now()
                    : null,
                'failure_code' => match ($status) {
                    'failed' => 'stripe_refund_failed',
                    'requires_review' => 'stripe_refund_review',
                    default => null,
                },
            ])->save();

            if ($status === 'succeeded') {
                $total = $succeeded +
                    $lockedRefund->amount_minor;

                $lockedPayment->forceFill([
                    'refunded_minor' => max(
                        $lockedPayment->refunded_minor,
                        $total
                    ),
                ])->save();

                $item->forceFill([
                    'status' => 'refunded',
                ])->save();
            }

            if ($order->status !== 'payment_review') {
                $order->forceFill([
                    'status' => in_array($status, [
                        'failed',
                        'requires_review',
                    ], true)
                        ? 'refund_review'
                        : 'refund_pending',
                ])->save();
            }

            return [
                'status' => $status,
                'refund_id' => $lockedRefund->id,
                'stripe_refund_id' => $providerId,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Preserve uncertain refund submissions
    |--------------------------------------------------------------------------
    */

    private function markForReview(
        int $refundId,
        string $failureCode
    ): void {
        $refund = DomainRefund::query()
            ->findOrFail($refundId);

        $payment = DomainPayment::query()
            ->findOrFail($refund->domain_payment_id);

        DB::transaction(function () use (
            $refund,
            $payment,
            $failureCode
        ) {
            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($payment->domain_order_id);

            DomainPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $lockedRefund = DomainRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'submitting') {
                return;
            }

            $lockedRefund->forceFill([
                'status' => 'requires_review',
                'failure_code' => $failureCode,
            ])->save();

            if ($order->status !== 'payment_review') {
                $order->forceFill([
                    'status' => 'refund_review',
                ])->save();
            }
        });
    }
}
