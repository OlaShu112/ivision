<?php

namespace App\Services\MarketplaceManagement;

use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantManagementService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    private function authorize(User $administrator): void
    {
        $this->permissions->authorize(
            $administrator,
            'marketplace.variants.view'
        );
    }

    private function query()
    {
        return ProductVariant::query()
            ->with([
                'product:id,name,store_id,approval_status,approval_version',
                'product.store:id,name,status',
            ]);
    }

    public function statistics(
        User $administrator
    ): array {
        $this->authorize($administrator);

        return [
            'total_variants' =>
                ProductVariant::query()->count(),

            'products_with_variants' =>
                ProductVariant::query()
                    ->distinct()
                    ->count('product_id'),

            'total_stock_units' =>
                ProductVariant::query()->sum('stock'),

            'in_stock_variants' =>
                ProductVariant::query()
                    ->where('stock', '>', 0)
                    ->count(),

            'low_stock_variants' =>
                ProductVariant::query()
                    ->where('stock', '>', 0)
                    ->whereColumn(
                        'stock',
                        '<=',
                        'low_stock_threshold'
                    )
                    ->count(),

            'out_of_stock_variants' =>
                ProductVariant::query()
                    ->where('stock', 0)
                    ->count(),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function index(
        User $administrator,
        array $filters
    ): array {
        $this->authorize($administrator);

        $query = $this->query();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($builder) use ($search) {
                $builder->where(
                    'sku',
                    'like',
                    "%{$search}%"
                )->orWhere(
                    'size_label',
                    'like',
                    "%{$search}%"
                )->orWhereHas(
                    'product',
                    fn ($product) => $product->where(
                        'name',
                        'like',
                        "%{$search}%"
                    )
                );
            });
        }

        if (!empty($filters['product_id'])) {
            $query->where(
                'product_id',
                $filters['product_id']
            );
        }

        if (!empty($filters['store_id'])) {
            $query->whereHas(
                'product',
                fn ($product) => $product->where(
                    'store_id',
                    $filters['store_id']
                )
            );
        }

        switch ($filters['stock_status'] ?? null) {
            case 'in_stock':
                $query->where('stock', '>', 0)
                    ->whereColumn(
                        'stock',
                        '>',
                        'low_stock_threshold'
                    );
                break;

            case 'low_stock':
                $query->where('stock', '>', 0)
                    ->whereColumn(
                        'stock',
                        '<=',
                        'low_stock_threshold'
                    );
                break;

            case 'out_of_stock':
                $query->where('stock', 0);
                break;
        }

        $allowed = [
            'sku',
            'price',
            'stock',
            'created_at',
            'updated_at',
        ];

        $sort = $filters['sort_by'] ?? 'sku';

        if (!in_array($sort, $allowed, true)) {
            $sort = 'sku';
        }

        $direction =
            ($filters['sort_direction'] ?? 'asc') === 'desc'
                ? 'desc'
                : 'asc';

        $results = $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(
                min(100, (int) ($filters['per_page'] ?? 25))
            );

        return [
            'records' => $results->items(),

            'pagination' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
            ],
        ];
    }

    public function show(
        User $administrator,
        int $variantId
    ): ProductVariant {
        $this->authorize($administrator);

        return $this->query()
            ->findOrFail($variantId);
    }
}
