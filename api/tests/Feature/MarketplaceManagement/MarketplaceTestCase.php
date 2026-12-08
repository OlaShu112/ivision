<?php

namespace Tests\Feature\MarketplaceManagement;

use App\Models\User;
use App\Models\PlatformAdminPermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use RuntimeException;

abstract class MarketplaceTestCase extends TestCase
{
    protected const BASE_URL = '/api/admin/marketplace';

    protected const OVERVIEW_PERMISSION =
        'marketplace.overview.view';

    private bool $transactionStarted = false;

    /*
    |--------------------------------------------------------------------------
    | Marketplace Testing Setup
    |--------------------------------------------------------------------------
    */

    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();

        $actualDatabase = $connection->selectOne(
            'SELECT current_database() AS database_name'
        )->database_name;

        if (
            !app()->environment('testing')
            || $connection->getDatabaseName() !== 'ivision_testing'
            || $actualDatabase !== 'ivision_testing'
        ) {
            throw new RuntimeException(
                'Marketplace tests must run against ivision_testing.'
            );
        }

        if (!Route::has('admin.marketplace.overview')) {
            throw new RuntimeException(
                'Marketplace overview route is not registered.'
            );
        }

        DB::beginTransaction();

        $this->transactionStarted = true;

        /*
        |--------------------------------------------------------------------------
        | Marketplace Testing Configuration
        |--------------------------------------------------------------------------
        */

        config([
            'marketplace.enabled' => true,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Disable Rate Limiting For Functional Tests
        |--------------------------------------------------------------------------
        */

        $this->withoutMiddleware(
            \Illuminate\Routing\Middleware\ThrottleRequests::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Roll Back Test Data
    |--------------------------------------------------------------------------
    */

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();

                $this->transactionStarted = false;
            }
        } finally {
            parent::tearDown();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Create Test Administrator
    |--------------------------------------------------------------------------
    */

    protected function administrator(
        array $permissions = []
    ): User {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        foreach ($permissions as $permission) {
            $this->grantPermission(
                $user,
                $permission
            );
        }

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | Grant Marketplace Test Permission
    |--------------------------------------------------------------------------
    */

    protected function grantPermission(
        User $user,
        string $permission,
        array $attributes = []
    ): PlatformAdminPermission {
        return PlatformAdminPermission::query()
            ->create([
                'user_id' => $user->id,

                'permission' => $permission,

                'granted_by' => null,

                'granted_at' => now()->subMinute(),

                'expires_at' => null,

                ...$attributes,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticate Test User
    |--------------------------------------------------------------------------
    */

    protected function authenticate(
        User $user
    ): void {
        Sanctum::actingAs($user);
    }
}
