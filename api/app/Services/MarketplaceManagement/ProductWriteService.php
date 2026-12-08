<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Product;
use App\Models\Store;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductWriteService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    private function authorize(
        User $administrator,
        string $operation
    ): void {
        $this->permissions->authorize(
            $administrator,
            'marketplace.products.view'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.products.' . $operation
        );
    }

    private function validateCategory(
        Store $store,
        int $categoryId
    ): Category {
        $category = Category::query()
            ->lockForUpdate()
            ->find($categoryId);

        if (!$category || !(bool) $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' =>
                    'Please select an active product category.',
            ]);
        }

        $compatible = $store->business_category_id !== null
            ? (
                (int) $category->business_category_id ===
                (int) $store->business_category_id
            )
            : $category->type === $store->type;

        if (!$compatible) {
            throw ValidationException::withMessages([
                'category_id' =>
                    'The category does not belong to this storefront industry.',
            ]);
        }

        return $category;
    }

    public function create(
        User $administrator,
        array $data,
        ?UploadedFile $image = null
    ): Product {
        $this->authorize($administrator, 'create');

        $imagePath = null;

        try {
            if ($image) {
                $imagePath = $image->store(
                    'products',
                    'public'
                );

                if (!$imagePath) {
                    throw new \RuntimeException(
                        'Product image could not be stored.'
                    );
                }
            }

            return DB::transaction(function () use (
                $administrator,
                $data,
                $imagePath
            ) {
                $store = Store::query()
                    ->lockForUpdate()
                    ->findOrFail($data['store_id']);

                abort_unless(
                    $store->status === 'active',
                    422,
                    'The storefront must be active.'
                );

                $this->validateCategory(
                    $store,
                    $data['category_id']
                );

                if (
                    !empty($data['brand_id']) &&
                    (int) $data['brand_id'] !==
                    (int) $store->brand_id
                ) {
                    throw ValidationException::withMessages([
                        'brand_id' =>
                            'The brand must match the storefront brand.',
                    ]);
                }

                $product = new Product();

                $product->fill([
                    'store_id' => $store->id,
                    'brand_id' => $store->brand_id,
                    'category_id' => $data['category_id'],
                    'name' => trim($data['name']),
                    'slug' => Str::slug($data['name'])
                        . '-' . Str::lower(Str::random(12)),
                    'description' => $data['description'] ?? null,
                    'attributes' => $data['attributes'] ?? null,
                    'weight_kg' => $data['weight_kg'] ?? null,
                    'image' => $imagePath,
                    'is_active' => false,
                    'is_featured' => false,
                ]);

                $product->forceFill([
                    'approval_status' => 'unreviewed',
                    'approval_version' => 0,
                ]);

                $product->save();

                foreach ($data['variants'] as $variant) {

                    $product->variants()->create([
                        'sku' => strtoupper(trim($variant['sku'])),
                        'size_ml' => null,
                        'size_label' => trim($variant['size_label']),
                        'price' => $variant['price'],
                        'stock' => $variant['stock'],
                        'attributes' => $variant['attributes'] ?? null,
                        'low_stock_threshold' =>
                            $variant['low_stock_threshold'] ?? 5,
                    ]);
                }

                if ($imagePath) {
                    $product->images()->create([
                        'path' => $imagePath,
                        'alt_text' => $product->name,
                        'sort_order' => 0,
                        'is_primary' => true,
                    ]);
                }

                $this->audit->record(
                    'marketplace.product.created',
                    $store->id,
                    $administrator->id,
                    'product',
                    $product->id,
                    [
                        'new_status' => 'unreviewed',
                        'outcome' => 'success',
                        'source' => 'marketplace_admin',
                    ]
                );

                return $product->load([
                    'store',
                    'category',
                    'brand',
                    'variants',
                    'images',
                ]);
            });

        } catch (Throwable $exception) {

            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }
    }

    public function update(
        User $administrator,
        int $productId,
        array $data
    ): Product {
        $this->authorize($administrator, 'update');

        return DB::transaction(function () use (
            $administrator,
            $productId,
            $data
        ) {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            abort_if(
                (int) $product->approval_version !==
                (int) $data['approval_version'],
                409,
                'The product has changed. Refresh and try again.'
            );

            abort_unless(
                in_array(
                    $product->approval_status,
                    ['unreviewed', 'rejected'],
                    true
                ),
                422,
                'Only unreviewed or rejected products can be edited.'
            );

            $store = Store::query()
                ->findOrFail($product->store_id);

            if (isset($data['category_id'])) {
                $this->validateCategory(
                    $store,
                    $data['category_id']
                );
            }

            $product->fill(Arr::only($data, [
                'name',
                'description',
                'category_id',
                'attributes',
                'weight_kg',
            ]));

            $changedFields = array_keys(
                $product->getDirty()
            );

            if (empty($changedFields)) {
                return $product;
            }

            $product->forceFill([
                'approval_version' =>
                    $product->approval_version + 1,
            ]);

            $product->save();

            $this->audit->record(
                'marketplace.product.updated',
                $product->store_id,
                $administrator->id,
                'product',
                $product->id,
                [
                    'changed_fields' => $changedFields,
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );

            return $product->fresh([
                'store',
                'brand',
                'category',
                'variants',
                'images',
            ]);
        });
    }
}
