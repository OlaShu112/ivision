<?php

namespace Tests\Feature\MarketplaceManagement;

use Illuminate\Support\Facades\DB;

class MarketplaceOverviewTest extends MarketplaceTestCase
{
    /*
    |--------------------------------------------------------------------------
    | Storefront Statistics
    |--------------------------------------------------------------------------
    */

    public function test_overview_returns_correct_storefront_statistics(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()

            ->assertJsonPath(
                'data.storefronts.total',
                DB::table('stores')->count()
            )

            ->assertJsonPath(
                'data.storefronts.active',
                DB::table('stores')
                    ->where('status', 'active')
                    ->count()
            )

            ->assertJsonPath(
                'data.storefronts.pending',
                DB::table('stores')
                    ->where('status', 'pending')
                    ->count()
            )

            ->assertJsonPath(
                'data.storefronts.suspended',
                DB::table('stores')
                    ->where('status', 'suspended')
                    ->count()
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Product Statistics
    |--------------------------------------------------------------------------
    */

    public function test_overview_returns_correct_product_statistics(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()

            ->assertJsonPath(
                'data.products.total',
                DB::table('products')->count()
            )

            ->assertJsonPath(
                'data.products.active',
                DB::table('products')
                    ->where('is_active', true)
                    ->count()
            )

            ->assertJsonPath(
                'data.products.inactive',
                DB::table('products')
                    ->where('is_active', false)
                    ->count()
            )

            ->assertJsonPath(
                'data.products.variants',
                DB::table('product_variants')->count()
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Category Statistics
    |--------------------------------------------------------------------------
    */

    public function test_overview_returns_correct_category_statistics(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()

            ->assertJsonPath(
                'data.categories.business_categories',
                DB::table('business_categories')->count()
            )

            ->assertJsonPath(
                'data.categories.product_categories',
                DB::table('categories')->count()
            )

            ->assertJsonPath(
                'data.categories.brands',
                DB::table('brands')->count()
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Order Statistics
    |--------------------------------------------------------------------------
    */

    public function test_overview_returns_correct_order_statistics(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()

            ->assertJsonPath(
                'data.orders.total',
                DB::table('orders')->count()
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Statistics
    |--------------------------------------------------------------------------
    */

    public function test_overview_returns_correct_merchant_statistics(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()

            ->assertJsonPath(
                'data.merchants.registered_store_owners',
                DB::table('stores')
                    ->whereNotNull('user_id')
                    ->distinct()
                    ->count('user_id')
            )

            ->assertJsonPath(
                'data.merchants.payment_accounts',
                DB::table('seller_accounts')->count()
            );
    }
}
