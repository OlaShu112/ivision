<?php

namespace Tests\Feature\MarketplaceManagement;

class InventoryPermissionTest extends MarketplaceTestCase
{
    private const ENDPOINT =
        '/api/admin/marketplace/inventory';

    public function test_guest_cannot_view_inventory(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertUnauthorized();
    }

    public function test_administrator_requires_inventory_permission(): void
    {
        $this->authenticate(
            $this->administrator([])
        );

        $this->getJson(self::ENDPOINT)
            ->assertForbidden();
    }

    public function test_authorised_administrator_can_view_inventory(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.inventory.view',
            ])
        );

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'records',
                    'pagination',
                ],
            ]);
    }

    public function test_inventory_statistics_are_available(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.inventory.view',
            ])
        );

        $this->getJson(self::ENDPOINT . '/statistics')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_variants',
                    'total_stock_units',
                    'in_stock_variants',
                    'low_stock_variants',
                    'out_of_stock_variants',
                    'inventory_movements',
                ],
            ]);
    }

    public function test_invalid_stock_filter_is_rejected(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.inventory.view',
            ])
        );

        $this->getJson(
            self::ENDPOINT . '?stock_status=invalid'
        )->assertUnprocessable();
    }

    public function test_inventory_view_does_not_grant_history_access(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.inventory.view',
            ])
        );

        $this->getJson(self::ENDPOINT . '/movements')
            ->assertForbidden();
    }

    public function test_authorised_administrator_can_view_movements(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.inventory.view',
                'marketplace.inventory.history',
            ])
        );

        $this->getJson(self::ENDPOINT . '/movements')
            ->assertOk();
    }

    public function test_missing_inventory_record_returns_not_found(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.inventory.view',
            ])
        );

        $this->getJson(self::ENDPOINT . '/999999999')
            ->assertNotFound();
    }
}
