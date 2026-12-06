<?php

namespace App\Services\MarketplaceManagement;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StorefrontManagementService
{
    /*
    |--------------------------------------------------------------------------
    | Storefront Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(): array
    {
        $stores = DB::table('stores');

        return [
            'total_storefronts' =>
                (clone $stores)->count(),

            'active_storefronts' =>
                (clone $stores)
                    ->where('status', 'active')
                    ->count(),

            'pending_storefronts' =>
                (clone $stores)
                    ->where('status', 'pending')
                    ->count(),

            'suspended_storefronts' =>
                (clone $stores)
                    ->where('status', 'suspended')
                    ->count(),

            'rejected_storefronts' =>
                (clone $stores)
                    ->where('status', 'rejected')
                    ->count(),

            'main_storefronts' =>
                (clone $stores)
                    ->where('is_main', true)
                    ->count(),

            'payment_enabled_storefronts' =>
                (clone $stores)
                    ->whereExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('seller_accounts')
                            ->whereColumn(
                                'seller_accounts.store_id',
                                'stores.id'
                            )
                            ->where('charges_enabled', true);
                    })
                    ->count(),

            'registered_today' =>
                (clone $stores)
                    ->whereDate('created_at', today())
                    ->count(),

            'registered_this_month' =>
                (clone $stores)
                    ->whereBetween('created_at', [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ])
                    ->count(),

            'generated_at' =>
                now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Base Query
    |--------------------------------------------------------------------------
    */

    private function baseQuery(): Builder
    {
        return DB::table('stores')

            ->leftJoin(
                'users',
                'users.id',
                '=',
                'stores.user_id'
            )

            ->leftJoin(
                'business_categories',
                'business_categories.id',
                '=',
                'stores.business_category_id'
            )

            ->leftJoin(
                'brands',
                'brands.id',
                '=',
                'stores.brand_id'
            )

            ->select([
                'stores.id',
                'stores.user_id',
                'stores.brand_id',
                'stores.business_category_id',
                'stores.name',
                'stores.slug',
                'stores.type',
                'stores.tagline',
                'stores.logo',
                'stores.accent',
                'stores.is_main',
                'stores.status',
                'stores.status_version',
                'stores.created_at',
                'stores.updated_at',
                'stores.approved_at',
                'stores.rejected_at',
                'stores.suspended_at',

                'users.name as owner_name',
                'users.email as owner_email',

                'business_categories.name as business_category_name',

                'brands.name as brand_name',
            ])

            ->selectSub(
                DB::table('products')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'products.store_id',
                        'stores.id'
                    ),
                'products_count'
            )

            ->selectSub(
                DB::table('orders')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'orders.store_id',
                        'stores.id'
                    ),
                'orders_count'
            )

            ->selectSub(
                DB::table('seller_accounts')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    )
                    ->where('charges_enabled', true),
                'payment_enabled'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Directory
    |--------------------------------------------------------------------------
    */

    public function index(array $filters = []): array
    {
        $query = $this->baseQuery();

        if (! empty($filters['search'])) {

            $search = '%' . trim($filters['search']) . '%';

            $query->where(function ($builder) use ($search) {

                $builder
                    ->where('stores.name', 'like', $search)
                    ->orWhere('stores.slug', 'like', $search)
                    ->orWhere('users.name', 'like', $search)
                    ->orWhere('users.email', 'like', $search)
                    ->orWhere('brands.name', 'like', $search)
                    ->orWhere(
                        'business_categories.name',
                        'like',
                        $search
                    );
            });
        }

        if (! empty($filters['status'])) {

            $query->where(
                'stores.status',
                $filters['status']
            );
        }

        if (! empty($filters['business_category_id'])) {

            $query->where(
                'stores.business_category_id',
                $filters['business_category_id']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Stripe Connect Payment Readiness
        |--------------------------------------------------------------------------
        */

        $paymentStatus = $filters['payment_status'] ?? null;

        if ($paymentStatus === 'enabled') {

            $query->whereExists(function ($builder) {

                $builder->selectRaw('1')
                    ->from('seller_accounts')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    )
                    ->where('charges_enabled', true);
            });
        }

        if ($paymentStatus === 'disabled') {

            $query->whereExists(function ($builder) {

                $builder->selectRaw('1')
                    ->from('seller_accounts')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    );
            });

            $query->whereNotExists(function ($builder) {

                $builder->selectRaw('1')
                    ->from('seller_accounts')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    )
                    ->where('charges_enabled', true);
            });
        }

        if ($paymentStatus === 'not_configured') {

            $query->whereNotExists(function ($builder) {

                $builder->selectRaw('1')
                    ->from('seller_accounts')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    );
            });
        }

        if (! empty($filters['date_from'])) {

            $query->whereDate(
                'stores.created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (! empty($filters['date_to'])) {

            $query->whereDate(
                'stores.created_at',
                '<=',
                $filters['date_to']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Safe Sorting
        |--------------------------------------------------------------------------
        */

        $allowedSortColumns = [
            'id',
            'name',
            'status',
            'created_at',
            'updated_at',
        ];

        $sortBy = $filters['sort_by'] ?? 'created_at';

        if (! in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'created_at';
        }

        $direction = ($filters['sort_direction'] ?? 'desc')
            === 'asc'
                ? 'asc'
                : 'desc';

        $query->orderBy(
            'stores.' . $sortBy,
            $direction
        );

        if ($sortBy !== 'id') {
            $query->orderBy('stores.id', $direction);
        }

        $perPage = min(
            100,
            max(1, (int) ($filters['per_page'] ?? 25))
        );

        $page = max(
            1,
            (int) ($filters['page'] ?? 1)
        );

        $result = $query->paginate(
            $perPage,
            ['*'],
            'page',
            $page
        );

        return [
            'storefronts' => $result->items(),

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

    /*
    |--------------------------------------------------------------------------
    | Individual Storefront Details
    |--------------------------------------------------------------------------
    */

    public function show(int $storeId): array
    {
        $store = $this->baseQuery()
            ->where('stores.id', $storeId)
            ->first();

        abort_unless(
            $store,
            404,
            'Storefront not found.'
        );

        return [
            'storefront' => $store,

            'statistics' => [
                'products' =>
                    DB::table('products')
                        ->where('store_id', $storeId)
                        ->count(),

                'active_products' =>
                    DB::table('products')
                        ->where('store_id', $storeId)
                        ->where('is_active', true)
                        ->count(),

                'orders' =>
                    DB::table('orders')
                        ->where('store_id', $storeId)
                        ->count(),

                'paid_orders' =>
                    DB::table('orders')
                        ->where('store_id', $storeId)
                        ->whereNotNull('paid_at')
                        ->count(),

                'domains' =>
                    DB::table('store_domains')
                        ->where('store_id', $storeId)
                        ->count(),
            ],

            'payment_account' =>
                DB::table('seller_accounts')
                    ->where('store_id', $storeId)
                    ->first([
                        'status',
                        'currency',
                        'charges_enabled',
                        'payouts_enabled',
                        'details_submitted',
                        'onboarded_at',
                    ]),

            'domains' =>
                DB::table('store_domains')
                    ->where('store_id', $storeId)
                    ->orderByDesc('is_primary')
                    ->orderBy('id')
                    ->get([
                        'id',
                        'domain',
                        'status',
                        'ssl_status',
                        'is_primary',
                        'verified_at',
                        'ssl_expires_at',
                    ])
                    ->toArray(),

            'subscription' =>
                DB::table('store_subscriptions')
                    ->where('store_id', $storeId)
                    ->orderByDesc('id')
                    ->first([
                        'id',
                        'subscription_plan_id',
                        'status',
                        'billing_interval',
                        'trial_ends_at',
                        'current_period_start',
                        'current_period_end',
                        'cancel_at_period_end',
                        'cancelled_at',
                        'pricing_currency',
                    ]),

            'generated_at' =>
                now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Business Category Filter Options
    |--------------------------------------------------------------------------
    */

    public function categories(): array
    {
        return DB::table('business_categories')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'is_active',
            ])
            ->toArray();
    }
}
