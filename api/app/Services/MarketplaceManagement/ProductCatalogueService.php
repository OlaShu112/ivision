<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductCatalogueService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions
    ) {
    }

    private function authorize(User $administrator): void
    {
        $this->permissions->authorize(
            $administrator,
            'marketplace.products.view'
        );
    }

    private function query()
    {
        return Product::query()
            ->with([
                'store:id,name,slug,status,business_category_id',
                'brand:id,name',
                'category:id,name,business_category_id',
            ])
            ->withCount([
                'variants',
                'images',
            ])
            ->withSum('variants as total_stock', 'stock')
            ->withMin('variants as minimum_price', 'price')
            ->withMax('variants as maximum_price', 'price');
    }

    public function statistics(User $administrator): array
    {
        $this->authorize($administrator);

        $statistics = [
            'total_products' => Product::query()->count(),

            'active_products' => Product::query()
                ->where('is_active', true)
                ->count(),

            'inactive_products' => Product::query()
                ->where('is_active', false)
                ->count(),

            'featured_products' => Product::query()
                ->where('is_featured', true)
                ->count(),

            'total_variants' => DB::table(
                'product_variants'
            )->count(),

            'total_stock_units' => (int) DB::table(
                'product_variants'
            )->sum('stock'),

            'low_stock_variants' => DB::table(
                'product_variants'
            )
                ->where('stock', '>', 0)
                ->whereColumn(
                    'stock',
                    '<=',
                    'low_stock_threshold'
                )
                ->count(),

            'out_of_stock_variants' => DB::table(
                'product_variants'
            )
                ->where('stock', '<=', 0)
                ->count(),
        ];

        foreach ([
            'unreviewed',
            'pending',
            'approved',
            'rejected',
            'suspended',
            'archived',
        ] as $status) {

            $statistics[$status . '_products'] =
                Product::query()
                    ->where('approval_status', $status)
                    ->count();
        }

        $statistics['generated_at'] =
            now()->toISOString();

        return $statistics;
    }

    public function index(
        User $administrator,
        array $filters = []
    ): array {
        $this->authorize($administrator);

        $query = $this->query();

        if (!empty($filters['search'])) {

            $search = trim($filters['search']);

            $query->where(function ($query) use ($search) {

                $query
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%")

                    ->orWhereHas(
                        'variants',
                        fn ($variant) =>
                            $variant->where(
                                'sku',
                                'ilike',
                                "%{$search}%"
                            )
                    )

                    ->orWhereHas(
                        'store',
                        fn ($store) =>
                            $store->where(
                                'name',
                                'ilike',
                                "%{$search}%"
                            )
                    );
            });
        }

        foreach ([
            'store_id',
            'category_id',
            'brand_id',
            'approval_status',
        ] as $field) {

            if (!empty($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        if (!empty($filters['business_category_id'])) {

            $query->whereHas(
                'store',
                fn ($store) => $store->where(
                    'business_category_id',
                    $filters['business_category_id']
                )
            );
        }

        if (!empty($filters['publication_status'])) {

            $query->where(
                'is_active',
                $filters['publication_status'] === 'active'
            );
        }

        switch ($filters['stock_status'] ?? null) {

            case 'in_stock':
                $query->whereHas(
                    'variants',
                    fn ($variant) =>
                        $variant->where('stock', '>', 0)
                );
                break;

            case 'low_stock':
                $query->whereHas(
                    'variants',
                    fn ($variant) => $variant
                        ->where('stock', '>', 0)
                        ->whereColumn(
                            'stock',
                            '<=',
                            'low_stock_threshold'
                        )
                );
                break;

            case 'out_of_stock':
                $query->has('variants')
                    ->whereDoesntHave(
                        'variants',
                        fn ($variant) =>
                            $variant->where('stock', '>', 0)
                    );
                break;

            case 'no_variants':
                $query->doesntHave('variants');
                break;
        }

        $sort = $filters['sort_by'] ?? 'created_at';

        if (!in_array($sort, [
            'id',
            'name',
            'created_at',
            'updated_at',
        ], true)) {
            $sort = 'created_at';
        }

        $direction =
            ($filters['sort_direction'] ?? 'desc') === 'asc'
                ? 'asc'
                : 'desc';

        $products = $query
            ->orderBy($sort, $direction)
            ->orderBy('id', $direction)
            ->paginate(
                min(
                    100,
                    max(1, (int) ($filters['per_page'] ?? 25))
                )
            );

        return [
            'products' => collect($products->items())
                ->map(fn (Product $product) => $this->present($product))
                ->all(),

            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ],
        ];
    }

    private function present(Product $product): array
    {
        return $product->makeHidden([
            'approved_by',
            'rejected_by',
            'suspended_by',
            'archived_by',
            'rejection_reason',
            'suspension_reason',
        ])->toArray();
    }

    public function show(
        User $administrator,
        int $id
    ): array {
        $this->authorize($administrator);

        $product = $this->query()
            ->with([
                'variants',
                'images',
            ])
            ->findOrFail($id);

        return [
            'product' => $this->present($product),

            'capabilities' => $this->capabilities(
                $administrator
            ),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function capabilities(
        User $administrator
    ): array {
        $this->authorize($administrator);

        $capabilities = [
            'can_view' => true,
        ];

        foreach ([
            'create',
            'update',
            'approve',
            'reject',
            'suspend',
            'reactivate',
            'archive',
        ] as $operation) {

            $capabilities['can_' . $operation] =
                $this->permissions->has(
                    $administrator,
                    'marketplace.products.' . $operation
                );
        }

        return $capabilities;
    }

    public function options(User $administrator): array
    {
        $this->authorize($administrator);

        return [
            'storefronts' => DB::table('stores')
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'status',
                    'business_category_id',
                    'brand_id',
                    'type',
                ]),

            'business_categories' => DB::table(
                'business_categories'
            )
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'is_active',
                ]),

            'categories' => DB::table('categories')
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'business_category_id',
                    'type',
                ]),

            'brands' => DB::table('brands')
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                ]),
        ];
    }
}
