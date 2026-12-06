<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use App\Models\MarketplaceMerchantVerification;
use Illuminate\Support\Str;

class MerchantVerificationQueueTest extends MarketplaceTestCase
{
    private const URL =
        '/api/admin/marketplace/merchant-verification';

    private const PERMISSIONS = [
        'marketplace.merchants.view',
        'marketplace.merchants.verification.view',
    ];

    private function authenticateReviewer(): void
    {
        $this->authenticate(
            $this->administrator(self::PERMISSIONS)
        );
    }

    private function application(
        string $status = 'pending',
        bool $main = false
    ): MarketplaceMerchantVerification {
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
            'verification_status' => match ($status) {
                'approved' => 'verified',
                'rejected' => 'rejected',
                'pending' => 'pending',
                default => 'unverified',
            },
        ])->save();

        $application = new MarketplaceMerchantVerification([
            'merchant_profile_id' => $profile->id,

            'submitted_information' => [
                'private_test_information' => 'confidential',
            ],

            'evidence_references' => [
                'private-document.pdf',
            ],
        ]);

        $application->forceFill([
            'status' => $status,
            'submitted_at' => now(),
            'review_notes' => 'Private review notes.',
        ])->save();

        return $application;
    }

    public function test_guest_cannot_access_queue(): void
    {
        $this->getJson(
            self::URL . '/queue'
        )->assertUnauthorized();
    }

    public function test_customer_cannot_access_queue(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(
            self::URL . '/queue'
        )->assertForbidden();
    }

    public function test_merchant_view_alone_is_insufficient(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.merchants.view',
            ])
        );

        $this->getJson(
            self::URL . '/queue'
        )->assertForbidden();
    }

    public function test_verification_view_alone_is_insufficient(): void
    {
        $this->authenticate(
            $this->administrator([
                'marketplace.merchants.verification.view',
            ])
        );

        $this->getJson(
            self::URL . '/queue'
        )->assertForbidden();
    }

    public function test_authorised_administrator_can_view_queue(): void
    {
        $this->authenticateReviewer();

        $application = $this->application();

        $this->getJson(
            self::URL . '/queue?search=' . $application->reference
        )
            ->assertOk()
            ->assertJsonPath(
                'data.applications.0.id',
                $application->id
            );
    }

    public function test_queue_can_filter_pending_applications(): void
    {
        $this->authenticateReviewer();

        $pending = $this->application('pending');
        $approved = $this->application('approved');

        $this->getJson(
            self::URL . '/queue?status=pending&search='
            . $pending->reference
        )
            ->assertOk()
            ->assertJsonPath(
                'data.applications.0.status',
                'pending'
            )
            ->assertJsonPath('data.pagination.total', 1);

        $this->getJson(
            self::URL . '/queue?status=pending&search='
            . $approved->reference
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_main_storefront_is_excluded(): void
    {
        $this->authenticateReviewer();

        $application = $this->application('pending', true);

        $this->getJson(
            self::URL . '/queue?search=' . $application->reference
        )
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_sensitive_information_is_not_exposed(): void
    {
        $this->authenticateReviewer();

        $application = $this->application();

        $this->getJson(
            self::URL . '/queue?search=' . $application->reference
        )
            ->assertOk()
            ->assertJsonMissingPath(
                'data.applications.0.submitted_information'
            )
            ->assertJsonMissingPath(
                'data.applications.0.evidence_references'
            )
            ->assertJsonMissingPath(
                'data.applications.0.review_notes'
            );
    }

    public function test_statistics_are_available(): void
    {
        $this->authenticateReviewer();

        $this->getJson(
            self::URL . '/statistics'
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_applications',
                    'pending_applications',
                    'approved_applications',
                    'rejected_applications',
                    'cancelled_applications',
                    'submitted_today',
                    'generated_at',
                ],
            ]);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->authenticateReviewer();

        $this->getJson(
            self::URL . '/queue?status=invalid'
        )->assertUnprocessable();
    }

    public function test_excessive_page_size_is_rejected(): void
    {
        $this->authenticateReviewer();

        $this->getJson(
            self::URL . '/queue?per_page=1000'
        )->assertUnprocessable();
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->authenticateReviewer();

        $this->getJson(
            self::URL . '/queue?date_from=2026-12-31&date_to=2026-12-01'
        )->assertUnprocessable();
    }

    public function test_disabled_marketplace_blocks_queue(): void
    {
        $this->authenticateReviewer();

        config(['marketplace.enabled' => false]);

        $this->getJson(
            self::URL . '/queue'
        )->assertForbidden();
    }
}
