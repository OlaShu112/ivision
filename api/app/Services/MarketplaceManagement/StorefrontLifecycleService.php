<?php

namespace App\Services\MarketplaceManagement;

use App\Models\Store;
use App\Models\User;
use App\Services\StoreNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StorefrontLifecycleService
{
    private const OPERATIONS = [
        'approve' => [
            'from' => 'pending',
            'to' => 'active',
            'event' => 'approved',
        ],

        'reject' => [
            'from' => 'pending',
            'to' => 'rejected',
            'event' => 'rejected',
        ],

        'suspend' => [
            'from' => 'active',
            'to' => 'suspended',
            'event' => 'suspended',
        ],

        'reactivate' => [
            'from' => 'suspended',
            'to' => 'active',
            'event' => 'reactivated',
        ],
    ];

    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit,
        private readonly StoreNotificationService $notifications
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Storefront Lifecycle Management
    |--------------------------------------------------------------------------
    */

    public function transition(
        User $administrator,
        int $storeId,
        string $operation,
        array $data
    ): Store {

        abort_unless(
            isset(self::OPERATIONS[$operation]),
            422,
            'Unsupported storefront operation.'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.stores.' . $operation
        );

        $transition = self::OPERATIONS[$operation];

        return DB::transaction(function () use (
            $administrator,
            $storeId,
            $operation,
            $transition,
            $data
        ) {

            $store = Store::query()
                ->lockForUpdate()
                ->findOrFail($storeId);

            $previousStatus = $store->status;

            $newStatus = $transition['to'];

            /*
            |--------------------------------------------------------------------------
            | Concurrent Update Protection
            |--------------------------------------------------------------------------
            */

            abort_if(
                (int) $store->status_version !==
                (int) $data['status_version'],
                409,
                'The storefront has changed. Refresh and try again.'
            );

            /*
            |--------------------------------------------------------------------------
            | Protect Main IVISION Storefront
            |--------------------------------------------------------------------------
            */

            if ($store->is_main && $newStatus !== 'active') {

                throw ValidationException::withMessages([
                    'status' =>
                        'The main IVISION storefront must remain active.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Lifecycle Transition
            |--------------------------------------------------------------------------
            */

            if ($previousStatus !== $transition['from']) {

                throw ValidationException::withMessages([
                    'status' =>
                        "Cannot {$operation} a {$previousStatus} storefront.",
                ]);
            }

            $reason = trim(
                (string) ($data['reason'] ?? '')
            );

            if (
                in_array(
                    $operation,
                    ['reject', 'suspend'],
                    true
                ) &&
                mb_strlen($reason) < 5
            ) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'A reason of at least five characters is required.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare Status Update
            |--------------------------------------------------------------------------
            */

            $firstApproval =
                $operation === 'approve' &&
                $store->approved_at === null;

            $updates = [
                'status' => $newStatus,

                'status_version' =>
                    $store->status_version + 1,
            ];

            if ($firstApproval) {

                $updates['approved_at'] = now();

                $updates['approved_by'] =
                    $administrator->id;
            }

            if ($operation === 'reject') {

                $updates['rejected_at'] = now();

                $updates['rejected_by'] =
                    $administrator->id;

                $updates['rejection_reason'] =
                    $reason;
            }

            if ($operation === 'suspend') {

                $updates['suspended_at'] = now();

                $updates['suspended_by'] =
                    $administrator->id;

                $updates['suspension_reason'] =
                    $reason;
            }

            $store->update($updates);

            /*
            |--------------------------------------------------------------------------
            | Marketplace Audit Record
            |--------------------------------------------------------------------------
            */

            $this->audit->record(
                action:
                    'marketplace.storefront.' .
                    $transition['event'],

                storeId: $store->id,

                userId: $administrator->id,

                entityType: 'storefront',

                entityId: $store->id,

                metadata: [
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                    'status_version' => $store->status_version,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Existing IVISION Notifications
            |--------------------------------------------------------------------------
            */

            match ($operation) {

                'approve', 'reactivate' =>
                    $this->notifications->approved(
                        $store,
                        $firstApproval
                    ),

                'reject' =>
                    $this->notifications->rejected($store),

                'suspend' =>
                    $this->notifications->suspended($store),
            };

            return $store->refresh();

        }, 3);
    }
}
