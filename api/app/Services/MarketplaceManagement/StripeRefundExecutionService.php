<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\SellerLedgerService;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;
use Throwable;

class StripeRefundExecutionService
{
    public function __construct(
        private MarketplacePermissionService $permissions,
        private SellerLedgerService $ledger
    ) {}

    private function client(User $user): StripeClient
    {
        $this->permissions->authorize(
            $user,
            'marketplace.refunds.view'
        );

        $this->permissions->authorize(
            $user,
            'marketplace.refunds.process'
        );

        abort_unless(
            config('marketplace.commerce_writes_enabled')
            && config('marketplace.stripe_refunds_enabled'),
            403,
            'Stripe refund execution is disabled.'
        );

        $secret = (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey();

        abort_unless(
            str_starts_with($secret, 'sk_test_'),
            403,
            'Only Stripe test mode is permitted.'
        );

        return new StripeClient($secret);
    }

    public function execute(User $user, int $id): Refund
    {
        $stripe = $this->client($user);

        $refund = DB::transaction(function () use ($id) {
            $initial = Refund::findOrFail($id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($initial->order_id);

            $refund = Refund::query()
                ->lockForUpdate()
                ->findOrFail($id);

            abort_unless(
                $refund->status === 'requested'
                && $refund->type === 'full'
                && ! $refund->livemode
                && $order->payment_status === 'paid'
                && $refund->stripe_payment_intent
                && $refund->stripe_payment_intent ===
                    $order->stripe_payment_intent
                && str_starts_with(
                    (string) $order->stripe_session_id,
                    'cs_test_'
                )
                && $refund->amount_minor ===
                    (int) round((float) $order->total * 100),
                409,
                'Refund requires verification.'
            );

            // Ensure the original merchant sale exists.
            $this->ledger->recordSale($order);

            $refund->update([
                'status' => 'submitting',
                'submitted_at' => now(),
            ]);

            return $refund;
        }, 3);

        try {
            $remote = $stripe->refunds->create([
                'payment_intent' =>
                    $refund->stripe_payment_intent,

                'amount' => $refund->amount_minor,

                'metadata' => [
                    'refund_reference' => $refund->reference,
                    'order_id' => (string) $refund->order_id,
                ],
            ], [
                'idempotency_key' => $refund->idempotency_key,
            ]);

            return $this->reconcile($refund->id, $remote);

        } catch (Throwable $exception) {
            report($exception);

            Refund::query()
                ->whereKey($refund->id)
                ->where('status', 'submitting')
                ->update([
                    'status' => 'reconciliation_required',
                    'updated_at' => now(),
                ]);

            abort(
                502,
                'Refund outcome requires reconciliation. Do not submit another refund.'
            );
        }
    }

    public function refresh(User $user, int $id): Refund
    {
        $stripe = $this->client($user);

        $refund = Refund::findOrFail($id);

        abort_if(
            $refund->livemode,
            403,
            'Live refunds are not permitted.'
        );

        if ($refund->stripe_refund_id) {
            $remote = $stripe->refunds->retrieve(
                $refund->stripe_refund_id
            );

            return $this->reconcile($id, $remote);
        }

        abort_unless(
            in_array($refund->status, [
                'submitting',
                'reconciliation_required',
            ], true),
            409,
            'Refund has not been submitted.'
        );

        $matches = [];

        $results = $stripe->refunds->all([
            'payment_intent' =>
                $refund->stripe_payment_intent,
            'limit' => 100,
        ]);

        foreach ($results->autoPagingIterator() as $remote) {
            if (
                ($remote->metadata->refund_reference ?? null)
                === $refund->reference
            ) {
                $matches[] = $remote;
            }
        }

        abort_unless(
            count($matches) === 1,
            409,
            'A unique Stripe refund could not be verified.'
        );

        return $this->reconcile($id, $matches[0]);
    }

    private function reconcile(
        int $id,
        object $remote
    ): Refund {
        return DB::transaction(function () use ($id, $remote) {
            $initial = Refund::findOrFail($id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($initial->order_id);

            $refund = Refund::query()
                ->lockForUpdate()
                ->findOrFail($id);

            abort_unless(
                $remote->livemode === false
                && $remote->payment_intent ===
                    $refund->stripe_payment_intent
                && (int) $remote->amount ===
                    $refund->amount_minor
                && strtolower($remote->currency) ===
                    strtolower($refund->currency)
                && ($remote->metadata->refund_reference ?? null)
                    === $refund->reference
                && (
                    ! $refund->stripe_refund_id
                    || $refund->stripe_refund_id === $remote->id
                ),
                409,
                'Stripe refund verification failed.'
            );

            if ($refund->status === 'succeeded') {
                return $refund;
            }

            $status = match ($remote->status) {
                'succeeded' => 'succeeded',
                'pending' => 'pending',
                'requires_action' => 'requires_action',
                'failed' => 'failed',
                'canceled' => 'cancelled',
                default => 'reconciliation_required',
            };

            $refund->update([
                'stripe_refund_id' => $remote->id,
                'status' => $status,
                'succeeded_at' =>
                    $status === 'succeeded' ? now() : null,
                'failed_at' =>
                    $status === 'failed' ? now() : null,
            ]);

            if ($status === 'succeeded') {
                $this->ledger->recordRefund($refund);

                $order->update([
                    'status' => 'refunded',
                    'payment_status' => 'refunded',
                ]);
            }

            return $refund->refresh();
        }, 3);
    }
}
