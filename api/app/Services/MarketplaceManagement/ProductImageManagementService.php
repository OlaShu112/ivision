<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProductImageManagementService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    private function authorize(
        User $administrator,
        bool $write = false
    ): void {
        $this->permissions->authorize(
            $administrator,
            'marketplace.products.view'
        );

        if ($write) {
            $this->permissions->authorize(
                $administrator,
                'marketplace.products.update'
            );
        }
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

        return $product;
    }

    public function statistics(
        User $administrator
    ): array {
        $this->authorize($administrator);

        return [
            'total_images' =>
                ProductImage::query()->count(),

            'primary_images' =>
                ProductImage::query()
                    ->where('is_primary', true)
                    ->count(),

            'products_with_images' =>
                Product::query()
                    ->has('images')
                    ->count(),

            'products_without_gallery' =>
                Product::query()
                    ->doesntHave('images')
                    ->count(),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function index(
        User $administrator,
        array $filters
    ): array {
        $this->authorize($administrator);

        $query = ProductImage::query()
            ->with([
                'product:id,name,store_id',
                'product.store:id,name',
            ]);

        if (!empty($filters['product_id'])) {
            $query->where(
                'product_id',
                $filters['product_id']
            );
        }

        if (!empty($filters['store_id'])) {
            $query->whereHas(
                'product',
                fn ($product) => $product->where(
                    'store_id',
                    $filters['store_id']
                )
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($builder) use ($search) {
                $builder->where(
                    'alt_text',
                    'like',
                    "%{$search}%"
                )->orWhereHas(
                    'product',
                    fn ($product) => $product->where(
                        'name',
                        'like',
                        "%{$search}%"
                    )
                );
            });
        }

        $results = $query
            ->orderBy('product_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(
                min(100, (int) ($filters['per_page'] ?? 25))
            );

        return [
            'records' => $results->items(),

            'pagination' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
            ],
        ];
    }

    public function gallery(
        User $administrator,
        int $productId
    ): array {
        $this->authorize($administrator);

        $product = Product::query()
            ->findOrFail($productId);

        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'approval_status' => $product->approval_status,
            'approval_version' => (int) $product->approval_version,
            'primary_image' => $product->image_url,

            'images' => $product->images()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),

            'can_manage' =>
                $this->permissions->hasPermission(
                    $administrator,
                    'marketplace.products.update'
                ) &&
                in_array(
                    $product->approval_status,
                    ['unreviewed', 'rejected'],
                    true
                ),
        ];
    }

    public function upload(
        User $administrator,
        int $productId,
        UploadedFile $file,
        array $data
    ): ProductImage {
        $this->authorize($administrator, true);

        $path = $file->store(
            "products/gallery/{$productId}",
            'public'
        );

        if (!$path) {
            throw new RuntimeException(
                'Unable to store product image.'
            );
        }

        try {
            return DB::transaction(function () use (
                $administrator,
                $productId,
                $path,
                $data
            ) {
                $product = $this->editableProduct(
                    $productId,
                    (int) $data['approval_version']
                );

                abort_if(
                    $product->images()->count() >= 20,
                    422,
                    'A product can contain a maximum of 20 gallery images.'
                );

                $primary =
                    (bool) ($data['is_primary'] ?? false) ||
                    (
                        !$product->image &&
                        !$product->images()->exists()
                    );

                if ($primary) {
                    $product->images()->update([
                        'is_primary' => false,
                    ]);
                }

                $image = $product->images()->create([
                    'path' => $path,

                    'alt_text' =>
                        $data['alt_text'] ?? $product->name,

                    'sort_order' =>
                        (int) $product->images()
                            ->max('sort_order') + 1,

                    'is_primary' => $primary,
                ]);

                if ($primary) {
                    $product->image = $path;
                }

                $product->approval_version =
                    (int) $product->approval_version + 1;

                $product->save();

                $this->audit->record(
                    'marketplace.product_image.uploaded',
                    $product->store_id,
                    $administrator->id,
                    'product_image',
                    $image->id,
                    [
                        'outcome' => 'success',
                        'source' => 'marketplace_admin',
                    ]
                );

                return $image;
            });

        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }
    }

    public function update(
        User $administrator,
        int $productId,
        int $imageId,
        array $data
    ): ProductImage {
        $this->authorize($administrator, true);

        return DB::transaction(function () use (
            $administrator,
            $productId,
            $imageId,
            $data
        ) {
            $product = $this->editableProduct(
                $productId,
                (int) $data['approval_version']
            );

            $image = $product->images()
                ->findOrFail($imageId);

            if (array_key_exists('alt_text', $data)) {
                $image->alt_text = $data['alt_text'];
            }

            if (array_key_exists('sort_order', $data)) {
                $image->sort_order = $data['sort_order'];
            }

            if (!empty($data['is_primary'])) {
                $product->images()->update([
                    'is_primary' => false,
                ]);

                $image->is_primary = true;
                $product->image = $image->path;
            }

            $image->save();

            $product->approval_version =
                (int) $product->approval_version + 1;

            $product->save();

            $this->audit->record(
                'marketplace.product_image.updated',
                $product->store_id,
                $administrator->id,
                'product_image',
                $image->id,
                [
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );

            return $image->fresh();
        });
    }

    public function remove(
        User $administrator,
        int $productId,
        int $imageId,
        int $version
    ): void {
        $this->authorize($administrator, true);

        DB::transaction(function () use (
            $administrator,
            $productId,
            $imageId,
            $version
        ) {
            $product = $this->editableProduct(
                $productId,
                $version
            );

            $image = $product->images()
                ->findOrFail($imageId);

            $wasPrimary =
                $image->is_primary ||
                $product->image === $image->path;

            $image->delete();

            if ($wasPrimary) {
                $replacement = $product->images()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                $product->images()->update([
                    'is_primary' => false,
                ]);

                if ($replacement) {
                    $replacement->update([
                        'is_primary' => true,
                    ]);
                }

                $product->image = $replacement?->path;
            }

            $product->approval_version =
                (int) $product->approval_version + 1;

            $product->save();

            $this->audit->record(
                'marketplace.product_image.removed',
                $product->store_id,
                $administrator->id,
                'product_image',
                $imageId,
                [
                    'outcome' => 'success',
                    'source' => 'marketplace_admin',
                ]
            );
        });
    }
}
