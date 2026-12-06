<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommerceCompletionService
{
    public function __construct(
        private MarketplacePermissionService $permissions
    ) {}

    private function authorize(
        User $user,
        string $module,
        string $operation
    ): void {
        $this->permissions->authorize(
            $user,
            "marketplace.{$module}.view"
        );

        $this->permissions->authorize(
            $user,
            "marketplace.{$module}.{$operation}"
        );

        abort_unless(
            config('marketplace.commerce_writes_enabled', false),
            403,
            'Commerce administrative writes are disabled.'
        );
    }

    private function history(
        User $user,
        string $module,
        int $id,
        string $operation,
        array $previous,
        array $current,
        string $reason
    ): void {
        DB::table('marketplace_commerce_histories')->insert([
            'module' => $module,
            'entity_id' => $id,
            'operation' => $operation,
            'previous_values' => json_encode(
                $previous,
                JSON_THROW_ON_ERROR
            ),
            'new_values' => json_encode(
                $current,
                JSON_THROW_ON_ERROR
            ),
            'performed_by' => $user->id,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    public function requestCancellation(
        User $user,
        int $orderId,
        string $reason
    ): array {
        $this->authorize($user, 'orders', 'cancel');

        return DB::transaction(function () use (
            $user, $orderId, $reason
        ) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            abort_unless(
                $order->status === 'pending'
                && $order->payment_status === 'unpaid',
                422,
                'Only pending unpaid orders are eligible.'
            );

            abort_if(
                DB::table(
                    'marketplace_order_cancellation_requests'
                )
                    ->where('order_id', $orderId)
                    ->exists(),
                409,
                'A cancellation request already exists.'
            );

            $id = DB::table(
                'marketplace_order_cancellation_requests'
            )->insertGetId([
                'order_id' => $orderId,
                'requested_by' => $user->id,
                'status' => 'requested',
                'reason' => $reason,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->history(
                $user,
                'orders',
                $orderId,
                'cancellation_requested',
                ['status' => $order->status],
                ['request_id' => $id],
                $reason
            );

            return [
                'id' => $id,
                'status' => 'requested',
                'message' =>
                    'Cancellation requested. Payment verification is required before cancellation.',
            ];
        }, 3);
    }

    public function createReturn(
        User $user,
        int $orderId,
        array $data
    ): object {
        $this->authorize($user, 'returns', 'create');

        return DB::transaction(function () use (
            $user, $orderId, $data
        ) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            abort_unless(
                $order->payment_status === 'paid'
                && $order->status === 'delivered'
                && $order->store_id,
                422,
                'Only paid delivered orders with a storefront are eligible.'
            );

            foreach ($data['items'] as $entry) {
                $item = DB::table('order_items')
                    ->where('order_id', $orderId)
                    ->where('id', $entry['order_item_id'])
                    ->first();

                abort_unless(
                    $item,
                    422,
                    'A selected item does not belong to this order.'
                );

                $reserved = DB::table('order_return_items as i')
                    ->join(
                        'order_returns as r',
                        'r.id',
                        '=',
                        'i.order_return_id'
                    )
                    ->where('i.order_item_id', $item->id)
                    ->whereNotIn(
                        'r.status',
                        ['rejected', 'cancelled']
                    )
                    ->sum('i.quantity');

                if (
                    $reserved + $entry['quantity']
                    > $item->quantity
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Return quantity exceeds the available purchased quantity.',
                    ]);
                }
            }

            $id = DB::table('order_returns')->insertGetId([
                'order_id' => $orderId,
                'store_id' => $order->store_id,
                'user_id' => $order->user_id,
                'reference' => 'RET-' . Str::upper(
                    (string) Str::ulid()
                ),
                'status' => 'requested',
                'reason' => $data['reason'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['items'] as $entry) {
                DB::table('order_return_items')->insert([
                    'order_return_id' => $id,
                    'order_item_id' => $entry['order_item_id'],
                    'quantity' => $entry['quantity'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->history(
                $user,
                'returns',
                $id,
                'created',
                [],
                [
                    'order_id' => $orderId,
                    'status' => 'requested',
                    'items' => $data['items'],
                ],
                $data['reason']
            );

            return DB::table('order_returns')
                ->where('id', $id)
                ->first();
        }, 3);
    }

    public function receiveReturn(
        User $user,
        int $id,
        string $reason
    ): object {
        $this->authorize($user, 'returns', 'receive');

        return DB::transaction(function () use (
            $user, $id, $reason
        ) {
            $record = DB::table('order_returns')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            abort_unless(
                $record->status === 'approved',
                409,
                'Only approved returns can be received.'
            );

            DB::table('order_returns')
                ->where('id', $id)
                ->update([
                    'status' => 'received',
                    'received_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->history(
                $user,
                'returns',
                $id,
                'received',
                ['status' => 'approved'],
                ['status' => 'received'],
                $reason
            );

            return DB::table('order_returns')
                ->where('id', $id)
                ->first();
        }, 3);
    }

    public function moderateReview(
        User $user,
        int $id,
        array $data
    ): object {
        $permission = $data['status'] === 'removed'
            ? 'remove'
            : 'moderate';

        $this->authorize(
            $user,
            'reviews',
            $permission
        );

        return DB::transaction(function () use (
            $user, $id, $data
        ) {
            $review = DB::table('reviews')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($review, 404);

            abort_unless(
                (int) $review->moderation_version
                    === (int) $data['moderation_version'],
                409,
                'Review has changed. Refresh the record.'
            );

            abort_if(
                $review->moderation_status === 'removed',
                422,
                'Removed reviews require a separate restoration procedure.'
            );

            abort_if(
                $review->moderation_status === $data['status'],
                422,
                'Review already has this moderation status.'
            );

            DB::table('reviews')
                ->where('id', $id)
                ->update([
                    'moderation_status' => $data['status'],
                    'moderated_at' => now(),
                    'moderated_by' => $user->id,
                    'moderation_version' =>
                        $review->moderation_version + 1,
                    'updated_at' => now(),
                ]);

            $this->history(
                $user,
                'reviews',
                $id,
                'moderated',
                [
                    'status' => $review->moderation_status,
                ],
                [
                    'status' => $data['status'],
                ],
                $data['reason']
            );

            return DB::table('reviews')
                ->where('id', $id)
                ->first();
        }, 3);
    }
}
