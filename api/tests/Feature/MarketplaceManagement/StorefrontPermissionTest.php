<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;

class StorefrontPermissionTest extends MarketplaceTestCase
{
    private const URL = '/api/admin/marketplace/storefronts';

    public function test_guest_cannot_access_storefronts(): void
    {
        $this->getJson(self::URL)
            ->assertUnauthorized();
    }

    public function test_customer_cannot_access_storefronts(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_administrator_requires_view_permission(): void
    {
        $admin = $this->administrator();

        $this->authenticate($admin);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_overview_permission_does_not_grant_storefront_access(): void
    {
        $admin = $this->administrator([
            'marketplace.overview.view',
        ]);

        $this->authenticate($admin);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_all_read_endpoints_require_permission(): void
    {
        $admin = $this->administrator();

        $this->authenticate($admin);

        foreach ([
            self::URL,
            self::URL . '/statistics',
            self::URL . '/categories',
            self::URL . '/1',
        ] as $endpoint) {

            $this->getJson($endpoint)
                ->assertForbidden();
        }
    }

    public function test_view_permission_does_not_grant_creation(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.view',
        ]);

        $this->authenticate($admin);

        $this->postJson(self::URL, [])
            ->assertForbidden();

        $this->getJson(self::URL . '/eligible-owners')
            ->assertForbidden();
    }

    public function test_view_permission_does_not_grant_update(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.view',
        ]);

        $this->authenticate($admin);

        $this->patchJson(
            self::URL . '/1',
            [
                'tagline' => 'Unauthorised update',
            ]
        )
            ->assertForbidden();
    }

    public function test_view_permission_does_not_grant_lifecycle_access(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.view',
        ]);

        $this->authenticate($admin);

        foreach ([
            'approve',
            'reject',
            'suspend',
            'reactivate',
        ] as $operation) {

            $this->postJson(
                self::URL . "/1/{$operation}",
                [
                    'status_version' => 0,
                    'reason' => 'Permission isolation test.',
                ]
            )
                ->assertForbidden();
        }
    }

    public function test_creation_permission_does_not_grant_approval(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.create',
        ]);

        $this->authenticate($admin);

        $this->postJson(
            self::URL . '/1/approve',
            [
                'status_version' => 0,
            ]
        )
            ->assertForbidden();
    }

    public function test_approval_permission_does_not_grant_suspension(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.approve',
        ]);

        $this->authenticate($admin);

        $this->postJson(
            self::URL . '/1/suspend',
            [
                'status_version' => 0,
                'reason' => 'Permission isolation test.',
            ]
        )
            ->assertForbidden();
    }

    public function test_expired_storefront_permission_is_denied(): void
    {
        $admin = $this->administrator();

        $this->grantPermission(
            $admin,
            'marketplace.stores.view',
            [
                'expires_at' => now()->subMinute(),
            ]
        );

        $this->authenticate($admin);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_disabled_marketplace_blocks_storefront_access(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.view',
        ]);

        $this->authenticate($admin);

        config([
            'marketplace.enabled' => false,
        ]);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_creation_permission_allows_eligible_owner_search(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.create',
        ]);

        $this->authenticate($admin);

        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->getJson(
            self::URL . '/eligible-owners?' .
            http_build_query([
                'search' => $owner->email,
            ])
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'id' => $owner->id,
                'email' => $owner->email,
            ]);
    }

    public function test_creation_requires_valid_data(): void
    {
        $admin = $this->administrator([
            'marketplace.stores.create',
        ]);

        $this->authenticate($admin);

        $this->postJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'user_id',
                'name',
                'business_category_id',
                'payment_mode',
            ]);
    }
}
