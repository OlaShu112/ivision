<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\BusinessCategory;
use Illuminate\Support\Str;

class BusinessCategoryManagementTest extends MarketplaceTestCase
{
    private const URL =
        '/api/admin/marketplace/business-categories';

    private const VIEW =
        'marketplace.business_categories.view';

    private const CREATE =
        'marketplace.business_categories.create';

    private const UPDATE =
        'marketplace.business_categories.update';

    private const ARCHIVE =
        'marketplace.business_categories.archive';

    private function category(
        bool $active = true
    ): BusinessCategory {
        $reference = Str::lower(Str::random(12));

        return BusinessCategory::query()->create([
            'name' => 'Category ' . $reference,
            'slug' => 'category-' . $reference,
            'description' => 'Marketplace test category.',
            'is_active' => $active,
            'sort_order' => 10,
        ]);
    }

    private function login(array $permissions): void
    {
        $this->authenticate(
            $this->administrator($permissions)
        );
    }

    public function test_guest_cannot_view_categories(): void
    {
        $this->getJson(self::URL)
            ->assertUnauthorized();
    }

    public function test_administrator_requires_permission(): void
    {
        $this->login([]);

        $this->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_authorised_administrator_can_view_categories(): void
    {
        $this->login([self::VIEW]);

        $category = $this->category();

        $this->getJson(
            self::URL . '?search=' . $category->slug
        )
            ->assertOk()
            ->assertJsonPath(
                'data.categories.0.id',
                $category->id
            );
    }

    public function test_statistics_are_available(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(self::URL . '/statistics')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_categories',
                    'active_categories',
                    'inactive_categories',
                    'categories_with_storefronts',
                ],
            ]);
    }

    public function test_category_can_be_created(): void
    {
        $this->login([
            self::VIEW,
            self::CREATE,
        ]);

        $name = 'Industry ' . Str::random(12);

        $this->postJson(self::URL, [
            'name' => $name,
            'description' => 'New marketplace industry.',
            'sort_order' => 20,
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', $name)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas(
            'business_categories',
            [
                'name' => $name,
                'is_active' => false,
            ]
        );
    }

    public function test_view_permission_cannot_create(): void
    {
        $this->login([self::VIEW]);

        $this->postJson(self::URL, [
            'name' => 'Unauthorised Category',
        ])->assertForbidden();
    }

    public function test_duplicate_category_is_rejected(): void
    {
        $this->login([
            self::VIEW,
            self::CREATE,
        ]);

        $category = $this->category();

        $this->postJson(self::URL, [
            'name' => $category->name,
        ])->assertUnprocessable();
    }

    public function test_category_can_be_updated(): void
    {
        $this->login([
            self::VIEW,
            self::UPDATE,
        ]);

        $category = $this->category();

        $this->patchJson(
            self::URL . '/' . $category->id,
            [
                'description' => 'Updated description.',
                'sort_order' => 50,
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.sort_order', 50);
    }

    public function test_renaming_preserves_slug(): void
    {
        $this->login([
            self::VIEW,
            self::UPDATE,
        ]);

        $category = $this->category();

        $this->patchJson(
            self::URL . '/' . $category->id,
            [
                'name' => 'Renamed ' . Str::random(12),
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'data.slug',
                $category->slug
            );
    }

    public function test_direct_slug_changes_are_rejected(): void
    {
        $this->login([
            self::VIEW,
            self::UPDATE,
        ]);

        $category = $this->category();

        $this->patchJson(
            self::URL . '/' . $category->id,
            ['slug' => 'unauthorised-slug']
        )->assertUnprocessable();
    }

    public function test_category_can_be_activated(): void
    {
        $this->login([
            self::VIEW,
            self::UPDATE,
        ]);

        $category = $this->category(false);

        $this->postJson(
            self::URL . '/' . $category->id . '/activate'
        )
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    public function test_category_can_be_deactivated(): void
    {
        $this->login([
            self::VIEW,
            self::ARCHIVE,
        ]);

        $category = $this->category();

        $this->postJson(
            self::URL . '/' . $category->id . '/deactivate'
        )
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas(
            'business_categories',
            [
                'id' => $category->id,
                'is_active' => false,
            ]
        );
    }

    public function test_update_permission_cannot_deactivate(): void
    {
        $this->login([
            self::VIEW,
            self::UPDATE,
        ]);

        $category = $this->category();

        $this->postJson(
            self::URL . '/' . $category->id . '/deactivate'
        )->assertForbidden();
    }

    public function test_deactivation_creates_audit_record(): void
    {
        $this->login([
            self::VIEW,
            self::ARCHIVE,
        ]);

        $category = $this->category();

        $this->postJson(
            self::URL . '/' . $category->id . '/deactivate'
        )->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'marketplace.business_category.deactivated',
            'entity_type' => 'business_category',
            'entity_id' => $category->id,
        ]);
    }

    public function test_invalid_page_size_is_rejected(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(
            self::URL . '?per_page=1000'
        )->assertUnprocessable();
    }

    public function test_capabilities_reflect_permissions(): void
    {
        $this->login([self::VIEW]);

        $this->getJson(self::URL . '/capabilities')
            ->assertOk()
            ->assertJsonPath('data.can_view', true)
            ->assertJsonPath('data.can_create', false)
            ->assertJsonPath('data.can_update', false)
            ->assertJsonPath('data.can_deactivate', false);
    }
}
