<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommerceDirectoryService
{
    public function __construct(
        private MarketplacePermissionService $permissions
    ) {}

    private const MODULES = [
        'pricing' => [
            'table' => 'product_variants',
            'permission' => 'marketplace.pricing.view',
            'columns' => [
                'id', 'product_id', 'sku',
                'size_label', 'size_ml', 'price',
                'stock', 'updated_at',
            ],
            'search' => ['sku', 'size_label'],
        ],

        'promotions' => [
            'table' => 'coupons',
            'permission' => 'marketplace.promotions.view',
            'columns' => [
                'id', 'code', 'type', 'value',
                'min_subtotal', 'usage_limit',
                'used_count', 'expires_at',
                'is_active', 'created_at',
            ],
            'search' => ['code'],
        ],

        'orders' => [
            'table' => 'orders',
            'permission' => 'marketplace.orders.view',
            'columns' => [
                'id', 'number', 'store_id',
                'status', 'payment_status',
                'subtotal', 'discount',
                'shipping', 'total',
                'tracking_number', 'created_at',
            ],
            'search' => ['number', 'tracking_number'],
        ],

        'returns' => [
            'table' => 'order_returns',
            'permission' => 'marketplace.returns.view',
            'columns' => [
                'id', 'order_id', 'store_id',
                'reference', 'status',
                'approved_at', 'received_at',
                'completed_at',
                'created_at', 'updated_at',
            ],
            'search' => [],
        ],

        'refunds' => [
            'table' => 'refunds',
            'permission' => 'marketplace.refunds.view',
            'columns' => [
                'id', 'order_id', 'store_id',
                'reference', 'amount_minor',
                'currency', 'type', 'status',
                'requested_at', 'succeeded_at',
                'created_at',
            ],
            'search' => ['reference'],
        ],

        'reviews' => [
            'table' => 'reviews',
            'permission' => 'marketplace.reviews.view',
            'columns' => [
                'id', 'product_id', 'user_id',
                'rating', 'title', 'body',
                'moderation_status', 'moderation_version',
                'moderated_at', 'moderated_by',
                'created_at', 'updated_at',
            ],
            'search' => ['title', 'body'],
        ],
    ];

    private function configuration(
        User $user,
        string $module
    ): array {
        abort_unless(
            isset(self::MODULES[$module]),
            404
        );

        $config = self::MODULES[$module];

        $this->permissions->authorize(
            $user,
            $config['permission']
        );

        return $config;
    }

    public function index(
        User $user,
        string $module,
        array $filters
    ): array {
        $config = $this->configuration($user, $module);

        $query = DB::table($config['table'])
            ->select($config['columns']);

        $search = trim($filters['search'] ?? '');

        if ($search !== '' && $config['search']) {
            $query->where(function ($query) use (
                $config,
                $search
            ) {
                foreach ($config['search'] as $column) {
                    $query->orWhere(
                        $column,
                        'like',
                        "%{$search}%"
                    );
                }
            });
        }

        if (!empty($filters['status'])) {
            abort_unless(
                in_array('status', $config['columns'], true),
                422,
                'Status filtering is unavailable.'
            );

            $query->where('status', $filters['status']);
        }

        if (!empty($filters['store_id'])) {
            abort_unless(
                in_array('store_id', $config['columns'], true),
                422,
                'Store filtering is unavailable.'
            );

            $query->where('store_id', $filters['store_id']);
        }

        $result = $query
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 25);

        return [
            'records' => $result->items(),
            'pagination' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem(),
            ],
        ];
    }

    public function statistics(
        User $user,
        string $module
    ): array {
        $config = $this->configuration($user, $module);

        $query = DB::table($config['table']);

        $statistics = [
            'total_records' => (clone $query)->count(),
        ];

        if (in_array('status', $config['columns'], true)) {
            $statistics['status_counts'] = (clone $query)
                ->selectRaw('status, COUNT(*) AS total')
                ->groupBy('status')
                ->pluck('total', 'status');
        }

        if ($module === 'pricing') {
            $statistics['minimum_price'] =
                (clone $query)->min('price');

            $statistics['maximum_price'] =
                (clone $query)->max('price');
        }

        if ($module === 'promotions') {
            $statistics['enabled_promotions'] =
                (clone $query)->where('is_active', true)->count();

            $statistics['expired_promotions'] =
                (clone $query)->where('expires_at', '<=', now())->count();
        }

        if ($module === 'reviews') {
            $statistics['average_rating'] = round(
                (float) (clone $query)->avg('rating'),
                2
            );
        }

        $statistics['generated_at'] = now()->toISOString();

        return $statistics;
    }

    public function show(
        User $user,
        string $module,
        int $id
    ): object {
        $config = $this->configuration($user, $module);

        $record = DB::table($config['table'])
            ->select($config['columns'])
            ->where('id', $id)
            ->first();

        abort_unless($record, 404);

        if ($module === 'orders') {
            $record->items = DB::table('order_items')
                ->where('order_id', $id)
                ->get();
        }

        return $record;
    }
}
