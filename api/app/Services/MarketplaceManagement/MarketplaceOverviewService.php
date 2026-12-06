<?php

namespace App\Services\MarketplaceManagement;

use Illuminate\Support\Facades\DB;

class MarketplaceOverviewService
{
    /*
    |--------------------------------------------------------------------------
    | Marketplace Overview
    |--------------------------------------------------------------------------
    */

    public function overview(): array
    {
        return [
            'storefronts' => $this->storefrontStatistics(),

            'merchants' => $this->merchantStatistics(),

            'products' => $this->productStatistics(),

            'inventory' => $this->inventoryStatistics(),

            'categories' => $this->categoryStatistics(),

            'orders' => $this->orderStatistics(),

            'generated_at' => now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Statistics
    |--------------------------------------------------------------------------
    */

    private function storefrontStatistics(): array
    {
        return [
            'total' => DB::table('stores')->count(),

            'active' => DB::table('stores')
                ->where('status', 'active')
                ->count(),

            'pending' => DB::table('stores')
                ->where('status', 'pending')
                ->count(),

            'suspended' => DB::table('stores')
                ->where('status', 'suspended')
                ->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Statistics
    |--------------------------------------------------------------------------
    */

    private function merchantStatistics(): array
    {
        return [
            'registered_store_owners' => DB::table('stores')
                ->whereNotNull('user_id')
                ->distinct()
                ->count('user_id'),

            'active_store_owners' => DB::table('stores')
                ->where('status', 'active')
                ->whereNotNull('user_id')
                ->distinct()
                ->count('user_id'),

            'payment_accounts' => DB::table('seller_accounts')
                ->count(),

            'charges_enabled' => DB::table('seller_accounts')
                ->where('charges_enabled', true)
                ->count(),

            'payouts_enabled' => DB::table('seller_accounts')
                ->where('payouts_enabled', true)
                ->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Product Statistics
    |--------------------------------------------------------------------------
    */

    private function productStatistics(): array
    {
        return [
            'total' => DB::table('products')->count(),

            'active' => DB::table('products')
                ->where('is_active', true)
                ->count(),

            'inactive' => DB::table('products')
                ->where('is_active', false)
                ->count(),

            'featured' => DB::table('products')
                ->where('is_featured', true)
                ->count(),

            'variants' => DB::table('product_variants')
                ->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Statistics
    |--------------------------------------------------------------------------
    */

    private function inventoryStatistics(): array
    {
        $variants = DB::table('product_variants')
            ->join(
                'products',
                'products.id',
                '=',
                'product_variants.product_id'
            )
            ->join(
                'stores',
                'stores.id',
                '=',
                'products.store_id'
            )
            ->where('products.is_active', true)
            ->where('stores.status', 'active');

        return [
            'total_stock_units' => (int) (clone $variants)
                ->sum('product_variants.stock'),

            'low_stock_variants' => (clone $variants)
                ->where('product_variants.stock', '>', 0)
                ->whereColumn(
                    'product_variants.stock',
                    '<=',
                    'product_variants.low_stock_threshold'
                )
                ->count(),

            'out_of_stock_variants' => (clone $variants)
                ->where('product_variants.stock', '<=', 0)
                ->count(),

            'inventory_movements' => DB::table(
                'inventory_movements'
            )->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Category Statistics
    |--------------------------------------------------------------------------
    */

    private function categoryStatistics(): array
    {
        return [
            'business_categories' => DB::table(
                'business_categories'
            )->count(),

            'active_business_categories' => DB::table(
                'business_categories'
            )
                ->where('is_active', true)
                ->count(),

            'product_categories' => DB::table(
                'categories'
            )->count(),

            'brands' => DB::table('brands')->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Order Statistics
    |--------------------------------------------------------------------------
    */

    private function orderStatistics(): array
    {
        return [
            'total' => DB::table('orders')->count(),

            'today' => DB::table('orders')
                ->whereDate('created_at', today())
                ->count(),

            'this_month' => DB::table('orders')
                ->whereBetween('created_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])
                ->count(),

            'with_payment_date' => DB::table('orders')
                ->whereNotNull('paid_at')
                ->count(),
        ];
    }
}
