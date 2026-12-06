<?php

namespace App\Services\MarketplaceManagement;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MerchantManagementService
{
    /*
    |--------------------------------------------------------------------------
    | Independent Merchant Scope
    |--------------------------------------------------------------------------
    */

    private function merchantScope(): Builder
    {
        return DB::table('users')
            ->join(
                'stores',
                'stores.user_id',
                '=',
                'users.id'
            )
            ->where('stores.is_main', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Directory Query
    |--------------------------------------------------------------------------
    */

    private function baseQuery(): Builder
    {
        return $this->merchantScope()

            ->leftJoin(
                'marketplace_merchant_profiles as merchant_profile',
                'merchant_profile.user_id',
                '=',
                'users.id'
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
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.email_verified_at',

                'merchant_profile.id as merchant_profile_id',
                'merchant_profile.merchant_reference',
                'merchant_profile.legal_business_name',
                'merchant_profile.country_code',
                'merchant_profile.status as merchant_status',
                'merchant_profile.verification_status',
                'merchant_profile.verified_at as merchant_verified_at',
                'merchant_profile.status_version as merchant_status_version',
                'merchant_profile.verification_version',

                'users.created_at as account_created_at',

                'stores.id as store_id',
                'stores.name as business_name',
                'stores.slug as business_slug',
                'stores.type as business_type',
                'stores.status',
                'stores.status_version',
                'stores.business_category_id',
                'stores.created_at',
                'stores.updated_at',
                'stores.approved_at',
                'stores.rejected_at',
                'stores.suspended_at',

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
                    ),
                'payment_accounts_count'
            )

            ->selectSub(
                DB::table('seller_accounts')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    )
                    ->where('charges_enabled', true),
                'charges_enabled'
            )

            ->selectSub(
                DB::table('seller_accounts')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'seller_accounts.store_id',
                        'stores.id'
                    )
                    ->where('payouts_enabled', true),
                'payouts_enabled'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(): array
    {
        $base = $this->merchantScope();

        $profiles = DB::table(
            'marketplace_merchant_profiles as profile'
        )
            ->join(
                'stores',
                'stores.user_id',
                '=',
                'profile.user_id'
            )
            ->where('stores.is_main', false);

        $accounts = DB::table('seller_accounts')
            ->join(
                'stores',
                'stores.id',
                '=',
                'seller_accounts.store_id'
            )
            ->where('stores.is_main', false);

        return [

            'initialised_profiles' => (clone $profiles)
                ->count('profile.id'),

            'operationally_active_merchants' => (clone $profiles)
                ->where('profile.status', 'active')
                ->count('profile.id'),

            'operationally_suspended_merchants' => (clone $profiles)
                ->where('profile.status', 'suspended')
                ->count('profile.id'),

            'verified_merchants' => (clone $profiles)
                ->where('profile.verification_status', 'verified')
                ->count('profile.id'),

            'pending_verification_merchants' => (clone $profiles)
                ->where('profile.verification_status', 'pending')
                ->count('profile.id'),

            'unverified_merchants' => (clone $profiles)
                ->where('profile.verification_status', 'unverified')
                ->count('profile.id'),

            'rejected_verification_merchants' => (clone $profiles)
                ->where('profile.verification_status', 'rejected')
                ->count('profile.id'),

            'total_merchants' => (clone $base)
                ->distinct()
                ->count('users.id'),

            'active_merchants' => (clone $base)
                ->where('stores.status', 'active')
                ->distinct()
                ->count('users.id'),

            'pending_merchants' => (clone $base)
                ->where('stores.status', 'pending')
                ->distinct()
                ->count('users.id'),

            'suspended_merchants' => (clone $base)
                ->where('stores.status', 'suspended')
                ->distinct()
                ->count('users.id'),

            'rejected_merchants' => (clone $base)
                ->where('stores.status', 'rejected')
                ->distinct()
                ->count('users.id'),

            'email_verified_merchants' => (clone $base)
                ->whereNotNull('users.email_verified_at')
                ->distinct()
                ->count('users.id'),

            'email_unverified_merchants' => (clone $base)
                ->whereNull('users.email_verified_at')
                ->distinct()
                ->count('users.id'),

            'payment_accounts' => (clone $accounts)
                ->count('seller_accounts.id'),

            'charges_enabled_accounts' => (clone $accounts)
                ->where(
                    'seller_accounts.charges_enabled',
                    true
                )
                ->count('seller_accounts.id'),

            'payouts_enabled_accounts' => (clone $accounts)
                ->where(
                    'seller_accounts.payouts_enabled',
                    true
                )
                ->count('seller_accounts.id'),

            'details_submitted_accounts' => (clone $accounts)
                ->where(
                    'seller_accounts.details_submitted',
                    true
                )
                ->count('seller_accounts.id'),

            'registered_today' => (clone $base)
                ->whereDate('stores.created_at', today())
                ->distinct()
                ->count('users.id'),

            'registered_this_month' => (clone $base)
                ->whereBetween('stores.created_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])
                ->distinct()
                ->count('users.id'),

            'generated_at' => now()->toIso8601String(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Capability Filtering
    |--------------------------------------------------------------------------
    */

    private function applyCapabilityFilter(
        Builder $query,
        string $column,
        string $status
    ): void {
        if (!in_array($column, [
            'charges_enabled',
            'payouts_enabled',
        ], true)) {
            throw new \InvalidArgumentException(
                'Unsupported payment capability.'
            );
        }

        $accountQuery = function ($subquery) {
            $subquery
                ->selectRaw('1')
                ->from('seller_accounts')
                ->whereColumn(
                    'seller_accounts.store_id',
                    'stores.id'
                );
        };

        $enabledQuery = function ($subquery) use (
            $accountQuery,
            $column
        ) {
            $accountQuery($subquery);

            $subquery->where(
                "seller_accounts.{$column}",
                true
            );
        };

        switch ($status) {

            case 'enabled':
                $query->whereExists($enabledQuery);
                break;

            case 'disabled':
                $query
                    ->whereExists($accountQuery)
                    ->whereNotExists($enabledQuery);
                break;

            case 'not_configured':
                $query->whereNotExists($accountQuery);
                break;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Directory
    |--------------------------------------------------------------------------
    */

    public function index(array $filters = []): array
    {
        $query = $this->baseQuery();

        if (!empty($filters['search'])) {

            $search = trim($filters['search']);

            $query->where(function ($builder) use ($search) {

                $builder
                    ->where(
                        'users.name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'users.email',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'stores.name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'stores.slug',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'brands.name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'merchant_profile.merchant_reference',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'merchant_profile.legal_business_name',
                        'like',
                        "%{$search}%"
                    );

            });
        }

        if (!empty($filters['status'])) {
            $query->where(
                'stores.status',
                $filters['status']
            );
        }

        if (!empty($filters['merchant_status'])) {

            if ($filters['merchant_status'] === 'not_initialised') {

                $query->whereNull('merchant_profile.id');

            } else {

                $query->where(
                    'merchant_profile.status',
                    $filters['merchant_status']
                );

            }
        }

        if (!empty($filters['verification_status'])) {

            if ($filters['verification_status'] === 'not_initialised') {

                $query->whereNull('merchant_profile.id');

            } else {

                $query->where(
                    'merchant_profile.verification_status',
                    $filters['verification_status']
                );

            }
        }

        if (!empty($filters['business_category_id'])) {
            $query->where(
                'stores.business_category_id',
                $filters['business_category_id']
            );
        }

        if (
            ($filters['email_verification'] ?? null)
            === 'verified'
        ) {
            $query->whereNotNull(
                'users.email_verified_at'
            );
        }

        if (
            ($filters['email_verification'] ?? null)
            === 'unverified'
        ) {
            $query->whereNull(
                'users.email_verified_at'
            );
        }

        if (!empty($filters['payment_status'])) {
            $this->applyCapabilityFilter(
                $query,
                'charges_enabled',
                $filters['payment_status']
            );
        }

        if (!empty($filters['payout_status'])) {
            $this->applyCapabilityFilter(
                $query,
                'payouts_enabled',
                $filters['payout_status']
            );
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'stores.created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'stores.created_at',
                '<=',
                $filters['date_to']
            );
        }

        $sortColumns = [
            'id' => 'users.id',
            'name' => 'users.name',
            'email' => 'users.email',
            'business_name' => 'stores.name',
            'status' => 'stores.status',
            'created_at' => 'stores.created_at',
        ];

        $sortBy = $sortColumns[
            $filters['sort_by'] ?? 'created_at'
        ] ?? 'stores.created_at';

        $sortDirection =
            ($filters['sort_direction'] ?? 'desc') === 'asc'
                ? 'asc'
                : 'desc';

        $perPage = max(
            1,
            min(100, (int) ($filters['per_page'] ?? 25))
        );

        $page = max(
            1,
            (int) ($filters['page'] ?? 1)
        );

        $results = $query
            ->orderBy($sortBy, $sortDirection)
            ->orderBy('users.id', 'desc')
            ->paginate(
                $perPage,
                ['*'],
                'page',
                $page
            );

        return [

            'merchants' => $results->items(),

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

    /*
    |--------------------------------------------------------------------------
    | Individual Merchant Profile
    |--------------------------------------------------------------------------
    */

    public function show(int $merchantId): array
    {
        $merchant = $this->baseQuery()
            ->where('users.id', $merchantId)
            ->first();

        abort_unless(
            $merchant,
            404,
            'Merchant not found.'
        );

        $storeId = (int) $merchant->store_id;

        $paymentAccount = DB::table('seller_accounts')
            ->where('store_id', $storeId)
            ->select([
                'id',
                'store_id',
                'currency',
                'status',
                'charges_enabled',
                'payouts_enabled',
                'details_submitted',
                'onboarded_at',
                'created_at',
                'updated_at',
            ])
            ->first();

        $paymentSettings = DB::table(
            'store_payment_settings'
        )
            ->where('store_id', $storeId)
            ->select([
                'payment_mode',
                'provider',
                'status',
                'checkout_enabled',
                'preference_changed_at',
            ])
            ->first();

        $products = DB::table('products')
            ->where('store_id', $storeId);

        $orders = DB::table('orders')
            ->where('store_id', $storeId);

        return [

            'merchant' => $merchant,

            'merchant_profile' => $merchant->merchant_profile_id
                ? app(MerchantProfileService::class)->present(
                    \App\Models\MarketplaceMerchantProfile::findOrFail(
                        $merchant->merchant_profile_id
                    )
                )
                : null,

            'verification' => [

                'email_verified' =>
                    $merchant->email_verified_at !== null,

                'email_verified_at' =>
                    $merchant->email_verified_at,

                'storefront_approved' =>
                    $merchant->approved_at !== null,

                'storefront_approved_at' =>
                    $merchant->approved_at,

                'payment_details_submitted' =>
                    $paymentAccount
                        ? (bool) $paymentAccount->details_submitted
                        : false,

                'independent_verification_available' =>
                    false,

                'merchant_profile_initialised' =>
                    $merchant->merchant_profile_id !== null,

                'merchant_verification_status' =>
                    $merchant->verification_status,

                'merchant_verified_at' =>
                    $merchant->merchant_verified_at,

            ],

            'payment_account' => $paymentAccount,

            'payment_settings' => $paymentSettings,

            'performance' => [

                'total_products' => (clone $products)
                    ->count(),

                'active_products' => (clone $products)
                    ->where('is_active', true)
                    ->count(),

                'total_orders' => (clone $orders)
                    ->count(),

                'paid_orders' => (clone $orders)
                    ->where('payment_status', 'paid')
                    ->count(),

                'orders_this_month' => (clone $orders)
                    ->whereBetween('created_at', [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ])
                    ->count(),

            ],

            'generated_at' => now()->toIso8601String(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Business Categories
    |--------------------------------------------------------------------------
    */

    public function categories(): array
    {
        return DB::table('business_categories')
            ->select([
                'id',
                'name',
                'slug',
                'is_active',
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->all();
    }
}
