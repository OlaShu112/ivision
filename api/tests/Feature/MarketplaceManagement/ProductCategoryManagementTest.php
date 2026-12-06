<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\BusinessCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductCategoryManagementTest extends MarketplaceTestCase
{
    private const ENDPOINT =
        '/api/admin/marketplace/product-categories';

    private const PERMISSION =
        'marketplace.categories.';

    private function payload(): array
    {
        $data = [
            'name' => 'Test ' . Str::random(12),
        ];


        $industry = BusinessCategory::create([
            'name' => 'Industry ' . Str::random(10),
            'slug' => 'industry-' . Str::lower(Str::random(12)),
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $data['business_category_id'] = $industry->id;
        $data['description'] = 'Test product category';


        return $data;
    }

    private function authenticateWith(array $operations): void
    {
        $administrator = $this->administrator(
            array_map(
                fn ($operation) => self::PERMISSION . $operation,
                $operations
            )
        );

        $this->authenticate($administrator);
    }

    private function createRecord(): array
    {
        return $this->postJson(
            self::ENDPOINT,
            $this->payload()
        )->assertCreated()->json('data');
    }

    public function test_guest_cannot_access_directory(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertUnauthorized();
    }

    public function test_administrator_requires_permission(): void
    {
        $this->authenticateWith([]);

        $this->getJson(self::ENDPOINT)
            ->assertForbidden();
    }

    public function test_authorised_administrator_can_view_directory(): void
    {
        $this->authenticateWith(['view']);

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

    public function test_statistics_are_available(): void
    {
        $this->authenticateWith(['view']);

        $this->getJson(self::ENDPOINT . '/statistics')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total',
                    'active',
                    'archived',
                    'with_products',
                ],
            ]);
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $this->authenticateWith(['view']);

        $this->getJson(self::ENDPOINT . '?status=invalid')
            ->assertUnprocessable();
    }

    public function test_read_permission_does_not_allow_creation(): void
    {
        $this->authenticateWith(['view']);

        $this->postJson(self::ENDPOINT, $this->payload())
            ->assertForbidden();
    }

    public function test_administrator_can_create_record(): void
    {
        $this->authenticateWith(['view', 'create']);

        $record = $this->createRecord();

        $this->assertDatabaseHas('categories', [
            'id' => $record['id'],
            'name' => $record['name'],
            'is_active' => true,
        ]);
    }

    public function test_duplicate_name_is_rejected(): void
    {
        $this->authenticateWith(['view', 'create']);

        $payload = $this->payload();

        $this->postJson(self::ENDPOINT, $payload)
            ->assertCreated();

        $this->postJson(self::ENDPOINT, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_administrator_can_view_record(): void
    {
        $this->authenticateWith(['view', 'create']);

        $record = $this->createRecord();

        $this->getJson(self::ENDPOINT . '/' . $record['id'])
            ->assertOk()
            ->assertJsonPath('data.id', $record['id']);
    }

    public function test_administrator_can_update_record(): void
    {
        $this->authenticateWith([
            'view', 'create', 'update',
        ]);

        $record = $this->createRecord();

        $name = 'Updated ' . Str::random(12);

        $this->patchJson(
            self::ENDPOINT . '/' . $record['id'],
            ['name' => $name]
        )->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $record['id'],
            'name' => $name,
            'slug' => $record['slug'],
        ]);
    }

    public function test_direct_status_override_is_rejected(): void
    {
        $this->authenticateWith([
            'view', 'create', 'update',
        ]);

        $record = $this->createRecord();

        $this->patchJson(
            self::ENDPOINT . '/' . $record['id'],
            ['is_active' => false]
        )->assertUnprocessable();
    }

    public function test_administrator_can_archive_record(): void
    {
        $this->authenticateWith([
            'view', 'create', 'archive',
        ]);

        $record = $this->createRecord();

        $this->postJson(
            self::ENDPOINT . '/' . $record['id'] . '/archive',
            ['status_version' => 0]
        )->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $record['id'],
            'is_active' => false,
            'status_version' => 1,
        ]);
    }

    public function test_stale_status_version_is_rejected(): void
    {
        $this->authenticateWith([
            'view', 'create', 'archive',
        ]);

        $record = $this->createRecord();

        $this->postJson(
            self::ENDPOINT . '/' . $record['id'] . '/archive',
            ['status_version' => 99]
        )->assertStatus(409);
    }

    public function test_archived_record_can_be_reactivated(): void
    {
        $this->authenticateWith([
            'view', 'create', 'archive', 'update',
        ]);

        $record = $this->createRecord();

        $url = self::ENDPOINT . '/' . $record['id'];

        $this->postJson(
            $url . '/archive',
            ['status_version' => 0]
        )->assertOk();

        $this->postJson(
            $url . '/reactivate',
            ['status_version' => 1]
        )->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $record['id'],
            'is_active' => true,
            'status_version' => 2,
        ]);
    }

    public function test_update_permission_does_not_allow_archiving(): void
    {
        $this->authenticateWith([
            'view', 'create', 'update',
        ]);

        $record = $this->createRecord();

        $this->postJson(
            self::ENDPOINT . '/' . $record['id'] . '/archive',
            ['status_version' => 0]
        )->assertForbidden();
    }

    public function test_creation_generates_audit_record(): void
    {
        $this->authenticateWith(['view', 'create']);

        $record = $this->createRecord();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'marketplace.product_category.created',
            'entity_id' => $record['id'],
        ]);
    }

    public function test_missing_record_returns_not_found(): void
    {
        $this->authenticateWith(['view']);

        $this->getJson(self::ENDPOINT . '/999999999')
            ->assertNotFound();
    }
}
