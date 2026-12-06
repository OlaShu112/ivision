<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use App\Services\MarketplaceManagement\MerchantProfileService;
use Illuminate\Support\Str;

class MerchantVerificationTest extends MarketplaceTestCase
{
    private const VIEW =
        'marketplace.merchants.view';

    private const VERIFICATION_VIEW =
        'marketplace.merchants.verification.view';

    private const SUBMIT =
        'marketplace.merchants.verification.submit';

    private const REVIEW =
        'marketplace.merchants.verification.review';

    private function merchant(): MarketplaceMerchantProfile
    {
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
            'is_main' => false,
            'accent' => '#172033',
        ]);

        $profile = app(
            MerchantProfileService::class
        )->initialise($owner->id);

        $profile->update([
            'legal_business_name' => 'Test Merchant Ltd',
            'business_email' => 'merchant@example.com',
            'country_code' => 'GB',
        ]);

        return $profile->refresh();
    }

    private function url(
        MarketplaceMerchantProfile $profile
    ): string {
        return '/api/admin/marketplace/merchants/'
            . $profile->user_id
            . '/verification';
    }

    private function submitApplication(
        MarketplaceMerchantProfile $profile
    ): int {
        $administrator = $this->administrator([
            self::VIEW,
            self::SUBMIT,
        ]);

        $this->authenticate($administrator);

        return (int) $this->postJson(
            $this->url($profile),
            [
                'verification_version' =>
                    $profile->verification_version,
            ]
        )
            ->assertCreated()
            ->json('data.id');
    }

    public function test_verification_can_be_submitted(): void
    {
        $profile = $this->merchant();

        $id = $this->submitApplication($profile);

        $this->assertDatabaseHas(
            'marketplace_merchant_verifications',
            [
                'id' => $id,
                'status' => 'pending',
            ]
        );

        $this->assertSame(
            'pending',
            $profile->refresh()->verification_status
        );
    }

    public function test_duplicate_pending_application_is_rejected(): void
    {
        $profile = $this->merchant();

        $this->submitApplication($profile);

        $this->postJson(
            $this->url($profile),
            [
                'verification_version' =>
                    $profile->refresh()->verification_version,
            ]
        )->assertUnprocessable();
    }

    public function test_stale_verification_version_is_rejected(): void
    {
        $profile = $this->merchant();

        $administrator = $this->administrator([
            self::VIEW,
            self::SUBMIT,
        ]);

        $this->authenticate($administrator);

        $this->postJson(
            $this->url($profile),
            ['verification_version' => 99]
        )->assertConflict();
    }

    public function test_merchant_verification_can_be_approved(): void
    {
        $profile = $this->merchant();

        $id = $this->submitApplication($profile);

        $reviewer = $this->administrator([
            self::VIEW,
            self::REVIEW,
        ]);

        $this->authenticate($reviewer);

        $this->postJson(
            $this->url($profile) . "/{$id}/approve",
            [
                'version' => 0,

                'verification_version' =>
                    $profile->refresh()->verification_version,

                'reason' =>
                    'Business information reviewed and confirmed.',
            ]
        )->assertOk();

        $this->assertSame(
            'verified',
            $profile->refresh()->verification_status
        );

        $this->assertSame(
            $reviewer->id,
            $profile->verified_by
        );
    }

    public function test_merchant_verification_can_be_rejected(): void
    {
        $profile = $this->merchant();

        $id = $this->submitApplication($profile);

        $reviewer = $this->administrator([
            self::VIEW,
            self::REVIEW,
        ]);

        $this->authenticate($reviewer);

        $this->postJson(
            $this->url($profile) . "/{$id}/reject",
            [
                'version' => 0,

                'verification_version' =>
                    $profile->refresh()->verification_version,

                'reason' =>
                    'Business information could not be confirmed.',
            ]
        )->assertOk();

        $this->assertSame(
            'rejected',
            $profile->refresh()->verification_status
        );
    }

    public function test_administrator_cannot_approve_own_submission(): void
    {
        $profile = $this->merchant();

        $administrator = $this->administrator([
            self::VIEW,
            self::SUBMIT,
            self::REVIEW,
        ]);

        $this->authenticate($administrator);

        $id = $this->postJson(
            $this->url($profile),
            ['verification_version' => 0]
        )->assertCreated()->json('data.id');

        $this->postJson(
            $this->url($profile) . "/{$id}/approve",
            [
                'version' => 0,
                'verification_version' => 1,
                'reason' => 'Attempted self approval.',
            ]
        )->assertForbidden();
    }

    public function test_view_permission_cannot_submit_application(): void
    {
        $profile = $this->merchant();

        $administrator = $this->administrator([
            self::VIEW,
            self::VERIFICATION_VIEW,
        ]);

        $this->authenticate($administrator);

        $this->postJson(
            $this->url($profile),
            ['verification_version' => 0]
        )->assertForbidden();
    }

    public function test_verification_history_requires_permission(): void
    {
        $profile = $this->merchant();

        $administrator = $this->administrator([
            self::VIEW,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            $this->url($profile)
        )->assertForbidden();
    }

    public function test_authorised_administrator_can_view_history(): void
    {
        $profile = $this->merchant();

        $this->submitApplication($profile);

        $administrator = $this->administrator([
            self::VIEW,
            self::VERIFICATION_VIEW,
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            $this->url($profile)
        )
            ->assertOk()
            ->assertJsonPath(
                'data.verification_status',
                'pending'
            );
    }

    public function test_application_cannot_be_reviewed_under_another_merchant(): void
    {
        $first = $this->merchant();
        $second = $this->merchant();

        $id = $this->submitApplication($first);

        $reviewer = $this->administrator([
            self::VIEW,
            self::REVIEW,
        ]);

        $this->authenticate($reviewer);

        $this->postJson(
            $this->url($second) . "/{$id}/approve",
            [
                'version' => 0,
                'verification_version' => 0,
                'reason' => 'Invalid cross merchant decision.',
            ]
        )->assertNotFound();
    }

    public function test_submission_creates_marketplace_audit_record(): void
    {
        $profile = $this->merchant();

        $id = $this->submitApplication($profile);

        $this->assertDatabaseHas(
            'audit_logs',
            [
                'action' =>
                    'marketplace.merchant.verification_submitted',

                'entity_type' =>
                    'merchant_verification',

                'entity_id' => $id,
            ]
        );
    }
}
