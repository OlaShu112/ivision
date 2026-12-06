<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StorefrontManagementTest extends MarketplaceTestCase
{
    private const URL = '/api/admin/marketplace/storefronts';

    private const VIEW = 'marketplace.stores.view';

    private const UPDATE = 'marketplace.stores.update';

    private function createStorefront(
        array $attributes = []
    ): Store {

        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $name = 'Test Storefront ' . Str::random(10);

        return Store::create([
            'user_id' => $owner->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'type' => 'clothing',
            'tagline' => 'Test storefront',
            'accent' => '#1a1a1a',
            'status' => 'pending',
            'status_version' => 0,
            'is_main' => false,
            ...$attributes,
        ]);
    }

    public function test_administrator_can_list_storefronts(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $store = $this->createStorefront();

        $this->getJson(
            self::URL . '?' . http_build_query([
                'search' => $store->name,
            ])
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.storefronts.0.id',
                $store->id
            )
            ->assertJsonStructure([
                'data' => [
                    'storefronts',
                    'pagination' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total',
                        'from',
                        'to',
                    ],
                ],
            ]);
    }

    public function test_storefront_statistics_are_correct(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $this->createStorefront([
            'status' => 'active',
        ]);

        $this->createStorefront([
            'status' => 'pending',
        ]);

        $this->getJson(self::URL . '/statistics')
            ->assertOk()
            ->assertJsonPath(
                'data.total_storefronts',
                DB::table('stores')->count()
            )
            ->assertJsonPath(
                'data.active_storefronts',
                DB::table('stores')
                    ->where('status', 'active')
                    ->count()
            )
            ->assertJsonPath(
                'data.pending_storefronts',
                DB::table('stores')
                    ->where('status', 'pending')
                    ->count()
            );
    }

    public function test_storefront_can_be_filtered_by_status(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $store = $this->createStorefront([
            'status' => 'pending',
        ]);

        $this->getJson(
            self::URL . '?' . http_build_query([
                'search' => $store->name,
                'status' => 'pending',
            ])
        )
            ->assertOk()
            ->assertJsonPath(
                'data.pagination.total',
                1
            );

        $this->getJson(
            self::URL . '?' . http_build_query([
                'search' => $store->name,
                'status' => 'active',
            ])
        )
            ->assertOk()
            ->assertJsonPath(
                'data.pagination.total',
                0
            );
    }

    public function test_administrator_can_view_storefront_details(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $store = $this->createStorefront();

        $this->getJson(self::URL . '/' . $store->id)
            ->assertOk()
            ->assertJsonPath(
                'data.storefront.id',
                $store->id
            )
            ->assertJsonStructure([
                'data' => [
                    'storefront',
                    'statistics',
                    'payment_account',
                    'domains',
                    'subscription',
                    'generated_at',
                ],
            ]);
    }

    public function test_missing_storefront_returns_not_found(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $missingId = (int) Store::max('id') + 1000;

        $this->getJson(self::URL . '/' . $missingId)
            ->assertNotFound();
    }

    public function test_business_categories_can_be_retrieved(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $this->getJson(self::URL . '/categories')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $this->getJson(self::URL . '?status=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $this->getJson(self::URL . '?sort_by=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_by');
    }

    public function test_invalid_pagination_is_rejected(): void
    {
        $admin = $this->administrator([self::VIEW]);

        $this->authenticate($admin);

        $this->getJson(self::URL . '?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_administrator_can_update_storefront(): void
    {
        $admin = $this->administrator([self::UPDATE]);

        $this->authenticate($admin);

        $store = $this->createStorefront();

        $this->patchJson(
            self::URL . '/' . $store->id,
            [
                'tagline' => 'Updated business tagline',
                'accent' => '#005EB8',
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'data.tagline',
                'Updated business tagline'
            );

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'tagline' => 'Updated business tagline',
            'accent' => '#005EB8',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'action' => 'marketplace.storefront.updated',
        ]);
    }

    public function test_update_cannot_change_storefront_status(): void
    {
        $admin = $this->administrator([self::UPDATE]);

        $this->authenticate($admin);

        $store = $this->createStorefront();

        $this->patchJson(
            self::URL . '/' . $store->id,
            [
                'status' => 'active',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'pending',
        ]);
    }

    public function test_update_cannot_change_storefront_owner(): void
    {
        $admin = $this->administrator([self::UPDATE]);

        $this->authenticate($admin);

        $store = $this->createStorefront();

        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->patchJson(
            self::URL . '/' . $store->id,
            [
                'user_id' => $owner->id,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }

    public function test_invalid_accent_colour_is_rejected(): void
    {
        $admin = $this->administrator([self::UPDATE]);

        $this->authenticate($admin);

        $store = $this->createStorefront();

        $this->patchJson(
            self::URL . '/' . $store->id,
            [
                'accent' => 'invalid-colour',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('accent');
    }
}
