<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderCancellationService;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;

class StripeCancellationService
{
    public function __construct(
        private MarketplacePermissionService $permissions,
        private OrderCancellationService $cancellations
    ) {}

    public function execute(User $user, int $orderId): array
    {
        $this->permissions->authorize(
            $user,
            'marketplace.orders.view'
        );

        $this->permissions->authorize(
            $user,
            'marketplace.orders.cancel'
        );

        abort_unless(
            config('marketplace.commerce_writes_enabled')
            && config('marketplace.stripe_cancellation_enabled'),
            403,
            'Stripe cancellation is disabled.'
        );

        $secret = (string) app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey();

        abort_unless(
            str_starts_with($secret, 'sk_test_'),
            403,
            'Only Stripe test mode is permitted.'
        );

        $order = Order::findOrFail($orderId);

        $request = DB::table(
            'marketplace_order_cancellation_requests'
        )
            ->where('order_id', $orderId)
            ->first();

        abort_unless(
            $request,
            422,
            'A cancellation request is required.'
        );

        abort_unless(
            $order->stripe_session_id
            && str_starts_with(
                $order->stripe_session_id,
                'cs_test_'
            ),
            422,
            'Checkout reconciliation is required.'
        );

        if (
            $order->status === 'cancelled'
            && $order->payment_status === 'unpaid'
        ) {
            DB::table('marketplace_order_cancellation_requests')
                ->where('order_id', $orderId)
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);

            return [
                'status' => 'cancelled',
                'message' => 'Order already cancelled.',
            ];
        }

        abort_unless(
            $order->status === 'pending'
            && $order->payment_status === 'unpaid',
            409,
            'This order cannot be cancelled.'
        );

        $stripe = new StripeClient($secret);

        $session = $stripe->checkout->sessions->retrieve(
            $order->stripe_session_id
        );

        $this->verify($order, $session);

        if ($session->status === 'open') {
            $session = $stripe->checkout->sessions->expire(
                $session->id,
                [],
                [
                    'idempotency_key' =>
                        "ivision-cancel-{$order->id}",
                ]
            );
        }

        $this->verify($order, $session);

        abort_unless(
            $session->status === 'expired'
            && $session->payment_status === 'unpaid',
            409,
            'Stripe has not confirmed unpaid session expiry.'
        );

        return DB::transaction(function () use (
            $order, $session, $user, $request
        ) {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $changed = $this->cancellations
                ->cancelExpiredCheckout(
                    $locked,
                    $session->id
                );

            $locked->refresh();

            abort_unless(
                $locked->status === 'cancelled'
                && $locked->payment_status === 'unpaid',
                409,
                'Order requires payment reconciliation.'
            );

            DB::table('marketplace_order_cancellation_requests')
                ->where('order_id', $order->id)
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);

            if ($changed) {
                DB::table('marketplace_commerce_histories')
                    ->insert([
                        'module' => 'orders',
                        'entity_id' => $order->id,
                        'operation' => 'stripe_cancelled',
                        'previous_values' => json_encode([
                            'status' => 'pending',
                        ]),
                        'new_values' => json_encode([
                            'status' => 'cancelled',
                        ]),
                        'performed_by' => $user->id,
                        'reason' => $request->reason,
                        'created_at' => now(),
                    ]);
            }

            return [
                'status' => 'cancelled',
                'message' =>
                    'Stripe cancellation verified and stock restored.',
            ];
        }, 3);
    }

    private function verify(
        Order $order,
        object $session
    ): void {
        abort_unless(
            $session->id === $order->stripe_session_id
            && $session->client_reference_id === $order->number
            && $session->livemode === false
            && (int) $session->amount_total ===
                (int) round((float) $order->total * 100)
            && strtolower((string) $session->currency) ===
                strtolower(config('stripe.currency', 'gbp')),
            409,
            'Stripe Checkout verification failed.'
        );
    }
}
