<?php

namespace App\Console\Commands;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReviewInterruptedDomainFulfilment extends Command
{
    protected $signature =
        'domains:review-interrupted';

    protected $description =
        'Identify interrupted domain fulfilment submissions';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(30);

        $registrations = DomainRegistrationAttempt::query()
            ->where('status', 'submitting')
            ->where('submitted_at', '<', $cutoff)
            ->limit(100)
            ->get();

        $registrationCount = 0;
        $refundCount = 0;

        foreach ($registrations as $candidate) {
            $item = DomainOrderItem::findOrFail(
                $candidate->domain_order_item_id
            );

            $changed = DB::transaction(function () use (
                $candidate,
                $item,
                $cutoff
            ) {
                $order = DomainOrder::query()
                    ->lockForUpdate()
                    ->findOrFail($item->domain_order_id);

                $lockedItem = DomainOrderItem::query()
                    ->lockForUpdate()
                    ->findOrFail($item->id);

                $attempt = DomainRegistrationAttempt::query()
                    ->lockForUpdate()
                    ->findOrFail($candidate->id);

                if (
                    $attempt->status !== 'submitting' ||
                    !$attempt->submitted_at ||
                    $attempt->submitted_at->gte($cutoff)
                ) {
                    return false;
                }

                $attempt->forceFill([
                    'status' => 'requires_review',
                    'failure_code' => 'submission_interrupted',
                ])->save();

                if (!$lockedItem->domain_id) {
                    $lockedItem->forceFill([
                        'status' => 'registration_review',
                    ])->save();
                }

                if ($order->status !== 'payment_review') {
                    $order->forceFill([
                        'status' => 'registration_review',
                    ])->save();
                }

                return true;
            }, 3);

            $registrationCount += (int) $changed;
        }

        $refunds = DomainRefund::query()
            ->where('status', 'submitting')
            ->where('submitted_at', '<', $cutoff)
            ->limit(100)
            ->get();

        foreach ($refunds as $candidate) {
            $payment = DomainPayment::findOrFail(
                $candidate->domain_payment_id
            );

            $changed = DB::transaction(function () use (
                $candidate,
                $payment,
                $cutoff
            ) {
                $order = DomainOrder::query()
                    ->lockForUpdate()
                    ->findOrFail($payment->domain_order_id);

                DomainPayment::query()
                    ->lockForUpdate()
                    ->findOrFail($payment->id);

                $refund = DomainRefund::query()
                    ->lockForUpdate()
                    ->findOrFail($candidate->id);

                if (
                    $refund->status !== 'submitting' ||
                    !$refund->submitted_at ||
                    $refund->submitted_at->gte($cutoff)
                ) {
                    return false;
                }

                $refund->forceFill([
                    'status' => 'requires_review',
                    'failure_code' => 'submission_interrupted',
                ])->save();

                if ($order->status !== 'payment_review') {
                    $order->forceFill([
                        'status' => 'refund_review',
                    ])->save();
                }

                return true;
            }, 3);

            $refundCount += (int) $changed;
        }

        $this->info(
            "Registrations requiring review: {$registrationCount}"
        );

        $this->info(
            "Refunds requiring review: {$refundCount}"
        );

        return self::SUCCESS;
    }
}
