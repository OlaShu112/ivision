<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use App\Services\MarketplaceManagement\MerchantProfileService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MerchantProfileTest extends MarketplaceTestCase
{
    private const URL =
        '/api/admin/marketplace/merchants';

    private const VIEW =
        'marketplace.merchants.view';

    private const UPDATE =
        'marketplace.merchants.update';

    private function merchant(
        array $attributes = []
    ): Store {
        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $reference = Str::lower(
            Str::random(12)
        );

        return Store::query()->create(
            array_merge([
                'user_id' => $owner->id,
                'name' => "Merchant {$reference}",
                'slug' => "merchant-{$reference}",
                'type' => 'clothing',
                'status' => 'active',
                'status_version' => 0,
                'is_main' => false,
                'accent' => '#172033',
            ], $attributes)
        );
    }

    private function authorizeAdministrator(
        array $permissions = [
            self::VIEW,
            self::UPDATE,
        ]
    ): User {
        $administrator = $this->administrator(
            $permissions
        );

        $this->authenticate($administrator);

        return $administrator;
    }

    private function profileUrl(
        Store $store
    ): string {
        return self::URL
            . '/'
            . $store->user_id
            . '/profile';
    }

    /*
    |--------------------------------------------------------------------------
    | Profile Initialisation
    |--------------------------------------------------------------------------
    */

    public function test_merchant_profile_can_be_initialised(): void
    {
        $store = $this->merchant();

        $profile = app(
            MerchantProfileService::class
        )->initialise($store->user_id);

        $this->assertSame(
            $store->user_id,
            $profile->user_id
        );

        $this->assertSame(
            'active',
            $profile->status
        );

        $this->assertSame(
            'unverified',
            $profile->verification_status
        );

        $this->assertStringStartsWith(
            'MRC-',
            $profile->merchant_reference
        );
    }

    public function test_profile_initialisation_is_idempotent(): void
    {
        $store = $this->merchant();

        $service = app(
            MerchantProfileService::class
        );

        $first = $service->initialise(
            $store->user_id
        );

        $second = $service->initialise(
            $store->user_id
        );

        $this->assertSame(
            $first->id,
            $second->id
        );

        $this->assertSame(
            1,
            MarketplaceMerchantProfile::query()
                ->where('user_id', $store->user_id)
                ->count()
        );
    }

    public function test_profile_initialisation_preserves_existing_information(): void
    {
        $store = $this->merchant();

        $service = app(
            MerchantProfileService::class
        );

        $profile = $service->initialise(
            $store->user_id
        );

        $profile->update([
            'legal_business_name' => 'Existing Legal Name',
        ]);

        $result = $service->initialise(
            $store->user_id
        );

        $this->assertSame(
            'Existing Legal Name',
            $result->legal_business_name
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Profile Retrieval
    |--------------------------------------------------------------------------
    */

    public function test_uninitialised_profile_can_be_viewed_without_creating_records(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->getJson(
            $this->profileUrl($store)
        )
            ->assertOk()
            ->assertJsonPath(
                'data.profile_initialised',
                false
            )
            ->assertJsonPath(
                'data.profile',
                null
            );

        $this->assertDatabaseMissing(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
            ]
        );
    }

    public function test_initialised_profile_can_be_viewed(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $profile = app(
            MerchantProfileService::class
        )->initialise($store->user_id);

        $this->getJson(
            $this->profileUrl($store)
        )
            ->assertOk()
            ->assertJsonPath(
                'data.profile_initialised',
                true
            )
            ->assertJsonPath(
                'data.profile.merchant_reference',
                $profile->merchant_reference
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Profile Updates
    |--------------------------------------------------------------------------
    */

    public function test_authorised_administrator_can_update_profile(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'IVISION Test Business Ltd',
                'business_registration_number' => '12345678',
                'business_email' => 'business@example.com',
                'business_phone' => '+447400123456',
                'country_code' => 'gb',
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'data.legal_business_name',
                'IVISION Test Business Ltd'
            )
            ->assertJsonPath(
                'data.country_code',
                'GB'
            );

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'legal_business_name' => 'IVISION Test Business Ltd',
                'country_code' => 'GB',
            ]
        );
    }

    public function test_profile_update_preserves_customer_identity(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $owner = User::findOrFail(
            $store->user_id
        );

        $original = $owner->only([
            'name',
            'email',
            'phone',
            'role',
        ]);

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Updated Business',
                'business_email' => 'merchant@example.com',
            ]
        )->assertOk();

        $this->assertSame(
            $original,
            $owner->refresh()->only([
                'name',
                'email',
                'phone',
                'role',
            ])
        );
    }

    public function test_profile_update_preserves_storefront_status(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant([
            'status' => 'pending',
        ]);

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Pending Business',
            ]
        )->assertOk();

        $this->assertSame(
            'pending',
            $store->refresh()->status
        );
    }

    public function test_profile_update_creates_audit_record(): void
    {
        $administrator = $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Audited Business',
            ]
        )->assertOk();

        $this->assertDatabaseHas(
            'audit_logs',
            [
                'action' => 'marketplace.merchant.profile_updated',
                'store_id' => $store->id,
                'user_id' => $administrator->id,
                'entity_type' => 'merchant',
                'entity_id' => $store->user_id,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protected Information
    |--------------------------------------------------------------------------
    */

    public function test_customer_identity_fields_cannot_be_changed(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'email' => 'unauthorised@example.com',
                'role' => 'admin',
                'password' => 'UnauthorisedPassword',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'role',
                'password',
            ]);
    }

    public function test_governance_fields_cannot_be_changed_directly(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'status' => 'suspended',
                'verification_status' => 'verified',
                'verified_by' => 1,
                'status_version' => 100,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'status',
                'verification_status',
                'verified_by',
                'status_version',
            ]);
    }

    public function test_verified_information_cannot_be_edited_directly(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $profile = app(
            MerchantProfileService::class
        )->initialise($store->user_id);

        $profile->forceFill([
            'legal_business_name' => 'Verified Business',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ])->save();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Changed Business',
            ]
        )->assertUnprocessable();

        $this->assertSame(
            'Verified Business',
            $profile->refresh()->legal_business_name
        );
    }

    public function test_pending_verification_information_is_protected(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $profile = app(
            MerchantProfileService::class
        )->initialise($store->user_id);

        $profile->forceFill([
            'verification_status' => 'pending',
        ])->save();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Changed Business',
            ]
        )->assertUnprocessable();
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Eligibility
    |--------------------------------------------------------------------------
    */

    public function test_main_storefront_cannot_be_given_merchant_profile(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant([
            'is_main' => true,
        ]);

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Main Business',
            ]
        )->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    */

    public function test_view_permission_does_not_allow_profile_updates(): void
    {
        $this->authorizeAdministrator([
            self::VIEW,
        ]);

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Unauthorised Update',
            ]
        )->assertForbidden();
    }

    public function test_update_permission_alone_is_insufficient(): void
    {
        $this->authorizeAdministrator([
            self::UPDATE,
        ]);

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Unauthorised Update',
            ]
        )->assertForbidden();
    }

    public function test_guest_cannot_update_merchant_profile(): void
    {
        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Guest Update',
            ]
        )->assertUnauthorized();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Capabilities
    |--------------------------------------------------------------------------
    */

    public function test_view_only_administrator_has_read_only_capabilities(): void
    {
        $this->authorizeAdministrator([
            self::VIEW,
        ]);

        $this->getJson(
            self::URL . '/capabilities'
        )
            ->assertOk()
            ->assertJsonPath('data.can_view', true)
            ->assertJsonPath('data.can_update', false)
            ->assertJsonPath('data.can_suspend', false)
            ->assertJsonPath('data.can_verify', false);
    }

    public function test_authorised_editor_has_update_capability(): void
    {
        $this->authorizeAdministrator();

        $this->getJson(
            self::URL . '/capabilities'
        )
            ->assertOk()
            ->assertJsonPath('data.can_update', true)
            ->assertJsonPath('data.can_suspend', false)
            ->assertJsonPath('data.can_reactivate', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Merchant Directory Integration
    |--------------------------------------------------------------------------
    */

    public function test_merchant_can_be_found_using_merchant_reference(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $profile = app(
            MerchantProfileService::class
        )->initialise($store->user_id);

        $this->getJson(
            self::URL
            . '?search='
            . urlencode($profile->merchant_reference)
        )
            ->assertOk()
            ->assertJsonPath(
                'data.pagination.total',
                1
            )
            ->assertJsonPath(
                'data.merchants.0.merchant_reference',
                $profile->merchant_reference
            );
    }

    public function test_directory_supports_verification_status_filter(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        app(
            MerchantProfileService::class
        )->initialise($store->user_id);

        $this->getJson(
            self::URL
            . '?verification_status=unverified&search='
            . urlencode($store->name)
        )
            ->assertOk()
            ->assertJsonPath(
                'data.pagination.total',
                1
            );
    }

    public function test_invalid_business_email_is_rejected(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'business_email' => 'invalid-email',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'business_email',
            ]);
    }


    /*
    |--------------------------------------------------------------------------
    | International Business Information Validation
    |--------------------------------------------------------------------------
    */

    public function test_invalid_country_code_is_rejected(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'ZZ',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'country_code',
            ]);
    }

    public function test_null_country_code_is_rejected(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => null,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'country_code',
            ]);
    }

    public function test_invalid_international_phone_is_rejected(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'business_phone' => '+44123',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'business_phone',
            ]);
    }

    public function test_national_only_phone_is_rejected(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'GB',
                'business_phone' => '07400123456',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'business_phone',
            ]);
    }

    public function test_uk_phone_is_persisted_in_e164_format(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'gb',
                'business_phone' => '+447400123456',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.country_code', 'GB')
            ->assertJsonPath(
                'data.business_phone',
                '+447400123456'
            );

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'country_code' => 'GB',
                'business_phone' => '+447400123456',
            ]
        );
    }

    public function test_nigerian_business_information_is_accepted(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'ng',
                'business_phone' => '+2348012345678',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.country_code', 'NG')
            ->assertJsonPath(
                'data.business_phone',
                '+2348012345678'
            );

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'country_code' => 'NG',
                'business_phone' => '+2348012345678',
            ]
        );
    }

    public function test_business_country_and_phone_country_are_independent(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'GB',
                'business_phone' => '+2348012345678',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.country_code', 'GB')
            ->assertJsonPath(
                'data.business_phone',
                '+2348012345678'
            );

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'country_code' => 'GB',
                'business_phone' => '+2348012345678',
            ]
        );
    }

    public function test_optional_business_phone_can_be_cleared(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'GB',
                'business_phone' => '+447400123456',
            ]
        )->assertOk();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'business_phone' => null,
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.business_phone', null)
            ->assertJsonPath('data.country_code', 'GB');

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'country_code' => 'GB',
                'business_phone' => null,
            ]
        );
    }

    public function test_partial_update_preserves_international_information(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'GB',
                'business_phone' => '+447400123456',
            ]
        )->assertOk();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'legal_business_name' => 'Updated International Business',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.country_code', 'GB')
            ->assertJsonPath(
                'data.business_phone',
                '+447400123456'
            );

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'legal_business_name' =>
                    'Updated International Business',
                'country_code' => 'GB',
                'business_phone' => '+447400123456',
            ]
        );
    }

    public function test_invalid_update_preserves_existing_business_information(): void
    {
        $this->authorizeAdministrator();

        $store = $this->merchant();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'GB',
                'business_phone' => '+447400123456',
            ]
        )->assertOk();

        $this->patchJson(
            $this->profileUrl($store),
            [
                'country_code' => 'ZZ',
                'business_phone' => '+44123',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'country_code',
                'business_phone',
            ]);

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'user_id' => $store->user_id,
                'country_code' => 'GB',
                'business_phone' => '+447400123456',
            ]
        );
    }

}
