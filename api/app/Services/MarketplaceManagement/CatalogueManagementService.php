<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Brand;
use App\Models\Category;
use App\Models\BusinessCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogueManagementService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    private function model(string $resource): string
    {
        return match ($resource) {
            'categories' => Category::class,
            'brands' => Brand::class,
            default => throw new \InvalidArgumentException(
                'Invalid catalogue resource.'
            ),
        };
    }

    private function entity(string $resource): string
    {
        return match ($resource) {
            'categories' => 'product_category',
            'brands' => 'brand',
        };
    }

    private function query(string $resource): Builder
    {
        $model = $this->model($resource);

        $query = $model::query()
            ->withCount('products');

        if ($resource === 'categories') {
            $query->with('businessCategory:id,name,slug');
        } else {
            $query->addSelect([
                'storefronts_count' => DB::table('stores')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('stores.brand_id', 'brands.id'),
            ]);
        }

        return $query;
    }

    private function authorize(
        User $administrator,
        string $resource,
        string $operation
    ): void {
        $this->model($resource);

        $this->permissions->authorize(
            $administrator,
            "marketplace.{$resource}.{$operation}"
        );
    }

    public function statistics(
        User $administrator,
        string $resource
    ): array {
        $this->authorize($administrator, $resource, 'view');

        $model = $this->model($resource);

        return [
            'total' => $model::count(),

            'active' => $model::where('is_active', true)
                ->count(),

            'archived' => $model::where('is_active', false)
                ->count(),

            'with_products' => $model::has('products')
                ->count(),

            'generated_at' => now()->toISOString(),
        ];
    }

    public function index(
        User $administrator,
        string $resource,
        array $filters
    ): array {
        $this->authorize($administrator, $resource, 'view');

        $query = $this->query($resource);

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true);
        }

        if (($filters['status'] ?? null) === 'archived') {
            $query->where('is_active', false);
        }

        if (
            $resource === 'categories' &&
            ! empty($filters['business_category_id'])
        ) {
            $query->where(
                'business_category_id',
                $filters['business_category_id']
            );
        }

        $allowedSorts = [
            'id',
            'name',
            'created_at',
            'updated_at',
        ];

        $sort = $filters['sort_by'] ?? 'name';

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        $direction = ($filters['sort_direction'] ?? 'asc')
            === 'desc' ? 'desc' : 'asc';

        $records = $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(
                min(100, max(1, (int) ($filters['per_page'] ?? 25)))
            );

        return [
            'records' => $records->items(),

            'pagination' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'from' => $records->firstItem(),
                'to' => $records->lastItem(),
            ],
        ];
    }

    public function show(
        User $administrator,
        string $resource,
        int $id
    ): Model {
        $this->authorize($administrator, $resource, 'view');

        return $this->query($resource)->findOrFail($id);
    }

    public function options(
        User $administrator,
        string $resource
    ): array {
        $this->authorize($administrator, $resource, 'view');

        return [
            'business_categories' => $resource === 'categories'
                ? BusinessCategory::active()
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug'])
                : [],
        ];
    }

    public function capabilities(
        User $administrator,
        string $resource
    ): array {
        $this->authorize($administrator, $resource, 'view');

        return [
            'can_view' => true,

            'can_create' => $this->permissions->has(
                $administrator,
                "marketplace.{$resource}.create"
            ),

            'can_update' => $this->permissions->has(
                $administrator,
                "marketplace.{$resource}.update"
            ),

            'can_archive' => $this->permissions->has(
                $administrator,
                "marketplace.{$resource}.archive"
            ),

            'can_reactivate' => $this->permissions->has(
                $administrator,
                "marketplace.{$resource}.update"
            ),
        ];
    }

    public function create(
        User $administrator,
        string $resource,
        array $data
    ): Model {
        $this->authorize($administrator, $resource, 'create');

        return DB::transaction(function () use (
            $administrator,
            $resource,
            $data
        ) {
            $model = $this->model($resource);

            $slug = Str::slug($data['name']);

            if (
                $slug === '' ||
                $model::where('slug', $slug)->exists()
            ) {
                throw ValidationException::withMessages([
                    'name' => 'This catalogue name is unavailable.',
                ]);
            }

            $attributes = [
                'name' => $data['name'],
                'slug' => $slug,
            ];

            if ($resource === 'categories') {
                $industry = BusinessCategory::active()
                    ->lockForUpdate()
                    ->findOrFail($data['business_category_id']);

                $attributes['business_category_id'] = $industry->id;
                $attributes['type'] = $industry->slug;
                $attributes['description'] =
                    $data['description'] ?? null;
            }

            $record = new $model();

            $record->fill($attributes);

            $record->forceFill([
                'is_active' => true,
                'status_version' => 0,
            ]);

            $record->save();

            $this->recordAudit(
                $administrator,
                $resource,
                $record,
                'created'
            );

            return $record->refresh();
        });
    }

    public function update(
        User $administrator,
        string $resource,
        int $id,
        array $data
    ): Model {
        $this->authorize($administrator, $resource, 'update');

        return DB::transaction(function () use (
            $administrator,
            $resource,
            $id,
            $data
        ) {
            $model = $this->model($resource);

            $record = $model::query()
                ->lockForUpdate()
                ->findOrFail($id);

            abort_unless(
                (bool) $record->is_active,
                422,
                'Reactivate this record before editing it.'
            );

            if ($resource === 'brands') {
                abort_if(
                    DB::table('stores')
                        ->where('brand_id', $id)
                        ->exists(),
                    422,
                    'Storefront-linked brands cannot be renamed here.'
                );
            }

            $allowed = $resource === 'categories'
                ? ['name', 'description']
                : ['name'];

            $record->fill(
                array_intersect_key(
                    $data,
                    array_flip($allowed)
                )
            );

            $changed = array_keys($record->getDirty());

            if ($changed === []) {
                return $record;
            }

            $record->save();

            $this->recordAudit(
                $administrator,
                $resource,
                $record,
                'updated',
                ['changed_fields' => $changed]
            );

            return $record->refresh();
        });
    }

    public function changeStatus(
        User $administrator,
        string $resource,
        int $id,
        bool $active,
        int $version
    ): Model {
        $this->authorize(
            $administrator,
            $resource,
            $active ? 'update' : 'archive'
        );

        return DB::transaction(function () use (
            $administrator,
            $resource,
            $id,
            $active,
            $version
        ) {
            $model = $this->model($resource);

            $record = $model::query()
                ->lockForUpdate()
                ->findOrFail($id);

            abort_if(
                (int) $record->status_version !== $version,
                409,
                'The record has changed. Refresh and try again.'
            );

            abort_if(
                (bool) $record->is_active === $active,
                422,
                'The requested status is already applied.'
            );

            if (! $active) {
                abort_if(
                    $record->products()->exists(),
                    422,
                    'Records linked to products cannot be archived.'
                );

                if ($resource === 'brands') {
                    abort_if(
                        DB::table('stores')
                            ->where('brand_id', $id)
                            ->exists(),
                        422,
                        'Storefront-linked brands cannot be archived.'
                    );
                }
            }

            if ($active && $resource === 'categories') {
                abort_unless(
                    BusinessCategory::active()
                        ->whereKey($record->business_category_id)
                        ->exists(),
                    422,
                    'The associated business category must be active.'
                );
            }

            $record->forceFill([
                'is_active' => $active,
                'archived_at' => $active ? null : now(),
                'archived_by' => $active ? null : $administrator->id,
                'status_version' => $version + 1,
            ])->save();

            $this->recordAudit(
                $administrator,
                $resource,
                $record,
                $active ? 'reactivated' : 'archived',
                [
                    'previous_status' => $active
                        ? 'archived' : 'active',

                    'new_status' => $active
                        ? 'active' : 'archived',

                    'status_version' => $version + 1,
                ]
            );

            return $record->refresh();
        });
    }

    private function recordAudit(
        User $administrator,
        string $resource,
        Model $record,
        string $event,
        array $metadata = []
    ): void {
        $entity = $this->entity($resource);

        $this->audit->record(
            action: "marketplace.{$entity}.{$event}",
            userId: $administrator->id,
            entityType: $entity,
            entityId: $record->id,
            metadata: array_merge($metadata, [
                'outcome' => 'success',
                'source' => 'marketplace_administration',
            ])
        );
    }
}
