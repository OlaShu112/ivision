<?php

namespace Tests\Feature\MarketplaceManagement;

use PHPUnit\Framework\Attributes\DataProvider;

class CommerceDirectoryTest extends MarketplaceTestCase
{
    public static function modules(): array
    {
        return [
            ['pricing'],
            ['promotions'],
            ['orders'],
            ['returns'],
            ['refunds'],
            ['reviews'],
        ];
    }

    #[DataProvider('modules')]
    public function test_guest_cannot_access_commerce(
        string $module
    ): void {
        $this->getJson(
            "/api/admin/marketplace/commerce/{$module}"
        )->assertUnauthorized();
    }

    #[DataProvider('modules')]
    public function test_administrator_requires_permission(
        string $module
    ): void {
        $admin = $this->administrator();

        $this->authenticate($admin);

        $this->getJson(
            "/api/admin/marketplace/commerce/{$module}"
        )->assertForbidden();
    }

    #[DataProvider('modules')]
    public function test_authorised_administrator_can_list_records(
        string $module
    ): void {
        $admin = $this->administrator([
            "marketplace.{$module}.view",
        ]);

        $this->authenticate($admin);

        $this->getJson(
            "/api/admin/marketplace/commerce/{$module}"
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'records',
                    'pagination' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total',
                    ],
                ],
            ]);
    }

    #[DataProvider('modules')]
    public function test_authorised_administrator_can_view_statistics(
        string $module
    ): void {
        $admin = $this->administrator([
            "marketplace.{$module}.view",
        ]);

        $this->authenticate($admin);

        $this->getJson(
            "/api/admin/marketplace/commerce/{$module}/statistics"
        )
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'total_records',
                    'generated_at',
                ],
            ]);
    }

    #[DataProvider('modules')]
    public function test_invalid_pagination_is_rejected(
        string $module
    ): void {
        $admin = $this->administrator([
            "marketplace.{$module}.view",
        ]);

        $this->authenticate($admin);

        $this->getJson(
            "/api/admin/marketplace/commerce/{$module}?per_page=1000"
        )->assertUnprocessable();
    }
}
