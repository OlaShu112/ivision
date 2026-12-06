<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Brand;
use App\Models\BusinessCategory;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreNotificationService;
use App\Services\WebsiteTemplateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StorefrontWriteService
{
    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit,
        private readonly StoreNotificationService $notifications,
        private readonly WebsiteTemplateService $templates
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Eligible Storefront Owners
    |--------------------------------------------------------------------------
    */

    public function eligibleOwners(
        User $administrator,
        string $search = ''
    ): array {

        $this->permissions->authorize(
            $administrator,
            'marketplace.stores.create'
        );

        $query = DB::table('users')
            ->where('users.role', 'customer')
            ->whereNotExists(function ($builder) {

                $builder->selectRaw('1')
                    ->from('stores')
                    ->whereColumn(
                        'stores.user_id',
                        'users.id'
                    );
            });

        $search = trim($search);

        if ($search !== '') {

            $pattern = '%' . $search . '%';

            $query->where(function ($builder) use ($pattern) {

                $builder
                    ->where('users.name', 'like', $pattern)
                    ->orWhere('users.email', 'like', $pattern);
            });
        }

        return $query
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->limit(50)
            ->get([
                'users.id',
                'users.name',
                'users.email',
            ])
            ->toArray();
    }

    /*
    |--------------------------------------------------------------------------
    | Create Storefront
    |--------------------------------------------------------------------------
    */

    public function create(
        User $administrator,
        array $data
    ): Store {

        $this->permissions->authorize(
            $administrator,
            'marketplace.stores.create'
        );

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {

            /*
            |--------------------------------------------------------------------------
            | Validate and Lock Business Owner
            |--------------------------------------------------------------------------
            */

            $owner = User::query()
                ->where('role', 'customer')
                ->lockForUpdate()
                ->findOrFail($data['user_id']);

            if (
                Store::query()
                    ->where('user_id', $owner->id)
                    ->exists()
            ) {

                throw ValidationException::withMessages([
                    'user_id' =>
                        'This customer already owns a storefront.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Business Category
            |--------------------------------------------------------------------------
            */

            $category = BusinessCategory::active()
                ->lockForUpdate()
                ->find($data['business_category_id']);

            if (! $category) {

                throw ValidationException::withMessages([
                    'business_category_id' =>
                        'The selected business category is unavailable.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Business Names
            |--------------------------------------------------------------------------
            */

            $name = trim($data['name']);

            if (
                Store::where('name', $name)->exists() ||
                Brand::where('name', $name)->exists()
            ) {

                throw ValidationException::withMessages([
                    'name' =>
                        'This business name is already registered.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Create Storefront Brand
            |--------------------------------------------------------------------------
            */

            $brand = Brand::create([
                'name' => $name,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Create Pending Storefront
            |--------------------------------------------------------------------------
            */

            $store = Store::create([
                'user_id' => $owner->id,

                'brand_id' => $brand->id,

                'business_category_id' => $category->id,

                'name' => $name,

                'type' => $category->slug,

                'tagline' => $data['tagline'] ?? null,

                'accent' => $data['accent'] ?? '#1a1a1a',

                'status' => 'pending',

                'status_version' => 0,

                'is_main' => false,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Initialise Payment Configuration
            |--------------------------------------------------------------------------
            */

            $store->paymentSetting()->create([
                'payment_mode' => $data['payment_mode'],

                'provider' =>
                    $data['payment_mode'] === 'platform'
                        ? 'stripe_connect'
                        : null,

                'status' => 'pending_setup',

                'checkout_enabled' => false,

                'preference_changed_at' => now(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Initialise Existing Website Infrastructure
            |--------------------------------------------------------------------------
            */

            $this->templates->initialise($store);

            /*
            |--------------------------------------------------------------------------
            | Record Marketplace Activity
            |--------------------------------------------------------------------------
            */

            $this->audit->record(
                action: 'marketplace.storefront.created',

                storeId: $store->id,

                userId: $administrator->id,

                entityType: 'storefront',

                entityId: $store->id,

                metadata: [
                    'new_status' => 'pending',
                    'status_version' => 0,
                    'business_category_id' => $category->id,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Register Application Notifications
            |--------------------------------------------------------------------------
            */

            $this->notifications->applicationSubmitted(
                $store
            );

            return $store->refresh();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Storefront
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        int $storeId,
        array $data
    ): Store {

        $this->permissions->authorize(
            $administrator,
            'marketplace.stores.update'
        );

        return DB::transaction(function () use (
            $administrator,
            $storeId,
            $data
        ) {

            $store = Store::query()
                ->lockForUpdate()
                ->findOrFail($storeId);

            /*
            |--------------------------------------------------------------------------
            | Explicit Editable Fields
            |--------------------------------------------------------------------------
            */

            $allowed = [
                'tagline',
                'accent',
            ];

            $updates = array_intersect_key(
                $data,
                array_flip($allowed)
            );

            $store->fill($updates);

            $changedFields = array_keys(
                $store->getDirty()
            );

            if ($changedFields === []) {
                return $store;
            }

            $store->save();

            /*
            |--------------------------------------------------------------------------
            | Record Storefront Update
            |--------------------------------------------------------------------------
            */

            $this->audit->record(
                action: 'marketplace.storefront.updated',

                storeId: $store->id,

                userId: $administrator->id,

                entityType: 'storefront',

                entityId: $store->id,

                metadata: [
                    'changed_fields' => $changedFields,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $store->refresh();

        }, 3);
    }
}
