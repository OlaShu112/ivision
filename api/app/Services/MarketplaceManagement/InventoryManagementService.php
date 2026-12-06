<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;

class InventoryManagementService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    private function authorize(User $administrator): void
    {
        $this->permissions->authorize(
            $administrator,
            'marketplace.inventory.view'
        );
    }

    private function query(): Builder
    {
        return DB::table('product_variants as variants')
            ->join(
                'products',
                'products.id',
                '=',
                'variants.product_id'
            )
            ->leftJoin(
                'stores',
                'stores.id',
                '=',
                'products.store_id'
            );
    }

    private function directory(): Builder
    {
        return $this->query()
            ->select([
                'variants.id',
                'variants.product_id',
                'variants.sku',
                'variants.size_ml',
                'variants.size_label',
                'variants.stock',
                'variants.low_stock_threshold',
                'variants.created_at',
                'variants.updated_at',

                'products.name as product_name',
                'products.store_id',
                'products.is_active as product_active',

                'stores.name as storefront_name',
                'stores.status as storefront_status',
            ])
            ->selectRaw("
                CASE
                    WHEN variants.stock = 0
                        THEN 'out_of_stock'

                    WHEN variants.stock <=
                        variants.low_stock_threshold
                        THEN 'low_stock'

                    ELSE 'in_stock'
                END AS stock_status
            ");
    }

    public function statistics(
        User $administrator
    ): array {
        $this->authorize($administrator);

        $query = $this->query();

        return [
            'total_variants' =>
                (clone $query)->count(),

            'total_stock_units' =>
                (int) (clone $query)->sum('variants.stock'),

            'in_stock_variants' =>
                (clone $query)
                    ->where('variants.stock', '>', 0)
                    ->whereColumn(
                        'variants.stock',
                        '>',
                        'variants.low_stock_threshold'
                    )
                    ->count(),

            'low_stock_variants' =>
                (clone $query)
                    ->where('variants.stock', '>', 0)
                    ->whereColumn(
                        'variants.stock',
                        '<=',
                        'variants.low_stock_threshold'
                    )
                    ->count(),

            'out_of_stock_variants' =>
                (clone $query)
                    ->where('variants.stock', 0)
                    ->count(),

            'inventory_movements' =>
                DB::table('inventory_movements')->count(),

            'generated_at' =>
                now()->toISOString(),
        ];
    }

    public function index(
        User $administrator,
        array $filters
    ): array {
        $this->authorize($administrator);

        $query = $this->directory();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where(
                        'variants.sku',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'products.name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'stores.name',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if (!empty($filters['store_id'])) {
            $query->where(
                'products.store_id',
                $filters['store_id']
            );
        }

        if (!empty($filters['product_id'])) {
            $query->where(
                'variants.product_id',
                $filters['product_id']
            );
        }

        switch ($filters['stock_status'] ?? null) {

            case 'in_stock':

                $query
                    ->where('variants.stock', '>', 0)
                    ->whereColumn(
                        'variants.stock',
                        '>',
                        'variants.low_stock_threshold'
                    );

                break;

            case 'low_stock':

                $query
                    ->where('variants.stock', '>', 0)
                    ->whereColumn(
                        'variants.stock',
                        '<=',
                        'variants.low_stock_threshold'
                    );

                break;

            case 'out_of_stock':

                $query->where('variants.stock', 0);

                break;
        }

        $allowedSorts = [
            'sku',
            'stock',
            'created_at',
            'updated_at',
        ];

        $sort = $filters['sort_by'] ?? 'sku';

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'sku';
        }

        $direction =
            ($filters['sort_direction'] ?? 'asc') === 'desc'
                ? 'desc'
                : 'asc';

        $results = $query
            ->orderBy("variants.{$sort}", $direction)
            ->orderBy('variants.id')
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

    public function show(
        User $administrator,
        int $variantId
    ): object {
        $this->authorize($administrator);

        $record = $this->directory()
            ->where('variants.id', $variantId)
            ->first();

        abort_if(
            !$record,
            404,
            'Inventory record not found.'
        );

        return $record;
    }

    public function options(
        User $administrator
    ): array {
        $this->authorize($administrator);

        return [
            'storefronts' =>
                DB::table('stores')
                    ->select([
                        'id',
                        'name',
                        'status',
                    ])
                    ->orderBy('name')
                    ->get(),

            'stock_statuses' => [
                [
                    'value' => 'in_stock',
                    'label' => 'In Stock',
                ],
                [
                    'value' => 'low_stock',
                    'label' => 'Low Stock',
                ],
                [
                    'value' => 'out_of_stock',
                    'label' => 'Out of Stock',
                ],
            ],
        ];
    }
}
