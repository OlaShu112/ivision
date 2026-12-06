<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MerchantProfileService
{
    private const EDITABLE_FIELDS = [
        'legal_business_name',
        'business_registration_number',
        'business_email',
        'business_phone',
        'country_code',
    ];

    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Independent Merchant Eligibility
    |--------------------------------------------------------------------------
    */

    private function eligibleStorefront(
        int $merchantId
    ): Store {
        return Store::query()
            ->where('user_id', $merchantId)
            ->where('is_main', false)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Initialise Merchant Profile
    |--------------------------------------------------------------------------
    */

    public function initialise(
        int $merchantId
    ): MarketplaceMerchantProfile {
        return DB::transaction(function () use (
            $merchantId
        ) {

            $this->eligibleStorefront($merchantId);

            return MarketplaceMerchantProfile::query()
                ->firstOrCreate([
                    'user_id' => $merchantId,
                ])
                ->refresh();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Merchant Profile
    |--------------------------------------------------------------------------
    */

    public function show(
        User $administrator,
        int $merchantId
    ): array {
        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.view'
        );

        $store = Store::query()
            ->where('user_id', $merchantId)
            ->where('is_main', false)
            ->firstOrFail();

        $profile = MarketplaceMerchantProfile::query()
            ->where('user_id', $merchantId)
            ->first();

        return [

            'merchant_id' => $merchantId,

            'store_id' => $store->id,

            'storefront_status' => $store->status,

            'profile_initialised' => $profile !== null,

            'profile' => $profile
                ? $this->present($profile)
                : null,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Update Merchant Business Information
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        int $merchantId,
        array $data
    ): MarketplaceMerchantProfile {
        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.update'
        );

        return DB::transaction(function () use (
            $administrator,
            $merchantId,
            $data
        ) {

            $store = $this->eligibleStorefront(
                $merchantId
            );

            $profile = MarketplaceMerchantProfile::query()
                ->firstOrCreate([
                    'user_id' => $merchantId,
                ]);

            $profile = MarketplaceMerchantProfile::query()
                ->lockForUpdate()
                ->findOrFail($profile->id);

            $allowed = array_intersect_key(
                $data,
                array_flip(self::EDITABLE_FIELDS)
            );

            $profile->fill($allowed);

            $changedFields = array_keys(
                $profile->getDirty()
            );

            if (empty($changedFields)) {
                return $profile->refresh();
            }

            /*
             * Protect information already subject
             * to verification or pending review.
             */

            if (in_array(
                $profile->verification_status,
                ['pending', 'verified'],
                true
            )) {
                throw ValidationException::withMessages([
                    'merchant' =>
                        'Verified or pending merchant information '
                        . 'requires a controlled verification review.',
                ]);
            }

            $profile->save();

            $this->audit->record(
                action: 'marketplace.merchant.profile_updated',
                storeId: $store->id,
                userId: $administrator->id,
                entityType: 'merchant',
                entityId: $merchantId,
                metadata: [
                    'changed_fields' => $changedFields,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $profile->refresh();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Safe Merchant Profile Representation
    |--------------------------------------------------------------------------
    */

    public function present(
        MarketplaceMerchantProfile $profile
    ): array {
        return [

            'id' => $profile->id,

            'user_id' => $profile->user_id,

            'merchant_reference' =>
                $profile->merchant_reference,

            'legal_business_name' =>
                $profile->legal_business_name,

            'business_registration_number' =>
                $profile->business_registration_number,

            'business_email' =>
                $profile->business_email,

            'business_phone' =>
                $profile->business_phone,

            'country_code' =>
                $profile->country_code,

            'status' => $profile->status,

            'verification_status' =>
                $profile->verification_status,

            'verified_at' =>
                $profile->verified_at?->toIso8601String(),

            'suspended_at' =>
                $profile->suspended_at?->toIso8601String(),

            'reactivated_at' =>
                $profile->reactivated_at?->toIso8601String(),

            'status_version' =>
                $profile->status_version,

            'verification_version' =>
                $profile->verification_version,

            'created_at' =>
                $profile->created_at?->toIso8601String(),

            'updated_at' =>
                $profile->updated_at?->toIso8601String(),

        ];
    }
}
