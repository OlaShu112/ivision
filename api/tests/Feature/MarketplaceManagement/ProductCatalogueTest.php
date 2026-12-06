<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\Product;
use App\Models\User;

class ProductCatalogueTest extends MarketplaceTestCase
{
    private const URL =
        '/api/admin/marketplace/products';

    private const VIEW =
        'marketplace.products.view';

    private function login(array $permissions): void
    {
        $this->authenticate(
            $this->administrator($permissions)
        );
    }

    public function test_guest_cannot_access_catalogue(): void
    {
        $this->getJson(self::URL)
            ->assertUnauthorized();
    }

    public function test_customer_cannot_access_catalogue(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_administrator_requires_permission(): void
    {
        $this->login([]);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_authorised_administrator_can_access_catalogue(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'products',
                    'pagination',
                ],
            ]);
    }

    public function test_catalogue_statistics_are_correct(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(self::URL . '/statistics')
            ->assertOk()
            ->assertJsonPath(
                'data.total_products',
                Product::query()->count()
            )
            ->assertJsonPath(
                'data.active_products',
                Product::query()
                    ->where('is_active', true)
                    ->count()
            );
    }

    public function test_invalid_approval_status_is_rejected(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(
            self::URL . '?approval_status=invalid'
        )->assertUnprocessable();
    }

    public function test_invalid_sort_field_is_rejected(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(
            self::URL . '?sort_by=password'
        )->assertUnprocessable();
    }

    public function test_invalid_page_size_is_rejected(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(
            self::URL . '?per_page=1000'
        )->assertUnprocessable();
    }

    public function test_missing_product_returns_not_found(): void
    {
        $this->login([self::VIEW]);

        $id = ((int) Product::query()->max('id')) + 1;

        $this->getJson(self::URL . '/' . $id)
            ->assertNotFound();
    }

    public function test_options_are_available(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(self::URL . '/options')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'storefronts',
                    'business_categories',
                    'categories',
                    'brands',
                ],
            ]);
    }

    public function test_read_only_permissions_are_respected(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(self::URL . '/capabilities')
            ->assertOk()
            ->assertJsonPath('data.can_view', true)
            ->assertJsonPath('data.can_create', false)
            ->assertJsonPath('data.can_update', false)
            ->assertJsonPath('data.can_approve', false)
            ->assertJsonPath('data.can_archive', false);
    }

    public function test_unrelated_permission_does_not_grant_access(): void
    {
        $this->login([
            'marketplace.products.update',
        ]);

        $this->getJson(self::URL)
            ->assertForbidden();
    }
}
