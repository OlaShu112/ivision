<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;

class ProductImageManagementTest extends MarketplaceTestCase
{
    private const URL =
        '/api/admin/marketplace/product-images';

    public function test_guest_cannot_access_image_directory(): void
    {
        $this->getJson(self::URL)
            ->assertUnauthorized();
    }

    public function test_guest_cannot_access_image_statistics(): void
    {
        $this->getJson(self::URL . '/statistics')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_access_product_gallery(): void
    {
        $this->getJson(self::URL . '/products/1')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_upload_image(): void
    {
        $this->postJson(self::URL . '/products/1', [])
            ->assertUnauthorized();
    }

    public function test_guest_cannot_update_image(): void
    {
        $this->patchJson(
            self::URL . '/products/1/1',
            []
        )->assertUnauthorized();
    }

    public function test_guest_cannot_delete_image(): void
    {
        $this->deleteJson(
            self::URL . '/products/1/1',
            []
        )->assertUnauthorized();
    }

    public function test_customer_cannot_access_image_directory(): void
    {
        $this->authenticate(
            User::factory()->create([
                'role' => 'customer',
            ])
        );

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_customer_cannot_access_statistics(): void
    {
        $this->authenticate(
            User::factory()->create([
                'role' => 'customer',
            ])
        );

        $this->getJson(self::URL . '/statistics')
            ->assertForbidden();
    }

    public function test_customer_cannot_upload_image(): void
    {
        $this->authenticate(
            User::factory()->create([
                'role' => 'customer',
            ])
        );

        $this->postJson(self::URL . '/products/1', [])
            ->assertForbidden();
    }

    public function test_admin_without_permissions_cannot_view_images(): void
    {
        $this->authenticate(
            $this->administrator([])
        );

        $this->getJson(self::URL)
            ->assertForbidden();
    }
}
