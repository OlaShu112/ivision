<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderFulfilmentService;
use App\Services\RefundService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommerceOperationsService
{
    public function __construct(
        private MarketplacePermissionService $permissions,
        private OrderFulfilmentService $fulfilment,
        private RefundService $refunds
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

    public function capabilities(User $user): array
    {
        $enabled = (bool) config(
            'marketplace.commerce_writes_enabled',
            false
        );

        $operations = [
            'pricing' => ['update', 'history'],
            'promotions' => ['create', 'update', 'activate', 'archive'],
            'orders' => ['update', 'cancel'],
            'returns' => ['create', 'approve', 'reject', 'receive', 'complete'],
            'refunds' => ['process'],
            'reviews' => ['moderate', 'remove'],
        ];

        $result = [
            'writes_enabled' => $enabled,
            'modules' => [],
        ];

        foreach ($operations as $module => $actions) {
            foreach ($actions as $action) {
                $result['modules'][$module][$action] =
                    $this->permissions->hasPermission(
                        $user,
                        "marketplace.{$module}.view"
                    )
                    && $this->permissions->hasPermission(
                        $user,
                        "marketplace.{$module}.{$action}"
                    )
                    && ($action === 'history' || $enabled);
            }
        }

        return $result;
    }

    public function updatePrice(
        User $user,
        int $id,
        array $data
    ): array {
        $this->authorize($user, 'pricing', 'update');

        return DB::transaction(function () use (
            $user, $id, $data
        ) {
            $initial = ProductVariant::findOrFail($id);

            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($initial->product_id);

            $variant = ProductVariant::query()
                ->lockForUpdate()
                ->findOrFail($id);

            abort_unless(
                !$product->is_active
                && in_array(
                    $product->approval_status,
                    ['unreviewed', 'rejected'],
                    true
                ),
                422,
                'Only inactive products awaiting review can be repriced.'
            );

            $previous = number_format(
                (float) $variant->price,
                2,
                '.',
                ''
            );

            $expected = number_format(
                (float) $data['expected_price'],
                2,
                '.',
                ''
            );

            $current = number_format(
                (float) $data['price'],
                2,
                '.',
                ''
            );

            abort_unless(
                $previous === $expected,
                409,
                'The price has changed. Refresh the record.'
            );

            if ($previous === $current) {
                return ['id' => $id, 'price' => $current];
            }

            $variant->price = $current;
            $variant->save();

            $product->increment('approval_version');

            DB::table('marketplace_price_histories')->insert([
                'product_variant_id' => $id,
                'sku' => $variant->sku,
                'previous_price' => $previous,
                'new_price' => $current,
                'performed_by' => $user->id,
                'reason' => $data['reason'],
                'created_at' => now(),
            ]);

            $this->history(
                $user,
                'pricing',
                $id,
                'price_updated',
                ['price' => $previous],
                ['price' => $current],
                $data['reason']
            );

            return [
                'id' => $id,
                'price' => $current,
            ];
        });
    }

    public function priceHistory(User $user, int $id)
    {
        $this->permissions->authorize(
            $user,
            'marketplace.pricing.view'
        );

        $this->permissions->authorize(
            $user,
            'marketplace.pricing.history'
        );

        return DB::table('marketplace_price_histories')
            ->where('product_variant_id', $id)
            ->orderByDesc('id')
            ->paginate(25);
    }

    public function savePromotion(
        User $user,
        ?int $id,
        array $data
    ): object {
        $this->authorize(
            $user,
            'promotions',
            $id ? 'update' : 'create'
        );

        return DB::transaction(function () use (
            $user, $id, $data
        ) {
            $existing = $id
                ? DB::table('coupons')
                    ->lockForUpdate()
                    ->where('id', $id)
                    ->first()
                : null;

            abort_if($id && !$existing, 404);

            abort_if(
                $existing && $existing->is_active,
                422,
                'Deactivate this promotion before editing.'
            );

            if (
                $data['type'] === 'percent'
                && $data['value'] > 100
            ) {
                throw ValidationException::withMessages([
                    'value' => 'Percentage cannot exceed 100.',
                ]);
            }

            $code = Str::upper(trim($data['code']));

            abort_if(
                DB::table('coupons')
                    ->where('code', $code)
                    ->when(
                        $id,
                        fn ($query) => $query->where('id', '!=', $id)
                    )
                    ->exists(),
                422,
                'Coupon code already exists.'
            );

            $values = [
                'code' => $code,
                'type' => $data['type'],
                'value' => $data['value'],
                'min_subtotal' => $data['min_subtotal'] ?? 0,
                'usage_limit' => $data['usage_limit'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'updated_at' => now(),
            ];

            abort_if(
                $existing
                && $values['usage_limit'] !== null
                && $values['usage_limit'] < $existing->used_count,
                422,
                'Usage limit cannot be below existing usage.'
            );

            if ($id) {
                DB::table('coupons')
                    ->where('id', $id)
                    ->update($values);
            } else {
                $id = DB::table('coupons')->insertGetId(
                    $values + [
                        'is_active' => false,
                        'used_count' => 0,
                        'created_at' => now(),
                    ]
                );
            }

            $this->history(
                $user,
                'promotions',
                $id,
                $existing ? 'updated' : 'created',
                $existing ? (array) $existing : [],
                $values,
                $data['reason']
            );

            return DB::table('coupons')
                ->where('id', $id)
                ->first();
        });
    }

    public function promotionStatus(
        User $user,
        int $id,
        array $data
    ): object {
        $this->authorize(
            $user,
            'promotions',
            'activate'
        );

        return DB::transaction(function () use (
            $user, $id, $data
        ) {
            $coupon = DB::table('coupons')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($coupon, 404);

            if ($data['is_active']) {
                abort_if(
                    $coupon->expires_at
                    && now()->gte($coupon->expires_at),
                    422,
                    'Expired promotions cannot be activated.'
                );

                abort_if(
                    $coupon->usage_limit !== null
                    && $coupon->used_count >= $coupon->usage_limit,
                    422,
                    'Promotion usage limit reached.'
                );
            }

            DB::table('coupons')
                ->where('id', $id)
                ->update([
                    'is_active' => $data['is_active'],
                    'updated_at' => now(),
                ]);

            $this->history(
                $user,
                'promotions',
                $id,
                'status_updated',
                ['is_active' => $coupon->is_active],
                ['is_active' => $data['is_active']],
                $data['reason']
            );

            return DB::table('coupons')
                ->where('id', $id)
                ->first();
        });
    }

    public function updateOrder(
        User $user,
        int $id,
        array $data
    ): array {
        $this->authorize($user, 'orders', 'update');

        $order = Order::findOrFail($id);

        $updated = $this->fulfilment->update(
            order: $order,
            newStatus: $data['status'],
            trackingNumber: $data['tracking_number'] ?? null
        );

        return [
            'id' => $updated->id,
            'status' => $updated->status,
            'tracking_number' => $updated->tracking_number,
        ];
    }

    public function returnDecision(
        User $user,
        int $id,
        array $data
    ): object {
        $permission = $data['decision'] === 'approved'
            ? 'approve'
            : 'reject';

        $this->authorize(
            $user,
            'returns',
            $permission
        );

        return DB::transaction(function () use (
            $user, $id, $data
        ) {
            $record = DB::table('order_returns')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            abort_unless(
                $record->status === 'requested',
                409,
                'This return has already been reviewed.'
            );

            $values = [
                'status' => $data['decision'],
                'updated_at' => now(),
            ];

            if ($data['decision'] === 'approved') {
                $values['approved_at'] = now();
            }

            DB::table('order_returns')
                ->where('id', $id)
                ->update($values);

            $this->history(
                $user,
                'returns',
                $id,
                'decision',
                ['status' => $record->status],
                ['status' => $data['decision']],
                $data['reason']
            );

            return DB::table('order_returns')
                ->where('id', $id)
                ->first();
        });
    }

    public function requestRefund(
        User $user,
        int $orderId,
        array $data
    ): array {
        $this->authorize($user, 'refunds', 'process');

        $refund = $this->refunds->requestFullRefund(
            order: Order::findOrFail($orderId),
            adminId: $user->id,
            reason: $data['reason']
        );

        return [
            'id' => $refund->id,
            'reference' => $refund->reference,
            'status' => $refund->status,
            'message' => 'Refund request registered. No money has been transferred.',
        ];
    }
}
