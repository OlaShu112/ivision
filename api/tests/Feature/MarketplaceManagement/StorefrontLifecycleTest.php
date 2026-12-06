<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\Store;
use App\Models\User;
use App\Services\StoreNotificationService;
use Illuminate\Support\Str;
use Mockery;

class StorefrontLifecycleTest extends MarketplaceTestCase
{
    private const URL = '/api/admin/marketplace/storefronts';

    protected function setUp(): void
    {
        parent::setUp();

        $notifications = Mockery::mock(
            StoreNotificationService::class
        );

        $notifications->shouldReceive('approved')
            ->byDefault()
            ->andReturnNull();

        $notifications->shouldReceive('rejected')
            ->byDefault()
            ->andReturnNull();

        $notifications->shouldReceive('suspended')
            ->byDefault()
            ->andReturnNull();

        $notifications->shouldReceive('applicationSubmitted')
            ->byDefault()
            ->andReturnNull();

        $this->app->instance(
            StoreNotificationService::class,
            $notifications
        );
    }

    private function createStorefront(
        array $attributes = []
    ): Store {

        $owner = User::factory()->create([
            'role' => 'customer',
        ]);

        $name = 'Lifecycle Store ' . Str::random(10);

        return Store::create([
            'user_id' => $owner->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'type' => 'clothing',
            'accent' => '#1a1a1a',
            'status' => 'pending',
            'status_version' => 0,
            'is_main' => false,
            ...$attributes,
        ]);
    }

    private function authenticateFor(
        string $operation
    ): User {

        $admin = $this->administrator([
            'marketplace.stores.' . $operation,
        ]);

        $this->authenticate($admin);

        return $admin;
    }

    public function test_pending_storefront_can_be_approved(): void
    {
        $admin = $this->authenticateFor('approve');

        $store = $this->createStorefront();

        $this->postJson(
            self::URL . "/{$store->id}/approve",
            [
                'status_version' => 0,
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.status_version', 1);

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'active',
            'approved_by' => $admin->id,
            'status_version' => 1,
        ]);

        $this->assertNotNull(
            $store->fresh()->approved_at
        );

        $this->assertDatabaseHas('audit_logs', [
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'action' => 'marketplace.storefront.approved',
        ]);
    }

    public function test_pending_storefront_can_be_rejected(): void
    {
        $admin = $this->authenticateFor('reject');

        $store = $this->createStorefront();

        $this->postJson(
            self::URL . "/{$store->id}/reject",
            [
                'status_version' => 0,
                'reason' => 'Business verification incomplete.',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'rejected',
            'rejected_by' => $admin->id,
            'rejection_reason' =>
                'Business verification incomplete.',
            'status_version' => 1,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'store_id' => $store->id,
            'action' => 'marketplace.storefront.rejected',
        ]);
    }

    public function test_active_storefront_can_be_suspended(): void
    {
        $admin = $this->authenticateFor('suspend');

        $store = $this->createStorefront([
            'status' => 'active',
        ]);

        $this->postJson(
            self::URL . "/{$store->id}/suspend",
            [
                'status_version' => 0,
                'reason' => 'Compliance investigation required.',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'suspended',
            'suspended_by' => $admin->id,
            'status_version' => 1,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'store_id' => $store->id,
            'action' => 'marketplace.storefront.suspended',
        ]);
    }

    public function test_suspended_storefront_can_be_reactivated(): void
    {
        $this->authenticateFor('reactivate');

        $store = $this->createStorefront([
            'status' => 'suspended',
            'status_version' => 3,
        ]);

        $this->postJson(
            self::URL . "/{$store->id}/reactivate",
            [
                'status_version' => 3,
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.status_version', 4);

        $this->assertDatabaseHas('audit_logs', [
            'store_id' => $store->id,
            'action' => 'marketplace.storefront.reactivated',
        ]);
    }

    public function test_rejection_requires_reason(): void
    {
        $this->authenticateFor('reject');

        $store = $this->createStorefront();

        $this->postJson(
            self::URL . "/{$store->id}/reject",
            [
                'status_version' => 0,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_suspension_requires_reason(): void
    {
        $this->authenticateFor('suspend');

        $store = $this->createStorefront([
            'status' => 'active',
        ]);

        $this->postJson(
            self::URL . "/{$store->id}/suspend",
            [
                'status_version' => 0,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_main_storefront_cannot_be_suspended(): void
    {
        $this->authenticateFor('suspend');

        $store = $this->createStorefront([
            'status' => 'active',
            'is_main' => true,
        ]);

        $this->postJson(
            self::URL . "/{$store->id}/suspend",
            [
                'status_version' => 0,
                'reason' => 'Administrative suspension test.',
            ]
        )
            ->assertUnprocessable();

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'active',
        ]);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $this->authenticateFor('approve');

        $store = $this->createStorefront([
            'status' => 'active',
        ]);

        $this->postJson(
            self::URL . "/{$store->id}/approve",
            [
                'status_version' => 0,
            ]
        )
            ->assertUnprocessable();

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status_version' => 0,
        ]);
    }

    public function test_stale_status_version_is_rejected(): void
    {
        $this->authenticateFor('approve');

        $store = $this->createStorefront([
            'status_version' => 5,
        ]);

        $this->postJson(
            self::URL . "/{$store->id}/approve",
            [
                'status_version' => 4,
            ]
        )
            ->assertStatus(409);

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'pending',
            'status_version' => 5,
        ]);

        $this->assertDatabaseMissing('audit_logs', [
            'store_id' => $store->id,
            'action' => 'marketplace.storefront.approved',
        ]);
    }

    public function test_status_version_is_required(): void
    {
        $this->authenticateFor('approve');

        $store = $this->createStorefront();

        $this->postJson(
            self::URL . "/{$store->id}/approve",
            []
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_version');
    }

    public function test_arbitrary_status_override_is_rejected(): void
    {
        $this->authenticateFor('approve');

        $store = $this->createStorefront();

        $this->postJson(
            self::URL . "/{$store->id}/approve",
            [
                'status_version' => 0,
                'status' => 'suspended',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }
}
