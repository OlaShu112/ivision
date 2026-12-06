<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use Illuminate\Support\Str;

class MerchantLifecycleTest extends MarketplaceTestCase
{
    private const VIEW =
        'marketplace.merchants.view';

    private const SUSPEND =
        'marketplace.merchants.suspend';

    private const REACTIVATE =
        'marketplace.merchants.reactivate';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'marketplace.merchant_lifecycle_enabled' => true,
        ]);
    }

    private function merchant(
        string $status = 'active',
        bool $main = false
    ): MarketplaceMerchantProfile {
        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $reference = Str::lower(Str::random(12));

        Store::query()->create([
            'user_id' => $owner->id,
            'name' => "Merchant {$reference}",
            'slug' => "merchant-{$reference}",
            'type' => 'clothing',
            'status' => 'active',
            'is_main' => $main,
            'accent' => '#172033',
        ]);

        $profile = MarketplaceMerchantProfile::query()->create([
            'user_id' => $owner->id,
            'legal_business_name' => "Merchant {$reference}",
            'business_email' => $owner->email,
            'country_code' => 'GB',
        ]);

        $profile->forceFill([
            'status' => $status,
            'status_version' => 0,
        ])->save();

        return $profile->refresh();
    }

    private function url(
        MarketplaceMerchantProfile $profile
    ): string {
        return '/api/admin/marketplace/merchants/'
            . $profile->user_id
            . '/lifecycle';
    }

    private function authenticateAdministrator(
        array $permissions = []
    ): User {
        $administrator = $this->administrator(
            $permissions
        );

        $this->authenticate($administrator);

        return $administrator;
    }

    private function payload(int $version = 0): array
    {
        return [
            'status_version' => $version,
            'reason' =>
                'Administrative merchant lifecycle review.',
        ];
    }

    public function test_merchant_can_be_suspended(): void
    {
        $profile = $this->merchant();

        $administrator = $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )
            ->assertOk()
            ->assertJsonPath(
                'data.merchant_status',
                'suspended'
            )
            ->assertJsonPath(
                'data.status_version',
                1
            );

        $this->assertDatabaseHas(
            'marketplace_merchant_profiles',
            [
                'id' => $profile->id,
                'status' => 'suspended',
                'suspended_by' => $administrator->id,
                'status_version' => 1,
            ]
        );
    }

    public function test_merchant_can_be_reactivated(): void
    {
        $profile = $this->merchant('suspended');

        $this->authenticateAdministrator([
            self::VIEW,
            self::REACTIVATE,
        ]);

        $this->postJson(
            $this->url($profile) . '/reactivate',
            $this->payload()
        )
            ->assertOk()
            ->assertJsonPath(
                'data.merchant_status',
                'active'
            );
    }

    public function test_suspension_creates_status_history(): void
    {
        $profile = $this->merchant();

        $administrator = $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertOk();

        $this->assertDatabaseHas(
            'marketplace_merchant_status_history',
            [
                'merchant_profile_id' => $profile->id,
                'previous_status' => 'active',
                'new_status' => 'suspended',
                'performed_by' => $administrator->id,
                'status_version' => 1,
            ]
        );
    }

    public function test_suspension_creates_audit_record(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'marketplace.merchant.suspended',
            'entity_type' => 'merchant',
            'entity_id' => $profile->user_id,
        ]);
    }

    public function test_stale_status_version_is_rejected(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload(99)
        )->assertConflict();

        $this->assertSame(
            'active',
            $profile->refresh()->status
        );
    }

    public function test_suspended_merchant_cannot_be_suspended_again(): void
    {
        $profile = $this->merchant('suspended');

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertUnprocessable();
    }

    public function test_active_merchant_cannot_be_reactivated(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::REACTIVATE,
        ]);

        $this->postJson(
            $this->url($profile) . '/reactivate',
            $this->payload()
        )->assertUnprocessable();
    }

    public function test_reason_is_required(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            ['status_version' => 0]
        )->assertUnprocessable();
    }

    public function test_view_permission_cannot_suspend_merchant(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertForbidden();
    }

    public function test_suspend_permission_cannot_reactivate_merchant(): void
    {
        $profile = $this->merchant('suspended');

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/reactivate',
            $this->payload()
        )->assertForbidden();
    }

    public function test_main_storefront_is_protected(): void
    {
        $profile = $this->merchant('active', true);

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertNotFound();
    }

    public function test_storefront_status_remains_unchanged(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertOk();

        $this->assertDatabaseHas('stores', [
            'user_id' => $profile->user_id,
            'status' => 'active',
        ]);
    }

    public function test_verification_status_remains_unchanged(): void
    {
        $profile = $this->merchant();

        $profile->forceFill([
            'verification_status' => 'verified',
        ])->save();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertOk();

        $this->assertSame(
            'verified',
            $profile->refresh()->verification_status
        );
    }

    public function test_lifecycle_feature_flag_blocks_transitions(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        config([
            'marketplace.merchant_lifecycle_enabled' => false,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertForbidden();
    }

    public function test_authorised_administrator_can_view_history(): void
    {
        $profile = $this->merchant();

        $this->authenticateAdministrator([
            self::VIEW,
            self::SUSPEND,
        ]);

        $this->postJson(
            $this->url($profile) . '/suspend',
            $this->payload()
        )->assertOk();

        $this->getJson(
            $this->url($profile) . '/history'
        )
            ->assertOk()
            ->assertJsonPath(
                'data.history.0.new_status',
                'suspended'
            )
            ->assertJsonMissingPath(
                'data.history.0.reason'
            );
    }
}
