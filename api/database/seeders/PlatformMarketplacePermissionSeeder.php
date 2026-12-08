<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\PlatformAdminPermission;
use App\Services\AuditService;
use App\Services\AccessManagement\SuperAdministratorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlatformMarketplacePermissionSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | Implemented Marketplace Permissions
    |--------------------------------------------------------------------------
    */

    private const PERMISSIONS = [
        'marketplace.merchants.verification.view',
        'marketplace.merchants.verification.review',
        'marketplace.merchants.verification.submit',
    'marketplace.overview.view',
    'marketplace.activity.view',

        // Marketplace Storefront permissions
        'marketplace.stores.view',
        'marketplace.stores.create',
        'marketplace.stores.update',
        'marketplace.stores.approve',
        'marketplace.stores.reject',
        'marketplace.stores.suspend',
        'marketplace.stores.reactivate',

        // Merchant Management
        'marketplace.merchants.view',

        // Merchant Profile Management
        'marketplace.merchants.update',

        'marketplace.business_categories.view',
        'marketplace.business_categories.create',
        'marketplace.business_categories.update',
        'marketplace.business_categories.archive',
        // Product Catalogue Management
        'marketplace.products.view',
        'marketplace.products.create',
        'marketplace.products.update',
        'marketplace.categories.view',
        'marketplace.categories.create',
        'marketplace.categories.update',
        'marketplace.categories.archive',
        'marketplace.brands.view',
        'marketplace.brands.create',
        'marketplace.brands.update',
        'marketplace.brands.archive',
        'marketplace.inventory.view',
        'marketplace.inventory.history',

        // Commerce Management read permissions
        'marketplace.pricing.view',
        'marketplace.promotions.view',
        'marketplace.orders.view',
        'marketplace.returns.view',
        'marketplace.refunds.view',
        'marketplace.reviews.view',

        // Commerce Management permissions
        'marketplace.pricing.update',
        'marketplace.pricing.history',
        'marketplace.promotions.create',
        'marketplace.promotions.update',
        'marketplace.promotions.activate',
        'marketplace.promotions.archive',
        'marketplace.orders.update',
        'marketplace.orders.cancel',
        'marketplace.returns.create',
        'marketplace.returns.approve',
        'marketplace.returns.reject',
        'marketplace.returns.receive',
        'marketplace.returns.complete',
        'marketplace.refunds.process',
        'marketplace.reviews.moderate',
        'marketplace.reviews.remove',
    ];

    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Explicit Provisioning Approval
        |--------------------------------------------------------------------------
        */

        if (
            getenv('IVISION_MARKETPLACE_PERMISSION_PROVISIONING')
            !== 'approved'
        ) {
            throw new RuntimeException(
                'Explicit marketplace permission provisioning approval is required.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Identify Administrator and Grantor
        |--------------------------------------------------------------------------
        */

        $administratorId = filter_var(
            getenv('IVISION_MARKETPLACE_ADMIN_ID'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $grantorId = filter_var(
            getenv('IVISION_MARKETPLACE_GRANTOR_ID'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$administratorId || !$grantorId) {
            throw new RuntimeException(
                'Valid administrator and grantor IDs are required.'
            );
        }

        $administrator = User::query()
            ->find($administratorId);

        $grantor = User::query()
            ->find($grantorId);

        if (!$administrator || !$administrator->isAdmin()) {
            throw new RuntimeException(
                'The selected administrator is invalid.'
            );
        }

        if (
            !$grantor ||
            !app(SuperAdministratorService::class)
                ->isSuperAdministrator($grantor)
        ) {
            throw new RuntimeException(
                'The grantor must be an authorised Super Administrator.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Configured Permissions
        |--------------------------------------------------------------------------
        */

        $configured = array_keys(
            config('marketplace.permissions', [])
        );

        foreach (self::PERMISSIONS as $permission) {
            if (!in_array($permission, $configured, true)) {
                throw new RuntimeException(
                    "Unconfigured marketplace permission: {$permission}"
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Provision Marketplace Permissions
        |--------------------------------------------------------------------------
        */

        $profile = getenv('IVISION_MARKETPLACE_PERMISSION_PROFILE')
            ?: 'default';

        $permissions = match ($profile) {
            'default' => self::PERMISSIONS,

            'product_authoring' => [
                'marketplace.products.view',
                'marketplace.products.create',
                'marketplace.products.update',
            ],

            default => throw new RuntimeException(
                'Unknown marketplace permission profile.'
            ),
        };

        $created = 0;
        $existing = 0;

        DB::transaction(function () use (
            $administrator,
            $grantor,
            &$created,
            &$existing,
            $permissions
        ) {
            foreach ($permissions as $permission) {

                $record = PlatformAdminPermission::query()
                    ->firstOrCreate(
                        [
                            'user_id' => $administrator->id,
                            'permission' => $permission,
                        ],
                        [
                            'granted_by' => $grantor->id,
                            'granted_at' => now(),
                            'expires_at' => null,
                        ]
                    );

                if (!$record->wasRecentlyCreated) {
                    $existing++;
                    continue;
                }

                $created++;

                app(AuditService::class)->record(
                    action: 'marketplace.permission.granted',
                    userId: $grantor->id,
                    entityType: 'user',
                    entityId: $administrator->id,
                    metadata: [
                        'module' => 'marketplace',
                        'permission' => $permission,
                        'granted_by' => $grantor->id,
                        'source' => 'database_seeder',
                        'outcome' => 'success',
                    ]
                );
            }
        });

        /*
        |--------------------------------------------------------------------------
        | Provisioning Summary
        |--------------------------------------------------------------------------
        */

        $this->command?->info(
            'IVISION Marketplace Permission Provisioning'
        );

        $this->command?->info(
            'Database: ' . DB::connection()->getDatabaseName()
        );

        $this->command?->info(
            'Administrator ID: ' . $administrator->id
        );

        $this->command?->info(
            'Grantor ID: ' . $grantor->id
        );

        $this->command?->info(
            'New permissions: ' . $created
        );

        $this->command?->info(
            'Existing permissions preserved: ' . $existing
        );
    }
}
