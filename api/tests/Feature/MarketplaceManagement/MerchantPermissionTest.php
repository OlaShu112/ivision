<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;

class MerchantPermissionTest extends MarketplaceTestCase
{
    private const MERCHANT_URL =
        '/api/admin/marketplace/merchants';

    private const VIEW_PERMISSION =
        'marketplace.merchants.view';

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_merchant_directory(): void
    {
        $this->getJson(self::MERCHANT_URL)
            ->assertUnauthorized();
    }

    public function test_customer_cannot_access_merchant_directory(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Permissions
    |--------------------------------------------------------------------------
    */

    public function test_administrator_without_merchant_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    public function test_overview_permission_does_not_grant_merchant_access(): void
    {
        $administrator = $this->administrator([
            'marketplace.overview.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    public function test_storefront_permission_does_not_grant_merchant_access(): void
    {
        $administrator = $this->administrator([
            'marketplace.stores.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    public function test_activity_permission_does_not_grant_merchant_access(): void
    {
        $administrator = $this->administrator([
            'marketplace.activity.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    public function test_merchant_update_permission_does_not_grant_view_access(): void
    {
        $administrator = $this->administrator([
            'marketplace.merchants.update',
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Authorised Merchant Access
    |--------------------------------------------------------------------------
    */

    public function test_administrator_with_merchant_view_permission_can_access_directory(): void
    {
        $administrator = $this->administrator([
            self::VIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_merchant_statistics_require_permission(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::MERCHANT_URL . '/statistics'
        )->assertForbidden();
    }

    public function test_merchant_categories_require_permission(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::MERCHANT_URL . '/categories'
        )->assertForbidden();
    }

    public function test_merchant_profiles_require_permission(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::MERCHANT_URL . '/1'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Expiration
    |--------------------------------------------------------------------------
    */

    public function test_expired_merchant_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->grantPermission(
            $administrator,
            self::VIEW_PERMISSION,
            [
                'granted_at' => now()->subDays(2),
                'expires_at' => now()->subDay(),
            ]
        );

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    public function test_future_merchant_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->grantPermission(
            $administrator,
            self::VIEW_PERMISSION,
            [
                'granted_at' => now()->addDay(),
            ]
        );

        $this->authenticate($administrator);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Account Protection
    |--------------------------------------------------------------------------
    */

    public function test_customer_with_merchant_permission_is_still_denied(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->grantPermission(
            $customer,
            self::VIEW_PERMISSION
        );

        $this->authenticate($customer);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Marketplace Feature Control
    |--------------------------------------------------------------------------
    */

    public function test_merchant_access_is_denied_when_marketplace_is_disabled(): void
    {
        $administrator = $this->administrator([
            self::VIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        config([
            'marketplace.enabled' => false,
        ]);

        $this->getJson(self::MERCHANT_URL)
            ->assertForbidden();
    }
}
