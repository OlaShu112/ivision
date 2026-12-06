<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class MarketplaceActivityTest extends MarketplaceTestCase
{
    private const ACTIVITY_URL =
        '/api/admin/marketplace/activity';

    private const ACTIVITY_PERMISSION =
        'marketplace.activity.view';

    /*
    |--------------------------------------------------------------------------
    | Test Activity Fixture
    |--------------------------------------------------------------------------
    */

    private function createActivity(
        array $attributes = []
    ): int {
        return DB::table('audit_logs')->insertGetId([
            'store_id' => null,
            'user_id' => null,
            'action' => 'marketplace.product.created',
            'entity_type' => 'product',
            'entity_id' => 1,
            'metadata' => json_encode([
                'internal_information' => 'restricted',
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
            ...$attributes,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication and Authorisation
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_activity(): void
    {
        $this->getJson(self::ACTIVITY_URL)
            ->assertUnauthorized();
    }

    public function test_customer_cannot_access_activity(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(self::ACTIVITY_URL)
            ->assertForbidden();
    }

    public function test_administrator_requires_activity_permission(): void
    {
        $admin = $this->administrator();

        $this->authenticate($admin);

        $this->getJson(self::ACTIVITY_URL)
            ->assertForbidden();
    }

    public function test_overview_permission_does_not_grant_activity_access(): void
    {
        $admin = $this->administrator([
            'marketplace.overview.view',
        ]);

        $this->authenticate($admin);

        $this->getJson(self::ACTIVITY_URL)
            ->assertForbidden();
    }

    public function test_authorised_administrator_can_access_activity(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->authenticate($admin);

        $this->getJson(self::ACTIVITY_URL)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'activities',
                    'pagination' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total',
                        'from',
                        'to',
                    ],
                ],
            ]);
    }

    public function test_all_activity_endpoints_require_permission(): void
    {
        $admin = $this->administrator();

        $id = $this->createActivity();

        $this->authenticate($admin);

        foreach ([
            self::ACTIVITY_URL,
            self::ACTIVITY_URL . '/statistics',
            self::ACTIVITY_URL . '/types',
            self::ACTIVITY_URL . '/' . $id,
        ] as $endpoint) {
            $this->getJson($endpoint)
                ->assertForbidden();
        }
    }

    public function test_disabled_marketplace_blocks_activity(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->authenticate($admin);

        config([
            'marketplace.enabled' => false,
        ]);

        $this->getJson(self::ACTIVITY_URL)
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Marketplace Data Isolation
    |--------------------------------------------------------------------------
    */

    public function test_activity_excludes_other_platform_modules(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $marketplaceId = $this->createActivity([
            'action' => 'marketplace.test.isolation',
        ]);

        $financeId = $this->createActivity([
            'action' => 'finance.test.isolation',
        ]);

        $this->authenticate($admin);

        $response = $this->getJson(
            self::ACTIVITY_URL
            . '?search=test.isolation'
        )->assertOk();

        $ids = collect(
            $response->json('data.activities')
        )->pluck('id');

        $this->assertTrue(
            $ids->contains($marketplaceId)
        );

        $this->assertFalse(
            $ids->contains($financeId)
        );
    }

    public function test_other_module_activity_details_are_not_accessible(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $id = $this->createActivity([
            'action' => 'finance.test.restricted',
        ]);

        $this->authenticate($admin);

        $this->getJson(
            self::ACTIVITY_URL . '/' . $id
        )->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Activity Details and Metadata Protection
    |--------------------------------------------------------------------------
    */

    public function test_administrator_can_view_activity_details(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $id = $this->createActivity([
            'user_id' => $admin->id,
        ]);

        $this->authenticate($admin);

        $this->getJson(
            self::ACTIVITY_URL . '/' . $id
        )
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath(
                'data.action',
                'marketplace.product.created'
            )
            ->assertJsonPath(
                'data.actor_name',
                $admin->name
            );
    }

    public function test_sensitive_metadata_is_not_exposed(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $id = $this->createActivity([
            'action' => 'marketplace.test.metadata',
        ]);

        $this->authenticate($admin);

        $details = $this->getJson(
            self::ACTIVITY_URL . '/' . $id
        )->assertOk();

        $this->assertArrayNotHasKey(
            'metadata',
            $details->json('data')
        );

        $listing = $this->getJson(
            self::ACTIVITY_URL
            . '?action=marketplace.test.metadata'
        )->assertOk();

        foreach (
            $listing->json('data.activities')
            as $activity
        ) {
            $this->assertArrayNotHasKey(
                'metadata',
                $activity
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Search and Filtering
    |--------------------------------------------------------------------------
    */

    public function test_activity_can_be_filtered_by_action(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->createActivity([
            'action' => 'marketplace.test.approved',
        ]);

        $this->createActivity([
            'action' => 'marketplace.test.rejected',
        ]);

        $this->authenticate($admin);

        $response = $this->getJson(
            self::ACTIVITY_URL
            . '?action=marketplace.test.approved'
        )->assertOk();

        $activities = $response->json(
            'data.activities'
        );

        $this->assertNotEmpty($activities);

        foreach ($activities as $activity) {
            $this->assertSame(
                'marketplace.test.approved',
                $activity['action']
            );
        }
    }

    public function test_activity_can_be_searched_by_actor_name(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $admin->update([
            'name' => 'Marketplace Test Actor',
        ]);

        $id = $this->createActivity([
            'user_id' => $admin->id,
        ]);

        $this->authenticate($admin);

        $response = $this->getJson(
            self::ACTIVITY_URL
            . '?search=Marketplace%20Test%20Actor'
        )->assertOk();

        $ids = collect(
            $response->json('data.activities')
        )->pluck('id');

        $this->assertTrue(
            $ids->contains($id)
        );
    }

    public function test_activity_can_be_filtered_by_date(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->createActivity([
            'action' => 'marketplace.test.date',
            'created_at' => now()->subDays(10),
        ]);

        $todayId = $this->createActivity([
            'action' => 'marketplace.test.date',
            'created_at' => now(),
        ]);

        $this->authenticate($admin);

        $response = $this->getJson(
            self::ACTIVITY_URL . '?' . http_build_query([
                'action' => 'marketplace.test.date',
                'date_from' => today()->toDateString(),
                'date_to' => today()->toDateString(),
            ])
        )->assertOk();

        $ids = collect(
            $response->json('data.activities')
        )->pluck('id');

        $this->assertTrue(
            $ids->contains($todayId)
        );

        $response->assertJsonPath(
            'data.pagination.total',
            1
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    public function test_invalid_pagination_is_rejected(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->authenticate($admin);

        $this->getJson(
            self::ACTIVITY_URL . '?per_page=101'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'per_page',
            ]);
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->authenticate($admin);

        $this->getJson(
            self::ACTIVITY_URL . '?sort_by=metadata'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'sort_by',
            ]);
    }

    public function test_non_marketplace_action_filter_is_rejected(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->authenticate($admin);

        $this->getJson(
            self::ACTIVITY_URL
            . '?action=finance.permission.initialized'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'action',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Pagination and Sorting
    |--------------------------------------------------------------------------
    */

    public function test_activity_supports_pagination_and_sorting(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $firstId = $this->createActivity([
            'action' => 'marketplace.test.pagination',
        ]);

        $secondId = $this->createActivity([
            'action' => 'marketplace.test.pagination',
        ]);

        $this->authenticate($admin);

        $query = [
            'action' => 'marketplace.test.pagination',
            'sort_by' => 'id',
            'sort_direction' => 'asc',
            'per_page' => 1,
        ];

        $this->getJson(
            self::ACTIVITY_URL . '?' . http_build_query([
                ...$query,
                'page' => 1,
            ])
        )
            ->assertOk()
            ->assertJsonCount(1, 'data.activities')
            ->assertJsonPath(
                'data.activities.0.id',
                $firstId
            )
            ->assertJsonPath(
                'data.pagination.total',
                2
            );

        $this->getJson(
            self::ACTIVITY_URL . '?' . http_build_query([
                ...$query,
                'page' => 2,
            ])
        )
            ->assertOk()
            ->assertJsonPath(
                'data.activities.0.id',
                $secondId
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Statistics and Activity Types
    |--------------------------------------------------------------------------
    */

    public function test_activity_statistics_exclude_other_modules(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $before = DB::table('audit_logs')
            ->where('action', 'like', 'marketplace.%')
            ->count();

        $this->createActivity([
            'action' => 'marketplace.test.statistics',
        ]);

        $this->createActivity([
            'action' => 'finance.test.statistics',
        ]);

        $this->authenticate($admin);

        $this->getJson(
            self::ACTIVITY_URL . '/statistics'
        )
            ->assertOk()
            ->assertJsonPath(
                'data.total_activities',
                $before + 1
            )
            ->assertJsonStructure([
                'data' => [
                    'total_activities',
                    'today_activities',
                    'administrative_activities',
                    'storefront_activities',
                    'system_activities',
                    'this_month_activities',
                    'generated_at',
                ],
            ]);
    }

    public function test_activity_types_exclude_other_modules(): void
    {
        $admin = $this->administrator([
            self::ACTIVITY_PERMISSION,
        ]);

        $this->createActivity([
            'action' => 'marketplace.test.types',
        ]);

        $this->createActivity([
            'action' => 'finance.test.types',
        ]);

        $this->authenticate($admin);

        $response = $this->getJson(
            self::ACTIVITY_URL . '/types'
        )->assertOk();

        $types = $response->json('data');

        $this->assertContains(
            'marketplace.test.types',
            $types
        );

        $this->assertNotContains(
            'finance.test.types',
            $types
        );

        foreach ($types as $type) {
            $this->assertStringStartsWith(
                'marketplace.',
                $type
            );
        }
    }
}
