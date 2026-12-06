<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\Store;
use App\Models\User;
use App\Models\SellerAccount;
use Illuminate\Support\Str;

class MerchantManagementTest extends MarketplaceTestCase
{
    private const MERCHANT_URL =
        '/api/admin/marketplace/merchants';

    private const VIEW_PERMISSION =
        'marketplace.merchants.view';

    /*
    |--------------------------------------------------------------------------
    | Test Fixtures
    |--------------------------------------------------------------------------
    */

    private function authenticateMerchantAdministrator(): User
    {
        $administrator = $this->administrator([
            self::VIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        return $administrator;
    }

    private function createMerchant(
        array $storeAttributes = [],
        array $userAttributes = []
    ): Store {
        $owner = User::factory()->create(
            array_merge([
                'role' => 'customer',
                'email_verified_at' => now(),
            ], $userAttributes)
        );

        $identifier = Str::lower(Str::random(12));

        return Store::query()->create(
            array_merge([
                'user_id' => $owner->id,
                'name' => "Merchant Business {$identifier}",
                'slug' => "merchant-{$identifier}",
                'type' => 'clothing',
                'tagline' => 'Marketplace merchant test',
                'accent' => '#172033',
                'status' => 'active',
                'status_version' => 0,
                'is_main' => false,
            ], $storeAttributes)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Directory
    |--------------------------------------------------------------------------
    */

    public function test_administrator_can_view_merchant_directory(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant();

        $this->getJson(
            self::MERCHANT_URL .
            '?search=' . urlencode($store->name)
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.merchants.0.id',
                $store->user_id
            )
            ->assertJsonPath(
                'data.merchants.0.store_id',
                $store->id
            )
            ->assertJsonPath(
                'data.merchants.0.business_name',
                $store->name
            );
    }

    public function test_main_storefront_is_excluded_from_directory(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant([
            'is_main' => true,
        ]);

        $this->getJson(
            self::MERCHANT_URL .
            '?search=' . urlencode($store->name)
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0)
            ->assertJsonCount(0, 'data.merchants');
    }

    public function test_customer_without_storefront_is_not_a_merchant(): void
    {
        $this->authenticateMerchantAdministrator();

        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->getJson(
            self::MERCHANT_URL .
            '?search=' . urlencode($customer->email)
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Statistics
    |--------------------------------------------------------------------------
    */

    public function test_merchant_statistics_are_returned(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL . '/statistics'
        )
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'total_merchants',
                    'active_merchants',
                    'pending_merchants',
                    'suspended_merchants',
                    'rejected_merchants',
                    'email_verified_merchants',
                    'email_unverified_merchants',
                    'payment_accounts',
                    'charges_enabled_accounts',
                    'payouts_enabled_accounts',
                    'details_submitted_accounts',
                    'registered_today',
                    'registered_this_month',
                    'generated_at',
                ],
            ]);
    }

    public function test_statistics_count_new_independent_merchants(): void
    {
        $this->authenticateMerchantAdministrator();

        $before = $this->getJson(
            self::MERCHANT_URL . '/statistics'
        )->assertOk()->json('data');

        $this->createMerchant([
            'status' => 'active',
        ]);

        $this->createMerchant([
            'status' => 'pending',
        ]);

        $this->createMerchant([
            'status' => 'suspended',
        ]);

        $this->getJson(
            self::MERCHANT_URL . '/statistics'
        )
            ->assertOk()
            ->assertJsonPath(
                'data.total_merchants',
                $before['total_merchants'] + 3
            )
            ->assertJsonPath(
                'data.active_merchants',
                $before['active_merchants'] + 1
            )
            ->assertJsonPath(
                'data.pending_merchants',
                $before['pending_merchants'] + 1
            )
            ->assertJsonPath(
                'data.suspended_merchants',
                $before['suspended_merchants'] + 1
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Filtering
    |--------------------------------------------------------------------------
    */

    public function test_merchants_can_be_filtered_by_status(): void
    {
        $this->authenticateMerchantAdministrator();

        $prefix = Str::random(12);

        $active = $this->createMerchant([
            'name' => "{$prefix} Active",
            'status' => 'active',
        ]);

        $this->createMerchant([
            'name' => "{$prefix} Pending",
            'status' => 'pending',
        ]);

        $this->getJson(
            self::MERCHANT_URL .
            '?status=active&search=' . urlencode($prefix)
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath(
                'data.merchants.0.id',
                $active->user_id
            );
    }

    public function test_merchants_can_be_filtered_by_email_verification(): void
    {
        $this->authenticateMerchantAdministrator();

        $prefix = Str::random(12);

        $verified = $this->createMerchant([
            'name' => "{$prefix} Verified",
        ]);

        $this->createMerchant(
            [
                'name' => "{$prefix} Unverified",
            ],
            [
                'email_verified_at' => null,
            ]
        );

        $this->getJson(
            self::MERCHANT_URL .
            '?email_verification=verified&search=' .
            urlencode($prefix)
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath(
                'data.merchants.0.id',
                $verified->user_id
            );
    }

    public function test_merchants_without_payment_accounts_can_be_filtered(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant();

        $this->getJson(
            self::MERCHANT_URL .
            '?payment_status=not_configured&search=' .
            urlencode($store->name)
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath(
                'data.merchants.0.id',
                $store->user_id
            );
    }

    public function test_merchants_with_charges_enabled_can_be_filtered(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant();

        SellerAccount::query()->create([
            'store_id' => $store->id,
            'currency' => 'gbp',
            'status' => 'active',
            'charges_enabled' => true,
            'payouts_enabled' => false,
            'details_submitted' => true,
        ]);

        $this->getJson(
            self::MERCHANT_URL .
            '?payment_status=enabled&search=' .
            urlencode($store->name)
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath(
                'data.merchants.0.id',
                $store->user_id
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Pagination
    |--------------------------------------------------------------------------
    */

    public function test_merchant_directory_supports_pagination(): void
    {
        $this->authenticateMerchantAdministrator();

        $prefix = Str::random(12);

        for ($i = 1; $i <= 3; $i++) {
            $this->createMerchant([
                'name' => "{$prefix} Merchant {$i}",
            ]);
        }

        $this->getJson(
            self::MERCHANT_URL .
            '?per_page=2&page=1&search=' .
            urlencode($prefix)
        )
            ->assertOk()
            ->assertJsonCount(2, 'data.merchants')
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.pagination.last_page', 2)
            ->assertJsonPath('data.pagination.per_page', 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Profiles
    |--------------------------------------------------------------------------
    */

    public function test_administrator_can_view_merchant_profile(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant();

        $this->getJson(
            self::MERCHANT_URL . '/' . $store->user_id
        )
            ->assertOk()
            ->assertJsonPath(
                'data.merchant.id',
                $store->user_id
            )
            ->assertJsonPath(
                'data.merchant.store_id',
                $store->id
            )
            ->assertJsonPath(
                'data.verification.email_verified',
                true
            )
            ->assertJsonPath(
                'data.verification.independent_verification_available',
                false
            )
            ->assertJsonStructure([
                'data' => [
                    'merchant',
                    'verification',
                    'payment_account',
                    'payment_settings',
                    'performance' => [
                        'total_products',
                        'active_products',
                        'total_orders',
                        'paid_orders',
                        'orders_this_month',
                    ],
                    'generated_at',
                ],
            ]);
    }

    public function test_main_storefront_owner_is_not_an_independent_merchant(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant([
            'is_main' => true,
        ]);

        $this->getJson(
            self::MERCHANT_URL . '/' . $store->user_id
        )->assertNotFound();
    }

    public function test_nonexistent_merchant_returns_not_found(): void
    {
        $this->authenticateMerchantAdministrator();

        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->getJson(
            self::MERCHANT_URL . '/' . $customer->id
        )->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Sensitive Information Protection
    |--------------------------------------------------------------------------
    */

    public function test_merchant_profile_does_not_expose_sensitive_credentials(): void
    {
        $this->authenticateMerchantAdministrator();

        $store = $this->createMerchant();

        SellerAccount::query()->create([
            'store_id' => $store->id,
            'stripe_account_id' => 'acct_test_' . Str::random(16),
            'currency' => 'gbp',
            'status' => 'active',
            'charges_enabled' => true,
            'payouts_enabled' => true,
            'details_submitted' => true,
        ]);

        $response = $this->getJson(
            self::MERCHANT_URL . '/' . $store->user_id
        )->assertOk();

        $merchant = $response->json('data.merchant');
        $account = $response->json('data.payment_account');

        $this->assertIsArray($merchant);
        $this->assertIsArray($account);

        $this->assertArrayNotHasKey(
            'password',
            $merchant
        );

        $this->assertArrayNotHasKey(
            'remember_token',
            $merchant
        );

        $this->assertArrayNotHasKey(
            'stripe_account_id',
            $account
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Categories
    |--------------------------------------------------------------------------
    */

    public function test_merchant_business_categories_are_available(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL . '/categories'
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Request Validation
    |--------------------------------------------------------------------------
    */

    public function test_invalid_merchant_status_is_rejected(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL . '?status=invalid'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL . '?sort_by=password'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_excessive_page_size_is_rejected(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL . '?per_page=500'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL .
            '?date_from=2026-12-31&date_to=2026-12-01'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);
    }

    public function test_date_to_can_be_used_without_date_from(): void
    {
        $this->authenticateMerchantAdministrator();

        $this->getJson(
            self::MERCHANT_URL . '?date_to=2026-12-31'
        )->assertOk();
    }
}
