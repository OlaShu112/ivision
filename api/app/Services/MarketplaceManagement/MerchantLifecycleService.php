<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use App\Models\MarketplaceMerchantStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MerchantLifecycleService
{
    private const OPERATIONS = [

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
        private readonly MarketplaceAuditService $audit
    ) {
    }

    private function authorizeView(User $administrator): void
    {
        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.view'
        );
    }

    private function storefront(
        int $merchantId,
        bool $lock = false
    ): Store {
        $query = Store::query()
            ->where('user_id', $merchantId)
            ->where('is_main', false);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function profile(
        int $merchantId,
        bool $lock = false
    ): MarketplaceMerchantProfile {
        $query = MarketplaceMerchantProfile::query()
            ->where('user_id', $merchantId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Lifecycle Information
    |--------------------------------------------------------------------------
    */

    public function show(
        User $administrator,
        int $merchantId
    ): array {
        $this->authorizeView($administrator);

        $store = $this->storefront($merchantId);

        $profile = MarketplaceMerchantProfile::query()
            ->where('user_id', $merchantId)
            ->first();

        $enabled = (bool) config(
            'marketplace.merchant_lifecycle_enabled',
            false
        );

        return [
            'merchant_id' => $merchantId,
            'store_id' => $store->id,
            'storefront_status' => $store->status,

            'profile_initialised' => $profile !== null,

            'merchant_status' => $profile?->status,

            'verification_status' =>
                $profile?->verification_status,

            'status_version' =>
                $profile?->status_version,

            'suspended_at' =>
                $profile?->suspended_at?->toISOString(),

            'reactivated_at' =>
                $profile?->reactivated_at?->toISOString(),

            'lifecycle_enabled' => $enabled,

            'capabilities' => [

                'can_suspend' =>
                    $enabled &&
                    $profile?->status === 'active' &&
                    $this->permissions->has(
                        $administrator,
                        'marketplace.merchants.suspend'
                    ),

                'can_reactivate' =>
                    $enabled &&
                    $profile?->status === 'suspended' &&
                    $this->permissions->has(
                        $administrator,
                        'marketplace.merchants.reactivate'
                    ),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Status History
    |--------------------------------------------------------------------------
    */

    public function history(
        User $administrator,
        int $merchantId
    ): array {
        $this->authorizeView($administrator);

        $this->storefront($merchantId);

        $profile = MarketplaceMerchantProfile::query()
            ->where('user_id', $merchantId)
            ->first();

        if (!$profile) {
            return [
                'history' => [],
                'pagination' => null,
            ];
        }

        $history = DB::table(
            'marketplace_merchant_status_history as history'
        )
            ->leftJoin(
                'users as administrators',
                'administrators.id',
                '=',
                'history.performed_by'
            )
            ->where(
                'history.merchant_profile_id',
                $profile->id
            )
            ->select([
                'history.id',
                'history.previous_status',
                'history.new_status',
                'history.performed_by',
                'history.status_version',
                'history.created_at',

                'administrators.name as administrator_name',
            ])
            ->orderByDesc('history.status_version')
            ->paginate(25);

        return [
            'history' => $history->items(),

            'pagination' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'total' => $history->total(),
                'per_page' => $history->perPage(),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Lifecycle Transition
    |--------------------------------------------------------------------------
    */

    public function transition(
        User $administrator,
        int $merchantId,
        string $operation,
        array $data
    ): array {
        $this->authorizeView($administrator);

        abort_unless(
            isset(self::OPERATIONS[$operation]),
            422,
            'Invalid merchant lifecycle operation.'
        );

        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.' . $operation
        );

        abort_unless(
            config(
                'marketplace.merchant_lifecycle_enabled',
                false
            ),
            403,
            'Merchant lifecycle operations are disabled.'
        );

        $reason = trim(
            (string) ($data['reason'] ?? '')
        );

        if (
            mb_strlen($reason) < 10 ||
            mb_strlen($reason) > 2000
        ) {
            throw ValidationException::withMessages([
                'reason' =>
                    'A reason between 10 and 2000 characters is required.',
            ]);
        }

        $transition = self::OPERATIONS[$operation];

        DB::transaction(function () use (
            $administrator,
            $merchantId,
            $data,
            $reason,
            $transition,
            $operation
        ) {
            $store = $this->storefront(
                $merchantId,
                true
            );

            $profile = $this->profile(
                $merchantId,
                true
            );

            abort_if(
                $profile->status_version !==
                    (int) $data['status_version'],
                409,
                'Merchant status has changed. Refresh and retry.'
            );

            if ($profile->status !== $transition['from']) {
                throw ValidationException::withMessages([
                    'status' =>
                        'This merchant status transition is not permitted.',
                ]);
            }

            $previousStatus = $profile->status;

            $newVersion = $profile->status_version + 1;

            $changes = [
                'status' => $transition['to'],
                'status_version' => $newVersion,
            ];

            if ($operation === 'suspend') {
                $changes = array_merge($changes, [
                    'suspended_at' => now(),
                    'suspended_by' => $administrator->id,
                    'suspension_reason' => $reason,
                ]);
            }

            if ($operation === 'reactivate') {
                $changes = array_merge($changes, [
                    'reactivated_at' => now(),
                    'reactivated_by' => $administrator->id,
                ]);
            }

            $profile->forceFill($changes)->save();

            $history = new MarketplaceMerchantStatusHistory();

            $history->forceFill([
                'merchant_profile_id' => $profile->id,
                'previous_status' => $previousStatus,
                'new_status' => $transition['to'],
                'reason' => $reason,
                'performed_by' => $administrator->id,
                'status_version' => $newVersion,
                'created_at' => now(),
            ])->save();

            $this->audit->record(
                action: 'marketplace.merchant.'
                    . $transition['event'],

                storeId: $store->id,

                userId: $administrator->id,

                entityType: 'merchant',

                entityId: $merchantId,

                metadata: [
                    'previous_status' => $previousStatus,
                    'new_status' => $transition['to'],
                    'status_version' => $newVersion,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

        }, 3);

        return $this->show(
            $administrator,
            $merchantId
        );
    }
}
