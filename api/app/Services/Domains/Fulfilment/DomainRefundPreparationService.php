<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use DomainException;

class DomainRefundPreparationService
{
    public function prepare(int $itemId): DomainRefund
    {
        $candidate = DomainOrderItem::query()
            ->findOrFail($itemId);

        return DB::transaction(function () use ($candidate) {
            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($candidate->domain_order_id);

            $payment = DomainPayment::query()
                ->where('domain_order_id', $order->id)
                ->lockForUpdate()
                ->sole();

            $item = DomainOrderItem::query()
                ->lockForUpdate()
                ->findOrFail($candidate->id);

            $attempt = DomainRegistrationAttempt::query()
                ->where('domain_order_item_id', $item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $attempt->status !== 'failed' ||
                !$attempt->resolved_at ||
                $attempt->submitted_at ||
                $attempt->registrar_domain_id ||
                $attempt->failure_code !==
                    'domain_unavailable_before_submission' ||
                $item->domain_id ||
                $item->registered_at ||
                $item->status !== 'registration_failed'
            ) {
                throw new DomainException(
                    'Registration failure is not confirmed.'
                );
            }

            if (
                !$order->paid_at ||
                $order->environment !== 'production' ||
                $order->currency !== 'GBP' ||
                !$payment->settled_at ||
                $payment->status !== 'paid' ||
                $payment->stripe_environment !== 'live' ||
                $payment->currency !== 'GBP' ||
                $payment->amount_minor !== $order->total_minor ||
                !$payment->stripe_charge_id ||
                ($payment->settlement_snapshot['disputed'] ?? null)
                    !== false
            ) {
                throw new DomainException(
                    'Payment requires review before refund.'
                );
            }

            $existing = DomainRefund::query()
                ->where('domain_order_item_id', $item->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            if (
                !$item->total_minor ||
                $item->total_minor < 1 ||
                $item->total_minor > $payment->amount_minor
            ) {
                throw new DomainException(
                    'Invalid refundable item amount.'
                );
            }

            $reserved = DomainRefund::query()
                ->where('domain_payment_id', $payment->id)
                ->whereIn('status', [
                    'pending',
                    'submitting',
                    'processing',
                    'requires_review',
                ])
                ->sum('amount_minor');

            if (
                $reserved +
                $payment->refunded_minor +
                $item->total_minor >
                $payment->amount_minor
            ) {
                throw new DomainException(
                    'Refund exceeds available payment balance.'
                );
            }

            $reference = (string) Str::uuid();

            $refund = new DomainRefund();

            $refund->forceFill([
                'reference' => $reference,
                'domain_payment_id' => $payment->id,
                'domain_order_item_id' => $item->id,

                'idempotency_key' =>
                    'ivision-domain-refund-' . $reference,

                'stripe_account_id' =>
                    $payment->stripe_account_id,

                'stripe_environment' => 'live',
                'currency' => 'GBP',
                'amount_minor' => $item->total_minor,
                'status' => 'pending',
                'reason' => 'registration_failed',
            ])->save();

            return $refund;
        }, 3);
    }
}
