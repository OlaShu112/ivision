<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use App\Services\MarketplaceManagement\MarketplacePermissionService;

class MarketplacePermissionTest extends MarketplaceTestCase
{
    /*
    |--------------------------------------------------------------------------
    | Guest Access
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_marketplace(): void
    {
        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertUnauthorized();
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Access
    |--------------------------------------------------------------------------
    */

    public function test_customer_cannot_access_marketplace(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Without Permission
    |--------------------------------------------------------------------------
    */

    public function test_administrator_without_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Authorised Administrator
    |--------------------------------------------------------------------------
    */

    public function test_authorised_administrator_can_access_marketplace(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'storefronts',
                    'merchants',
                    'products',
                    'inventory',
                    'categories',
                    'orders',
                    'generated_at',
                ],
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Expired Permission
    |--------------------------------------------------------------------------
    */

    public function test_expired_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->grantPermission(
            $administrator,
            self::OVERVIEW_PERMISSION,
            [
                'granted_at' => now()->subDays(2),

                'expires_at' => now()->subDay(),
            ]
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Future-Dated Permission
    |--------------------------------------------------------------------------
    */

    public function test_future_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->grantPermission(
            $administrator,
            self::OVERVIEW_PERMISSION,
            [
                'granted_at' => now()->addDay(),
            ]
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Unrelated Marketplace Permission
    |--------------------------------------------------------------------------
    */

    public function test_unrelated_permission_does_not_grant_overview_access(): void
    {
        $administrator = $this->administrator([
            'marketplace.products.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Unknown Permission
    |--------------------------------------------------------------------------
    */

    public function test_unknown_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $service = app(
            MarketplacePermissionService::class
        );

        $this->assertFalse(
            $service->hasPermission(
                $administrator,
                'marketplace.invalid.permission'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Marketplace Feature Disabled
    |--------------------------------------------------------------------------
    */

    public function test_disabled_marketplace_denies_authorised_administrator(): void
    {
        config([
            'marketplace.enabled' => false,
        ]);

        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Non-Administrator With Permission
    |--------------------------------------------------------------------------
    */

    public function test_customer_with_permission_is_still_denied(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->grantPermission(
            $customer,
            self::OVERVIEW_PERMISSION
        );

        $this->authenticate($customer);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Empty Permission Requirements
    |--------------------------------------------------------------------------
    */

    public function test_empty_permission_requirements_are_denied(): void
    {
        $administrator = $this->administrator([
            self::OVERVIEW_PERMISSION,
        ]);

        $service = app(
            MarketplacePermissionService::class
        );

        $this->assertFalse(
            $service->hasAll($administrator, [])
        );

        $this->assertFalse(
            $service->hasAny($administrator, [])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Super Administrator Without Explicit Permission
    |--------------------------------------------------------------------------
    */

    public function test_super_administrator_requires_explicit_permission(): void
    {
        $administrator = $this->administrator();

        config([
            'platform_administration.super_administrator_ids' => [
                $administrator->id,
            ],
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }
}
