<?php

namespace Tests\Feature\MarketplaceManagement;

class InventoryAdjustmentTest extends MarketplaceTestCase
{
    private const ENDPOINT =
        '/api/admin/marketplace/inventory/adjustments';

    private const CAPABILITIES =
        '/api/admin/marketplace/inventory/capabilities';

    private const VIEW =
        'marketplace.inventory.view';

    private const ADJUST =
        'marketplace.inventory.adjust';

    public function test_guest_cannot_adjust_stock(): void
    {
        $this->postJson(self::ENDPOINT, [])
            ->assertUnauthorized();
    }

    public function test_unauthorised_administrator_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertForbidden();
    }

    public function test_read_only_administrator_cannot_adjust_stock(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertForbidden();
    }

    public function test_adjustment_capability_is_disabled_by_feature_flag(): void
    {
        config([
            'marketplace.inventory_adjustments_enabled' => false,
        ]);

        $administrator = $this->administrator([
            self::VIEW,
            self::ADJUST,
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::CAPABILITIES)
            ->assertOk()
            ->assertJsonPath(
                'data.adjustments_enabled',
                false
            )
            ->assertJsonPath(
                'data.can_adjust',
                false
            );
    }

    public function test_authorised_administrator_has_adjustment_capability_when_enabled(): void
    {
        config([
            'marketplace.inventory_adjustments_enabled' => true,
        ]);

        $administrator = $this->administrator([
            self::VIEW,
            self::ADJUST,
        ]);

        $this->authenticate($administrator);

        $this->getJson(self::CAPABILITIES)
            ->assertOk()
            ->assertJsonPath(
                'data.can_adjust',
                true
            );
    }

    public function test_adjustment_requires_valid_fields(): void
    {
        config([
            'marketplace.inventory_adjustments_enabled' => true,
        ]);

        $administrator = $this->administrator([
            self::VIEW,
            self::ADJUST,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'product_variant_id',
                'type',
                'direction',
                'quantity',
                'expected_stock',
                'reason',
                'request_id',
            ]);
    }

    public function test_adjustment_rejects_negative_quantity(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::ADJUST,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [
            'quantity' => -10,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'quantity',
            ]);
    }

    public function test_administrator_cannot_supply_resulting_stock(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::ADJUST,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [
            'stock_after' => 500,
            'store_id' => 1,
            'user_id' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'stock_after',
                'store_id',
                'user_id',
            ]);
    }
}
