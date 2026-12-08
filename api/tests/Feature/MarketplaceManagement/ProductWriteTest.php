<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\Brand;
use App\Models\BusinessCategory;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\MarketplaceManagement\ProductWriteService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductWriteTest extends MarketplaceTestCase
{
    private const URL =
        '/api/admin/marketplace/products';

    private const VIEW =
        'marketplace.products.view';

    private const CREATE =
        'marketplace.products.create';

    private const UPDATE =
        'marketplace.products.update';

    private function login(
        array $permissions = [
            self::VIEW,
            self::CREATE,
            self::UPDATE,
        ]
    ): User {
        $administrator = $this->administrator($permissions);

        $this->authenticate($administrator);

        return $administrator;
    }

    private function industry(): BusinessCategory
    {
        return BusinessCategory::create([
            'name' => 'Test Industry ' . Str::random(10),
            'slug' => 'test-' . Str::lower(Str::random(12)),
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function category(
        BusinessCategory $industry,
        bool $active = true
    ): Category {
        $category = new Category();

        $category->forceFill([
            'name' => 'Test Category ' . Str::random(10),
            'slug' => 'category-' . Str::lower(Str::random(12)),
            'type' => $industry->slug,
            'business_category_id' => $industry->id,
            'is_active' => $active,
            'status_version' => 0,
        ]);

        $category->save();

        return $category;
    }

    private function fixture(): array
    {
        $industry = $this->industry();

        $brand = Brand::create([
            'name' => 'Test Brand ' . Str::random(10),
            'slug' => 'brand-' . Str::lower(Str::random(12)),
        ]);

        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $store = Store::create([
            'user_id' => $owner->id,
            'brand_id' => $brand->id,
            'business_category_id' => $industry->id,
            'name' => 'Test Store ' . Str::random(10),
            'slug' => 'store-' . Str::lower(Str::random(12)),
            'type' => $industry->slug,
            'accent' => '#005EB8',
            'is_main' => false,
            'status' => 'active',
            'status_version' => 0,
            'website_type' => 'ecommerce',
        ]);

        $category = $this->category($industry);

        return [
            'store' => $store,
            'brand' => $brand,
            'industry' => $industry,
            'category' => $category,
        ];
    }

    private function payload(array $fixture): array
    {
        return [
            'store_id' => $fixture['store']->id,
            'brand_id' => $fixture['brand']->id,
            'category_id' => $fixture['category']->id,
            'name' => 'Test Business Laptop',
            'description' => 'Marketplace test product.',
            'weight_kg' => 1.45,
            'attributes' => [
                'RAM' => '16GB',
                'Storage' => '512GB SSD',
            ],
            'variants' => [
                [
                    'sku' => 'TEST-' . Str::upper(Str::random(12)),
                    'size_label' => '16GB / 512GB',
                    'price' => 649.99,
                    'stock' => 25,
                    'low_stock_threshold' => 10,
                    'attributes' => [
                        'Colour' => 'Black',
                    ],
                ],
            ],
        ];
    }

    private function createProduct(): Product
    {
        $response = $this->postJson(
            self::URL,
            $this->payload($this->fixture())
        )->assertCreated();

        return Product::findOrFail(
            $response->json('data.id')
        );
    }

    public function test_guest_cannot_create_product(): void
    {
        $this->postJson(self::URL, [])
            ->assertUnauthorized();
    }

    public function test_customer_cannot_create_product(): void
    {
        $this->authenticate(
            User::factory()->create([
                'role' => 'customer',
            ])
        );

        $this->postJson(self::URL, [])
            ->assertForbidden();
    }

    public function test_read_only_admin_cannot_create(): void
    {
        $this->login([self::VIEW]);

        $this->postJson(
            self::URL,
            $this->payload($this->fixture())
        )->assertForbidden();
    }

    public function test_create_permission_requires_view(): void
    {
        $this->login([self::CREATE]);

        $this->postJson(
            self::URL,
            $this->payload($this->fixture())
        )->assertForbidden();
    }

    public function test_authorised_admin_can_create_product(): void
    {
        $this->login();

        $fixture = $this->fixture();
        $payload = $this->payload($fixture);

        $response = $this->postJson(
            self::URL,
            $payload
        )->assertCreated();

        $product = Product::findOrFail(
            $response->json('data.id')
        );

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'store_id' => $fixture['store']->id,
            'brand_id' => $fixture['brand']->id,
            'category_id' => $fixture['category']->id,
            'name' => $payload['name'],
        ]);
    }

    public function test_product_attributes_are_persisted(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->assertSame(
            '16GB',
            $product->attributes['RAM']
        );

        $this->assertSame(
            '512GB SSD',
            $product->attributes['Storage']
        );

        $this->assertSame(
            '1.450',
            $product->weight_kg
        );
    }

    public function test_variant_information_is_persisted(): void
    {
        $this->login();

        $product = $this->createProduct();

        $variant = $product->variants()->firstOrFail();

        $this->assertSame('649.99', $variant->price);
        $this->assertSame(25, $variant->stock);
        $this->assertSame(10, $variant->low_stock_threshold);

        $this->assertSame(
            'Black',
            $variant->attributes['Colour']
        );
    }

    public function test_new_product_is_unpublished(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->assertFalse($product->is_active);
        $this->assertFalse($product->is_featured);
    }

    public function test_new_product_is_unreviewed(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->assertSame(
            'unreviewed',
            $product->approval_status
        );

        $this->assertSame(
            0,
            $product->approval_version
        );
    }

    public function test_archived_category_is_rejected(): void
    {
        $this->login();

        $fixture = $this->fixture();

        $fixture['category']->forceFill([
            'is_active' => false,
        ])->save();

        $this->postJson(
            self::URL,
            $this->payload($fixture)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_incompatible_industry_is_rejected(): void
    {
        $this->login();

        $fixture = $this->fixture();

        $category = $this->category(
            $this->industry()
        );

        $payload = $this->payload($fixture);
        $payload['category_id'] = $category->id;

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_inactive_storefront_is_rejected(): void
    {
        $this->login();

        $fixture = $this->fixture();

        $fixture['store']->update([
            'status' => 'suspended',
        ]);

        $this->postJson(
            self::URL,
            $this->payload($fixture)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('store_id');
    }

    public function test_mismatched_brand_is_rejected(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $brand = Brand::create([
            'name' => 'Other Brand ' . Str::random(10),
        ]);

        $payload['brand_id'] = $brand->id;

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('brand_id');
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $this->postJson(self::URL, $payload)
            ->assertCreated();

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('variants.0.sku');
    }

    public function test_duplicate_variants_are_rejected(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $payload['variants'][] = $payload['variants'][0];

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('variants.0.sku');
    }

    public function test_product_requires_variant(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $payload['variants'] = [];

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('variants');
    }

    public function test_invalid_price_is_rejected(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $payload['variants'][0]['price'] = -10;

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('variants.0.price');
    }

    public function test_invalid_stock_is_rejected(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $payload['variants'][0]['stock'] = -5;

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('variants.0.stock');
    }

    public function test_direct_approval_override_is_rejected(): void
    {
        $this->login();

        $payload = $this->payload(
            $this->fixture()
        );

        $payload['approval_status'] = 'approved';
        $payload['is_active'] = true;

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'approval_status',
                'is_active',
            ]);
    }

    public function test_unreviewed_product_can_be_updated(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'name' => 'Updated Laptop',
                'approval_version' => 0,
                'weight_kg' => 1.75,
                'attributes' => [
                    'RAM' => '32GB',
                ],
            ]
        )->assertOk();

        $product->refresh();

        $this->assertSame(
            'Updated Laptop',
            $product->name
        );

        $this->assertSame(
            '32GB',
            $product->attributes['RAM']
        );

        $this->assertSame('1.750', $product->weight_kg);
        $this->assertSame(1, $product->approval_version);
    }

    public function test_rejected_product_can_be_updated(): void
    {
        $this->login();

        $product = $this->createProduct();

        $product->forceFill([
            'approval_status' => 'rejected',
        ])->save();

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'name' => 'Corrected Product',
                'approval_version' => 0,
            ]
        )->assertOk();
    }

    public function test_approved_product_cannot_be_updated(): void
    {
        $this->login();

        $product = $this->createProduct();

        $product->forceFill([
            'approval_status' => 'approved',
        ])->save();

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'name' => 'Unauthorised Change',
                'approval_version' => 0,
            ]
        )->assertUnprocessable();
    }

    public function test_stale_approval_version_is_rejected(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'name' => 'Stale Update',
                'approval_version' => 99,
            ]
        )->assertStatus(409);
    }

    public function test_read_only_admin_cannot_update(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->login([self::VIEW]);

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'name' => 'Forbidden Update',
                'approval_version' => 0,
            ]
        )->assertForbidden();
    }

    public function test_storefront_reassignment_is_rejected(): void
    {
        $this->login();

        $product = $this->createProduct();

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'store_id' => $this->fixture()['store']->id,
                'approval_version' => 0,
            ]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('store_id');
    }

    public function test_archived_category_reassignment_is_rejected(): void
    {
        $this->login();

        $product = $this->createProduct();

        $industry = BusinessCategory::findOrFail(
            $product->store->business_category_id
        );

        $category = $this->category($industry, false);

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'category_id' => $category->id,
                'approval_version' => 0,
            ]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_creation_generates_audit_record(): void
    {
        $administrator = $this->login();

        $product = $this->createProduct();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'marketplace.product.created',
            'entity_id' => $product->id,
            'user_id' => $administrator->id,
            'store_id' => $product->store_id,
        ]);
    }

    public function test_update_generates_audit_record(): void
    {
        $administrator = $this->login();

        $product = $this->createProduct();

        $this->patchJson(
            self::URL . '/' . $product->id,
            [
                'name' => 'Audited Update',
                'approval_version' => 0,
            ]
        )->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'marketplace.product.updated',
            'entity_id' => $product->id,
            'user_id' => $administrator->id,
        ]);
    }

    public function test_service_rejects_archived_category(): void
    {
        $administrator = $this->login();

        $fixture = $this->fixture();

        $fixture['category']->forceFill([
            'is_active' => false,
        ])->save();

        $before = Product::count();

        try {
            app(ProductWriteService::class)->create(
                $administrator,
                $this->payload($fixture)
            );

            $this->fail('Archived category was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'category_id',
                $exception->errors()
            );
        }

        $this->assertSame($before, Product::count());
    }

    public function test_assigned_category_cannot_be_archived(): void
    {
        $this->login([
            self::VIEW,
            self::CREATE,
            'marketplace.categories.view',
            'marketplace.categories.archive',
        ]);

        $product = $this->createProduct();

        $this->postJson(
            '/api/admin/marketplace/product-categories/'
                . $product->category_id . '/archive',
            ['status_version' => 0]
        )->assertUnprocessable();

        $this->assertDatabaseHas('categories', [
            'id' => $product->category_id,
            'is_active' => true,
        ]);
    }
}
