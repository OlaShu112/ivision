<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\BusinessCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BusinessCategoryManagementService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    private function query()
    {
        return BusinessCategory::query()
            ->withCount([
                'stores',
                'categories',
            ]);
    }

    public function statistics(): array
    {
        return [
            'total_categories' =>
                BusinessCategory::query()->count(),

            'active_categories' =>
                BusinessCategory::query()
                    ->where('is_active', true)
                    ->count(),

            'inactive_categories' =>
                BusinessCategory::query()
                    ->where('is_active', false)
                    ->count(),

            'categories_with_storefronts' =>
                BusinessCategory::query()
                    ->has('stores')
                    ->count(),

            'categories_with_products' =>
                BusinessCategory::query()
                    ->has('categories')
                    ->count(),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function index(array $filters = []): array
    {
        $query = $this->query();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($query) use ($search) {
                $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where(
                'is_active',
                $filters['status'] === 'active'
            );
        }

        $allowedSorts = [
            'id',
            'name',
            'sort_order',
            'created_at',
            'updated_at',
        ];

        $sort = $filters['sort_by'] ?? 'sort_order';

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'sort_order';
        }

        $direction =
            ($filters['sort_direction'] ?? 'asc') === 'desc'
                ? 'desc'
                : 'asc';

        $categories = $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(
                min(100, max(1, (int) ($filters['per_page'] ?? 25)))
            );

        return [
            'categories' => $categories->items(),

            'pagination' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'from' => $categories->firstItem(),
                'to' => $categories->lastItem(),
            ],
        ];
    }

    public function show(int $id): BusinessCategory
    {
        return $this->query()->findOrFail($id);
    }

    public function create(
        User $administrator,
        array $data
    ): BusinessCategory {
        $this->permissions->authorize(
            $administrator,
            'marketplace.business_categories.create'
        );

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {
            $slug = Str::slug($data['name']);

            if (
                $slug === '' ||
                BusinessCategory::query()
                    ->where('slug', $slug)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'name' => 'This category identifier is invalid or already exists.',
                ]);
            }

            $category = BusinessCategory::query()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'icon' => $data['icon'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => false,
            ]);

            $this->audit->record(
                action: 'marketplace.business_category.created',
                userId: $administrator->id,
                entityType: 'business_category',
                entityId: $category->id,
                metadata: [
                    'business_category_id' => $category->id,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $category->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Business Category
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        int $id,
        array $data
    ): BusinessCategory {
        $this->permissions->authorize(
            $administrator,
            'marketplace.business_categories.update'
        );

        return DB::transaction(function () use (
            $administrator,
            $id,
            $data
        ) {
            $category = BusinessCategory::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $category->fill(
                array_intersect_key(
                    $data,
                    array_flip([
                        'name',
                        'description',
                        'icon',
                        'sort_order',
                    ])
                )
            );

            $changedFields = array_keys(
                $category->getDirty()
            );

            if (empty($changedFields)) {
                return $category;
            }

            $category->save();

            $this->audit->record(
                action: 'marketplace.business_category.updated',
                userId: $administrator->id,
                entityType: 'business_category',
                entityId: $category->id,
                metadata: [
                    'business_category_id' => $category->id,
                    'changed_fields' => $changedFields,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $category->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Activate or Deactivate Business Category
    |--------------------------------------------------------------------------
    */

    public function changeStatus(
        User $administrator,
        int $id,
        bool $active
    ): BusinessCategory {
        $this->permissions->authorize(
            $administrator,
            $active
                ? 'marketplace.business_categories.update'
                : 'marketplace.business_categories.archive'
        );

        return DB::transaction(function () use (
            $administrator,
            $id,
            $active
        ) {
            $category = BusinessCategory::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ((bool) $category->is_active === $active) {
                return $category;
            }

            $previousStatus = $category->is_active
                ? 'active'
                : 'inactive';

            $category->forceFill([
                'is_active' => $active,
            ])->save();

            $this->audit->record(
                action: $active
                    ? 'marketplace.business_category.activated'
                    : 'marketplace.business_category.deactivated',

                userId: $administrator->id,
                entityType: 'business_category',
                entityId: $category->id,

                metadata: [
                    'business_category_id' => $category->id,
                    'previous_status' => $previousStatus,
                    'new_status' => $active
                        ? 'active'
                        : 'inactive',
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $category->refresh();
        });
    }

}
