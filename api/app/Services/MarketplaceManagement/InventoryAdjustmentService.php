<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryAdjustmentService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    public function capabilities(
        User $administrator
    ): array {
        $this->permissions->authorize(
            $administrator,
            'marketplace.inventory.view'
        );

        $enabled = (bool) config(
            'marketplace.inventory_adjustments_enabled',
            false
        );

        return [
            'adjustments_enabled' => $enabled,

            'can_adjust' => $enabled &&
                $this->permissions->hasPermission(
                    $administrator,
                    'marketplace.inventory.adjust'
                ),

            'can_view_history' =>
                $this->permissions->hasPermission(
                    $administrator,
                    'marketplace.inventory.history'
                ),
        ];
    }

    private function validateDirection(
        string $type,
        string $direction
    ): void {
        $increaseOnly = [
            'stock_received',
            'returned_stock',
            'opening_stock',
        ];

        $decreaseOnly = [
            'damaged_goods',
            'lost_stock',
        ];

        if (
            in_array($type, $increaseOnly, true)
            && $direction !== 'increase'
        ) {
            throw ValidationException::withMessages([
                'direction' =>
                    'This adjustment type must increase stock.',
            ]);
        }

        if (
            in_array($type, $decreaseOnly, true)
            && $direction !== 'decrease'
        ) {
            throw ValidationException::withMessages([
                'direction' =>
                    'This adjustment type must decrease stock.',
            ]);
        }
    }

    public function adjust(
        User $administrator,
        array $data
    ): array {
        $this->permissions->authorize(
            $administrator,
            'marketplace.inventory.view'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.inventory.adjust'
        );

        abort_unless(
            config(
                'marketplace.inventory_adjustments_enabled',
                false
            ),
            403,
            'Inventory stock adjustments are currently disabled.'
        );

        $this->validateDirection(
            $data['type'],
            $data['direction']
        );

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {
            $existing = ProductVariant::query()
                ->findOrFail(
                    $data['product_variant_id']
                );

            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($existing->product_id);

            $variant = $product->variants()
                ->lockForUpdate()
                ->findOrFail($existing->id);

            abort_unless(
                $product->store_id,
                422,
                'The product must belong to a storefront.'
            );

            $store = $product->store()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $store->status === 'active',
                422,
                'Stock adjustments require an active storefront.'
            );

            abort_if(
                in_array(
                    $product->approval_status,
                    ['archived', 'suspended'],
                    true
                ),
                422,
                'Stock adjustments are unavailable for archived or suspended products.'
            );

            $reference = 'ADJ-' . strtolower(
                $data['request_id']
            );

            $quantity = (int) $data['quantity'];

            $change = $data['direction'] === 'increase'
                ? $quantity
                : -$quantity;

            /*
            |--------------------------------------------------------------------------
            | Duplicate Request Protection
            |--------------------------------------------------------------------------
            */

            $previous = InventoryMovement::query()
                ->where(
                    'product_variant_id',
                    $variant->id
                )
                ->where('reference', $reference)
                ->first();

            if ($previous) {
                abort_unless(
                    (int) $previous->user_id ===
                        (int) $administrator->id
                    && $previous->type === $data['type']
                    && (int) $previous->quantity_change === $change
                    && (int) $previous->stock_before ===
                        (int) $data['expected_stock']
                    && $previous->reason === $data['reason'],
                    409,
                    'The adjustment reference has already been used.'
                );

                return [
                    'movement' => $previous,
                    'duplicate_request' => true,
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Stock Validation
            |--------------------------------------------------------------------------
            */

            $before = (int) $variant->stock;

            abort_if(
                $before !== (int) $data['expected_stock'],
                409,
                'Stock has changed. Refresh the inventory record and try again.'
            );

            if (
                $data['type'] === 'opening_stock'
                && (
                    $before !== 0
                    || InventoryMovement::query()
                        ->where(
                            'product_variant_id',
                            $variant->id
                        )->exists()
                )
            ) {
                throw ValidationException::withMessages([
                    'type' =>
                        'Opening stock requires zero stock and no recorded movement history.',
                ]);
            }

            $after = $before + $change;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'The adjustment would result in negative stock.',
                ]);
            }

            if ($after > 4294967295) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'The resulting stock exceeds the supported limit.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Update Stock
            |--------------------------------------------------------------------------
            */

            $variant->stock = $after;
            $variant->save();

            /*
            |--------------------------------------------------------------------------
            | Record Inventory Movement
            |--------------------------------------------------------------------------
            */

            $movement = new InventoryMovement();

            $movement->forceFill([
                'store_id' => $store->id,
                'product_variant_id' => $variant->id,
                'user_id' => $administrator->id,
                'type' => $data['type'],
                'quantity_change' => $change,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference' => $reference,
                'reason' => $data['reason'],
            ]);

            $movement->save();

            /*
            |--------------------------------------------------------------------------
            | Administrative Audit Record
            |--------------------------------------------------------------------------
            */

            $this->audit->record(
                'marketplace.inventory.adjusted',
                $store->id,
                $administrator->id,
                'inventory_movement',
                $movement->id,
                [
                    'changed_fields' => ['stock'],
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );

            return [
                'movement' => $movement,
                'duplicate_request' => false,
            ];

        }, 3);
    }
}
