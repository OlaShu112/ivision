<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class ProductVariantWriteService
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
            'marketplace.variants.view'
        );

        $this->permissions->authorize(
            $administrator,
            "marketplace.variants.{$operation}"
        );
    }

    private function editableProduct(
        int $productId,
        int $version
    ): Product {
        $product = Product::query()
            ->lockForUpdate()
            ->findOrFail($productId);

        abort_if(
            (int) $product->approval_version !== $version,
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

        abort_if(
            $product->is_active,
            422,
            'Deactivate the product through an authorised workflow before editing variants.'
        );

        abort_unless(
            $product->store_id &&
            $product->store()->where('status', 'active')->exists(),
            422,
            'An active storefront is required.'
        );

        return $product;
    }

    public function capabilities(
        User $administrator
    ): array {
        $this->permissions->authorize(
            $administrator,
            'marketplace.variants.view'
        );

        $canViewProducts = $this->permissions->hasPermission(
            $administrator,
            'marketplace.products.view'
        );

        return [
            'can_create' => $canViewProducts && $this->permissions->hasPermission(
                $administrator,
                'marketplace.variants.create'
            ) && $this->permissions->hasPermission(
                $administrator,
                'marketplace.pricing.update'
            ),

            'can_update' => $canViewProducts && $this->permissions->hasPermission(
                $administrator,
                'marketplace.variants.update'
            ),
        ];
    }

    public function create(
        User $administrator,
        array $data
    ): ProductVariant {
        $this->authorize($administrator, 'create');

        $this->permissions->authorize(
            $administrator,
            'marketplace.pricing.update'
        );

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {
            $product = $this->editableProduct(
                (int) $data['product_id'],
                (int) $data['approval_version']
            );

            $variant = new ProductVariant();

            $variant->forceFill([
                'product_id' => $product->id,
                'sku' => $data['sku'],
                'size_ml' => null,
                'size_label' => $data['size_label'],
                'price' => $data['price'],
                'stock' => 0,
                'attributes' => $data['attributes'] ?? null,
                'low_stock_threshold' =>
                    $data['low_stock_threshold'] ?? 5,
            ]);

            $variant->save();

            $product->approval_version =
                (int) $product->approval_version + 1;

            $product->save();

            $this->audit->record(
                'marketplace.product_variant.created',
                $product->store_id,
                $administrator->id,
                'product_variant',
                $variant->id,
                [
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );

            return $variant->load('product.store');
        }, 3);
    }

    public function update(
        User $administrator,
        int $variantId,
        array $data
    ): ProductVariant {
        $this->authorize($administrator, 'update');

        return DB::transaction(function () use (
            $administrator,
            $variantId,
            $data
        ) {
            $existing = ProductVariant::query()
                ->findOrFail($variantId);

            $product = $this->editableProduct(
                $existing->product_id,
                (int) $data['approval_version']
            );

            $variant = $product->variants()
                ->lockForUpdate()
                ->findOrFail($variantId);

            $variant->forceFill(
                Arr::only($data, [
                    'sku',
                    'size_label',
                    'attributes',
                    'low_stock_threshold',
                ])
            );

            $changedFields = array_keys(
                $variant->getDirty()
            );

            if (!$variant->isDirty()) {
                return $variant->load('product.store');
            }

            $variant->save();

            $product->approval_version =
                (int) $product->approval_version + 1;

            $product->save();

            $this->audit->record(
                'marketplace.product_variant.updated',
                $product->store_id,
                $administrator->id,
                'product_variant',
                $variant->id,
                [
                    'changed_fields' => $changedFields,
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );

            return $variant->fresh(['product.store']);
        }, 3);
    }
}
