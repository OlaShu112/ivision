<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class InventoryMovementService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    public function index(
        User $administrator,
        array $filters
    ): array {
        $this->permissions->authorize(
            $administrator,
            'marketplace.inventory.view'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.inventory.history'
        );

        $query = DB::table('inventory_movements as movements')

            ->leftJoin(
                'product_variants as variants',
                'variants.id',
                '=',
                'movements.product_variant_id'
            )

            ->leftJoin(
                'products',
                'products.id',
                '=',
                'variants.product_id'
            )

            ->leftJoin(
                'stores',
                'stores.id',
                '=',
                'movements.store_id'
            )

            ->leftJoin(
                'users',
                'users.id',
                '=',
                'movements.user_id'
            )

            ->select([
                'movements.id',
                'movements.store_id',
                'movements.product_variant_id',
                'movements.type',
                'movements.quantity_change',
                'movements.stock_before',
                'movements.stock_after',
                'movements.reference',
                'movements.reason',
                'movements.created_at',

                'variants.sku',
                'products.name as product_name',
                'stores.name as storefront_name',
                'users.name as performed_by',
            ]);

        foreach ([
            'store_id',
            'product_variant_id',
            'type',
        ] as $field) {

            if (!empty($filters[$field])) {
                $query->where(
                    "movements.{$field}",
                    $filters[$field]
                );
            }
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'movements.created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'movements.created_at',
                '<=',
                $filters['date_to']
            );
        }

        $results = $query
            ->orderByDesc('movements.created_at')
            ->orderByDesc('movements.id')
            ->paginate(
                min(100, max(1, (int) ($filters['per_page'] ?? 25)))
            );

        return [
            'records' => $results->items(),

            'pagination' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'from' => $results->firstItem(),
                'to' => $results->lastItem(),
            ],
        ];
    }
}
