<?php

namespace Tests\Feature\MarketplaceManagement;

class ProductVariantWriteTest extends MarketplaceTestCase
{
    private const ENDPOINT =
        '/api/admin/marketplace/product-variants';

    private const VIEW =
        'marketplace.variants.view';

    private const CREATE =
        'marketplace.variants.create';

    private const UPDATE =
        'marketplace.variants.update';

    private const PRICING =
        'marketplace.pricing.update';

    private const PRODUCTS =
        'marketplace.products.view';

    public function test_guest_cannot_create_variant(): void
    {
        $this->postJson(self::ENDPOINT, [])
            ->assertUnauthorized();
    }

    public function test_administrator_without_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertForbidden();
    }

    public function test_view_permission_does_not_allow_creation(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertForbidden();
    }

    public function test_creation_requires_pricing_permission(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::CREATE,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertForbidden();
    }

    public function test_view_permission_does_not_allow_updates(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::ENDPOINT . '/1',
            []
        )->assertForbidden();
    }

    public function test_capabilities_are_false_for_read_only_administrator(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::ENDPOINT . '/capabilities'
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.can_create', false)
            ->assertJsonPath('data.can_update', false);
    }

    public function test_capabilities_are_enabled_for_authorised_administrator(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::CREATE,
            self::UPDATE,
            self::PRICING,
            self::PRODUCTS,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::ENDPOINT . '/capabilities'
        )
            ->assertOk()
            ->assertJsonPath('data.can_create', true)
            ->assertJsonPath('data.can_update', true);
    }

    public function test_creation_validates_required_fields(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::CREATE,
            self::PRICING,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'product_id',
                'sku',
                'size_label',
                'price',
                'approval_version',
            ]);
    }

    public function test_creation_cannot_set_initial_stock(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::CREATE,
            self::PRICING,
        ]);

        $this->authenticate($administrator);

        $this->postJson(self::ENDPOINT, [
            'stock' => 100,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stock']);
    }

    public function test_update_cannot_change_stock_or_price(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::UPDATE,
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::ENDPOINT . '/1',
            [
                'approval_version' => 0,
                'stock' => 100,
                'price' => 25.99,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'stock',
                'price',
            ]);
    }

    public function test_update_requires_approval_version(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::UPDATE,
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::ENDPOINT . '/1',
            [
                'size_label' => 'Black / XL',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'approval_version',
            ]);
    }

    public function test_update_cannot_reassign_variant_to_another_product(): void
    {
        $administrator = $this->administrator([
            self::VIEW,
            self::UPDATE,
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::ENDPOINT . '/1',
            [
                'approval_version' => 0,
                'product_id' => 2,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'product_id',
            ]);
    }
}
